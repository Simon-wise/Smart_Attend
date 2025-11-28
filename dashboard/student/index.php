<?php
// dashboard/student/index.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isStudent()) {
    redirect('../../login.php');
}

// Get student's enrolled courses
try {
    $stmt = $pdo->prepare("SELECT c.*, cs.enrolled_at 
                          FROM courses c 
                          JOIN course_students cs ON c.id = cs.course_id 
                          WHERE cs.student_id = ? 
                          ORDER BY c.course_code");
    $stmt->execute([$_SESSION['user_id']]);
    $courses = $stmt->fetchAll();
} catch(PDOException $e) {
    $courses = [];
}

// Get recent attendance records
try {
    $stmt = $pdo->prepare("SELECT ar.timestamp, c.course_code, c.course_name, s.token
                          FROM attendance_records ar 
                          JOIN attendance_sessions s ON ar.session_id = s.id 
                          JOIN courses c ON s.course_id = c.id 
                          WHERE ar.student_id = ? 
                          ORDER BY ar.timestamp DESC 
                          LIMIT 10");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_attendance = $stmt->fetchAll();
} catch(PDOException $e) {
    $recent_attendance = [];
}

// Get attendance statistics
$total_classes = 0;
$attended_classes = 0;
$attendance_stats = [];

try {
    // For each enrolled course, get attendance stats
    foreach ($courses as $course) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_sessions 
                              FROM attendance_sessions 
                              WHERE course_id = ? AND expiry_time < UTC_TIMESTAMP()");
        $stmt->execute([$course['id']]);
        $total_sessions = $stmt->fetch()['total_sessions'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as attended_sessions 
                              FROM attendance_records ar 
                              JOIN attendance_sessions s ON ar.session_id = s.id 
                              WHERE ar.student_id = ? AND s.course_id = ?");
        $stmt->execute([$_SESSION['user_id'], $course['id']]);
        $attended_sessions = $stmt->fetch()['attended_sessions'];
        
        $percentage = $total_sessions > 0 ? round(($attended_sessions / $total_sessions) * 100, 2) : 0;
        
        $attendance_stats[$course['id']] = [
            'total_sessions' => $total_sessions,
            'attended_sessions' => $attended_sessions,
            'percentage' => $percentage
        ];
        
        $total_classes += $total_sessions;
        $attended_classes += $attended_sessions;
    }
    
    $overall_percentage = $total_classes > 0 ? round(($attended_classes / $total_classes) * 100, 2) : 0;
    
} catch(PDOException $e) {
    // Silently continue if stats fail
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #28a745; color: white; padding: 15px 20px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .nav-menu a { background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #138496; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; text-align: center; border-left: 4px solid #28a745; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .stat-number { font-size: 2em; font-weight: bold; margin: 0; color: #28a745; }
        .stat-label { color: #6c757d; margin: 5px 0 0 0; }
        .course-list, .attendance-list { display: grid; gap: 15px; margin-top: 20px; }
        .course-item, .attendance-item { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8; }
        .attendance-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .attendance-table th, .attendance-table td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
        .attendance-table th { background: #f8f9fa; font-weight: bold; }
        .progress-bar { background: #e9ecef; border-radius: 10px; height: 10px; margin: 5px 0; }
        .progress-fill { background: #28a745; height: 100%; border-radius: 10px; }
        .good-attendance { color: #28a745; }
        .warning-attendance { color: #ffc107; }
        .poor-attendance { color: #dc3545; }
        .empty-state { text-align: center; padding: 40px; color: #6c757d; }
        .btn { padding: 8px 15px; text-decoration: none; border-radius: 4px; margin: 2px; font-size: 14px; display: inline-block; }
        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
    </style>
</head>
<body>
    <div class="header">
        <h1>QR Attendance System</h1>
        <p>Welcome, <?php echo $_SESSION['f_name'] . ' ' . $_SESSION['l_name']; ?> (<?php echo $_SESSION['registration_no']; ?>)</p>
    </div>
    
    <div class="container">
        <div class="nav-menu">
            <a href="index.php">Dashboard</a>
            <a href="my_courses.php">My Courses</a>
            <a href="attendance_history.php">Attendance History</a>
            <a href="scan_qr.php">Scan QR Code</a>
            <a href="../../php/auth/logout.php">Logout</a>
        </div>

        <!-- Quick Stats -->
        <div class="stats">
            <div class="stat-card">
                <p class="stat-number"><?php echo count($courses); ?></p>
                <p class="stat-label">Enrolled Courses</p>
            </div>
            <div class="stat-card">
                <p class="stat-number"><?php echo $attended_classes; ?></p>
                <p class="stat-label">Classes Attended</p>
            </div>
            <div class="stat-card">
                <p class="stat-number"><?php echo $total_classes; ?></p>
                <p class="stat-label">Total Classes</p>
            </div>
            <div class="stat-card">
                <p class="stat-number"><?php echo $overall_percentage; ?>%</p>
                <p class="stat-label">Overall Attendance</p>
            </div>
        </div>

        <!-- My Courses -->
        <div class="card">
            <h2>My Courses & Attendance</h2>
            
            <?php if (empty($courses)): ?>
                <div class="empty-state">
                    <h3>No Courses Enrolled</h3>
                    <p>You are not enrolled in any courses yet. Please contact your lecturer.</p>
                </div>
            <?php else: ?>
                <div class="course-list">
                    <?php foreach ($courses as $course): 
                        $stats = $attendance_stats[$course['id']] ?? ['total_sessions' => 0, 'attended_sessions' => 0, 'percentage' => 0];
                        $percentage = $stats['percentage'];
                        $attendance_class = $percentage >= 75 ? 'good-attendance' : ($percentage >= 50 ? 'warning-attendance' : 'poor-attendance');
                    ?>
                        <div class="course-item">
                            <h3><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></h3>
                            <p><strong>Attendance:</strong> 
                                <span class="<?php echo $attendance_class; ?>">
                                    <?php echo $stats['attended_sessions']; ?>/<?php echo $stats['total_sessions']; ?> 
                                    (<?php echo $percentage; ?>%)
                                </span>
                            </p>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo min($percentage, 100); ?>%"></div>
                            </div>
                            <p><small>Enrolled: <?php echo date('M j, Y', strtotime($course['enrolled_at'])); ?></small></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Attendance -->
        <div class="card">
            <h2>Recent Attendance</h2>
            
            <?php if (empty($recent_attendance)): ?>
                <div class="empty-state">
                    <h3>No Attendance Records</h3>
                    <p>Your recent attendance records will appear here.</p>
                    <a href="scan_qr.php" class="btn btn-success">Scan QR Code to Mark Attendance</a>
                </div>
            <?php else: ?>
                <table class="attendance-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_attendance as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['course_code'] . ' - ' . $record['course_name']); ?></td>
                                <td><?php echo date('M j, Y g:i A', strtotime($record['timestamp'])); ?></td>
                                <td><span style="color: green; font-weight: bold;">✅ Present</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="text-align: center; margin-top: 15px;">
                    <a href="attendance_history.php" class="btn btn-primary">View Full History</a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <h2>Quick Actions</h2>
            <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                <a href="scan_qr.php" class="btn btn-success" style="padding: 15px 20px; font-size: 16px;">
                    📱 Scan QR Code
                </a>
                <a href="my_courses.php" class="btn btn-primary" style="padding: 15px 20px; font-size: 16px;">
                    📚 View All Courses
                </a>
                <a href="attendance_history.php" class="btn btn-primary" style="padding: 15px 20px; font-size: 16px;">
                    📊 Full Attendance Report
                </a>
            </div>
        </div>
    </div>
</body>
</html>