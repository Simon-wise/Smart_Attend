<?php
// dashboard/student/attendance_history.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isStudent()) {
    redirect('../../login.php');
}

// Get filter parameters
$course_filter = $_GET['course'] ?? '';
$month_filter = $_GET['month'] ?? '';

// Build query for attendance history
$query = "SELECT ar.timestamp, c.course_code, c.course_name, c.id as course_id,
                 s.start_time, s.expiry_time
          FROM attendance_records ar 
          JOIN attendance_sessions s ON ar.session_id = s.id 
          JOIN courses c ON s.course_id = c.id 
          WHERE ar.student_id = ?";
$params = [$_SESSION['user_id']];

if (!empty($course_filter)) {
    $query .= " AND c.id = ?";
    $params[] = $course_filter;
}

if (!empty($month_filter)) {
    $query .= " AND MONTH(ar.timestamp) = ? AND YEAR(ar.timestamp) = ?";
    $params[] = date('m', strtotime($month_filter));
    $params[] = date('Y', strtotime($month_filter));
}

$query .= " ORDER BY ar.timestamp DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $attendance_history = $stmt->fetchAll();
    
    // Get student's courses for filter dropdown
    $stmt = $pdo->prepare("SELECT c.id, c.course_code, c.course_name 
                          FROM courses c 
                          JOIN course_students cs ON c.id = cs.course_id 
                          WHERE cs.student_id = ? 
                          ORDER BY c.course_code");
    $stmt->execute([$_SESSION['user_id']]);
    $student_courses = $stmt->fetchAll();
    
    // Get attendance summary by course
    $stmt = $pdo->prepare("SELECT c.id, c.course_code, c.course_name,
                                  COUNT(s.id) as total_sessions,
                                  COUNT(ar.id) as attended_sessions,
                                  ROUND((COUNT(ar.id) / COUNT(s.id)) * 100, 2) as percentage
                           FROM courses c 
                           JOIN course_students cs ON c.id = cs.course_id 
                           LEFT JOIN attendance_sessions s ON c.id = s.course_id AND s.expiry_time < UTC_TIMESTAMP()
                           LEFT JOIN attendance_records ar ON s.id = ar.session_id AND ar.student_id = ?
                           WHERE cs.student_id = ?
                           GROUP BY c.id, c.course_code, c.course_name
                           ORDER BY c.course_code");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $attendance_summary = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $attendance_history = [];
    $student_courses = [];
    $attendance_summary = [];
}

// Generate months for filter (last 6 months)
$months = [];
for ($i = 0; $i < 6; $i++) {
    $months[] = date('Y-m', strtotime("-$i months"));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance History - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #28a745; color: white; padding: 15px 20px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .nav-menu a { background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #138496; }
        .filters { background: #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap; align-items: end; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { font-weight: bold; margin-bottom: 5px; font-size: 14px; }
        .filter-group select, .filter-group input { padding: 8px; border: 1px solid #ced4da; border-radius: 4px; }
        .btn { padding: 8px 15px; text-decoration: none; border-radius: 4px; font-size: 14px; display: inline-block; border: none; cursor: pointer; }
        .btn-primary { background: #007bff; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .attendance-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .attendance-table th, .attendance-table td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
        .attendance-table th { background: #f8f9fa; font-weight: bold; position: sticky; top: 0; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .summary-card { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #17a2b8; }
        .good-attendance { color: #28a745; }
        .warning-attendance { color: #ffc107; }
        .poor-attendance { color: #dc3545; }
        .empty-state { text-align: center; padding: 40px; color: #6c757d; }
        .export-options { text-align: center; margin: 20px 0; }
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

        <div class="card">
            <h2>Attendance History & Reports</h2>

            <!-- Filters -->
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label for="course">Filter by Course:</label>
                    <select id="course" name="course">
                        <option value="">All Courses</option>
                        <?php foreach ($student_courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>" <?php echo $course_filter == $course['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['course_code']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="month">Filter by Month:</label>
                    <select id="month" name="month">
                        <option value="">All Months</option>
                        <?php foreach ($months as $month): ?>
                            <option value="<?php echo $month; ?>" <?php echo $month_filter == $month ? 'selected' : ''; ?>>
                                <?php echo date('F Y', strtotime($month)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="attendance_history.php" class="btn btn-secondary" style="margin-top: 5px;">Clear Filters</a>
                </div>
            </form>

            <!-- Attendance Summary -->
            <h3>Attendance Summary by Course</h3>
            <?php if (empty($attendance_summary)): ?>
                <div class="empty-state">
                    <p>No attendance data available.</p>
                </div>
            <?php else: ?>
                <div class="summary-grid">
                    <?php foreach ($attendance_summary as $summary): 
                        $attendance_class = $summary['percentage'] >= 75 ? 'good-attendance' : 
                                          ($summary['percentage'] >= 50 ? 'warning-attendance' : 'poor-attendance');
                    ?>
                        <div class="summary-card">
                            <h4><?php echo htmlspecialchars($summary['course_code']); ?></h4>
                            <p><strong>Attendance:</strong> 
                                <span class="<?php echo $attendance_class; ?>">
                                    <?php echo $summary['attended_sessions']; ?>/<?php echo $summary['total_sessions']; ?>
                                    (<?php echo $summary['percentage']; ?>%)
                                </span>
                            </p>
                            <p><small><?php echo htmlspecialchars($summary['course_name']); ?></small></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Detailed History -->
            <h3>Detailed Attendance History</h3>
            <?php if (empty($attendance_history)): ?>
                <div class="empty-state">
                    <h3>No Attendance Records Found</h3>
                    <p>No attendance records match your current filters.</p>
                    <?php if (!empty($course_filter) || !empty($month_filter)): ?>
                        <a href="attendance_history.php" class="btn btn-primary">View All Records</a>
                    <?php else: ?>
                        <p>Your attendance records will appear here once you start marking attendance.</p>
                        <a href="scan_qr.php" class="btn btn-primary">Scan QR Code to Mark Attendance</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="attendance-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Course</th>
                                <th>Session Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_history as $record): ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($record['timestamp'])); ?></td>
                                    <td><?php echo date('g:i A', strtotime($record['timestamp'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($record['course_code']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($record['course_name']); ?></small>
                                    </td>
                                    <td>
                                        <small>
                                            Session: <?php echo date('g:i A', strtotime($record['start_time'])); ?><br>
                                            to <?php echo date('g:i A', strtotime($record['expiry_time'])); ?>
                                        </small>
                                    </td>
                                    <td><span style="color: green; font-weight: bold;">✅ Present</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Export Options -->
                <div class="export-options">
                    <p><strong>Export your attendance data:</strong></p>
                    <a href="export_attendance.php?<?php echo http_build_query($_GET); ?>" class="btn btn-primary">📊 Export to Excel</a>
                    <a href="print_attendance.php?<?php echo http_build_query($_GET); ?>" class="btn btn-secondary" target="_blank">🖨️ Print Report</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>