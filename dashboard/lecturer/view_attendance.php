<?php
// dashboard/lecturer/view_attendance.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isLecturer()) {
    redirect('../../login.php');
}

$session_id = $_GET['session_id'] ?? 0;

if (!$session_id) {
    $_SESSION['message'] = "No session specified!";
    redirect('attendance_sessions.php');
}

try {
    // Get session details and verify ownership
    $stmt = $pdo->prepare("SELECT s.*, c.course_code, c.course_name, c.id as course_id
                          FROM attendance_sessions s 
                          JOIN courses c ON s.course_id = c.id 
                          WHERE s.id = ? AND c.lecturer_id = ?");
    $stmt->execute([$session_id, $_SESSION['user_id']]);
    $session = $stmt->fetch();
    
    if (!$session) {
        $_SESSION['message'] = "Session not found or access denied!";
        redirect('attendance_sessions.php');
    }
    
    // Get attendance records for this session
    $stmt = $pdo->prepare("SELECT ar.timestamp, s.registration_no, s.f_name, s.l_name 
                          FROM attendance_records ar 
                          JOIN students s ON ar.student_id = s.id 
                          WHERE ar.session_id = ? 
                          ORDER BY ar.timestamp ASC");
    $stmt->execute([$session_id]);
    $attendance_records = $stmt->fetchAll();
    
    // Get all enrolled students for this course (to show absentees)
    $stmt = $pdo->prepare("SELECT s.registration_no, s.f_name, s.l_name 
                          FROM students s 
                          JOIN course_students cs ON s.id = cs.student_id 
                          WHERE cs.course_id = ? 
                          ORDER BY s.registration_no");
    $stmt->execute([$session['course_id']]);
    $all_students = $stmt->fetchAll();
    
    // Mark which students attended
    $attended_students = [];
    foreach ($attendance_records as $record) {
        $attended_students[$record['registration_no']] = true;
    }
    
    $total_students = count($all_students);
    $attendance_count = count($attendance_records);
    $absent_count = $total_students - $attendance_count;
    $attendance_percentage = $total_students > 0 ? round(($attendance_count / $total_students) * 100, 2) : 0;
    
} catch(PDOException $e) {
    $_SESSION['message'] = "Error: " . $e->getMessage();
    redirect('attendance_sessions.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Attendance - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #343a40; color: white; padding: 15px 20px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; }
        .nav-menu a { background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #0056b3; }
        .btn { padding: 8px 15px; text-decoration: none; border-radius: 4px; margin: 2px; font-size: 14px; display: inline-block; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-card { background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #007bff; }
        .stat-number { font-size: 2em; font-weight: bold; margin: 0; }
        .stat-label { color: #6c757d; margin: 0; }
        .attendance-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .attendance-table th, .attendance-table td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
        .attendance-table th { background: #f8f9fa; font-weight: bold; position: sticky; top: 0; }
        .attendance-table tr.present { background: #d4edda; }
        .attendance-table tr.absent { background: #f8d7da; }
        .empty-state { text-align: center; padding: 40px; color: #6c757d; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .session-info { background: #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; }
        .tab { padding: 10px 20px; background: #e9ecef; border: none; border-radius: 4px; cursor: pointer; }
        .tab.active { background: #007bff; color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
    </style>
</head>
<body>
    <div class="header">
        <h1>QR Attendance System</h1>
        <p>Welcome, <?php echo $_SESSION['f_name'] . ' ' . $_SESSION['l_name']; ?> (Lecturer)</p>
    </div>
    
    <div class="container">
        <div class="nav-menu">
            <a href="index.php">Dashboard</a>
            <a href="courses.php">My Courses</a>
            <a href="enroll_students.php">Enroll Students</a>
            <a href="attendance_sessions.php">Attendance Sessions</a>
            <a href="../../php/auth/logout.php">Logout</a>
        </div>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Attendance Report</h2>
                <a href="attendance_sessions.php" class="btn btn-secondary">← Back to Sessions</a>
            </div>

            <!-- Session Information -->
            <div class="session-info">
                <h3><?php echo htmlspecialchars($session['course_code'] . ' - ' . $session['course_name']); ?></h3>
                <p><strong>Session Started:</strong> <?php echo date('M j, Y g:i A', strtotime($session['start_time'])); ?></p>
                <p><strong>Session Expired:</strong> <?php echo date('M j, Y g:i A', strtotime($session['expiry_time'])); ?></p>
                <p><strong>Session Token:</strong> <code><?php echo $session['token']; ?></code></p>
                <p><strong>Session Status:</strong> 
                    <?php echo strtotime($session['expiry_time']) < time() ? 'Completed' : 'Active'; ?>
                </p>
            </div>

            <!-- Statistics -->
            <div class="stats">
                <div class="stat-card">
                    <p class="stat-number"><?php echo $attendance_count; ?></p>
                    <p class="stat-label">Students Present</p>
                </div>
                <div class="stat-card">
                    <p class="stat-number"><?php echo $absent_count; ?></p>
                    <p class="stat-label">Students Absent</p>
                </div>
                <div class="stat-card">
                    <p class="stat-number"><?php echo $total_students; ?></p>
                    <p class="stat-label">Total Enrolled</p>
                </div>
                <div class="stat-card">
                    <p class="stat-number"><?php echo $attendance_percentage; ?>%</p>
                    <p class="stat-label">Attendance Rate</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="showTab('present')">Present Students (<?php echo $attendance_count; ?>)</button>
                <button class="tab" onclick="showTab('absent')">Absent Students (<?php echo $absent_count; ?>)</button>
                <button class="tab" onclick="showTab('all')">All Students (<?php echo $total_students; ?>)</button>
            </div>

            <!-- Present Students Tab -->
            <div id="present-tab" class="tab-content active">
                <h3>Students Who Attended</h3>
                <?php if (empty($attendance_records)): ?>
                    <div class="empty-state">
                        <h3>No Attendance Records</h3>
                        <p>No students have marked attendance for this session yet.</p>
                    </div>
                <?php else: ?>
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Registration No.</th>
                                <th>Student Name</th>
                                <th>Attendance Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_records as $index => $record): ?>
                                <tr class="present">
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($record['registration_no']); ?></td>
                                    <td><?php echo htmlspecialchars($record['f_name'] . ' ' . $record['l_name']); ?></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($record['timestamp'])); ?></td>
                                    <td><span style="color: green; font-weight: bold;">✅ Present</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Absent Students Tab -->
            <div id="absent-tab" class="tab-content">
                <h3>Students Who Were Absent</h3>
                <?php if ($absent_count === 0): ?>
                    <div class="empty-state">
                        <h3>Perfect Attendance!</h3>
                        <p>All enrolled students attended this session.</p>
                    </div>
                <?php else: ?>
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Registration No.</th>
                                <th>Student Name</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $absent_index = 1; ?>
                            <?php foreach ($all_students as $student): ?>
                                <?php if (!isset($attended_students[$student['registration_no']])): ?>
                                    <tr class="absent">
                                        <td><?php echo $absent_index++; ?></td>
                                        <td><?php echo htmlspecialchars($student['registration_no']); ?></td>
                                        <td><?php echo htmlspecialchars($student['f_name'] . ' ' . $student['l_name']); ?></td>
                                        <td><span style="color: red; font-weight: bold;">❌ Absent</span></td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- All Students Tab -->
            <div id="all-tab" class="tab-content">
                <h3>All Enrolled Students</h3>
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Registration No.</th>
                            <th>Student Name</th>
                            <th>Attendance Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_students as $index => $student): ?>
                            <tr class="<?php echo isset($attended_students[$student['registration_no']]) ? 'present' : 'absent'; ?>">
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($student['registration_no']); ?></td>
                                <td><?php echo htmlspecialchars($student['f_name'] . ' ' . $student['l_name']); ?></td>
                                <td>
                                    <?php if (isset($attended_students[$student['registration_no']])): ?>
                                        <span style="color: green; font-weight: bold;">✅ Present</span>
                                    <?php else: ?>
                                        <span style="color: red; font-weight: bold;">❌ Absent</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Export Options -->
            <div style="text-align: center; margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                <h3>Export Report</h3>
                <a href="export_attendance.php?session_id=<?php echo $session_id; ?>&format=pdf" class="btn btn-danger">📄 Export PDF</a>
                <a href="export_attendance.php?session_id=<?php echo $session_id; ?>&format=excel" class="btn btn-success">📊 Export Excel</a>
                <a href="print_attendance.php?session_id=<?php echo $session_id; ?>" class="btn btn-secondary" target="_blank">🖨️ Print Report</a>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
        }

        // Auto-refresh if session is still active
        <?php if (strtotime($session['expiry_time']) > time()): ?>
        setInterval(() => {
            if (confirm('Session is still active. Refresh to see latest attendance?')) {
                window.location.reload();
            }
        }, 30000); // 30 seconds
        <?php endif; ?>
    </script>
</body>
</html>