<?php
// dashboard/student/my_courses.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isStudent()) {
    redirect('../../login.php');
}

// Get student's enrolled courses with detailed attendance
try {
    $stmt = $pdo->prepare("SELECT c.*, cs.enrolled_at 
                          FROM courses c 
                          JOIN course_students cs ON c.id = cs.course_id 
                          WHERE cs.student_id = ? 
                          ORDER BY c.course_code");
    $stmt->execute([$_SESSION['user_id']]);
    $courses = $stmt->fetchAll();
    
    // Get attendance details for each course - FIXED QUERY
    $course_attendance = [];
    $attendance_stats = [];
    
    foreach ($courses as $course) {
        // Get all sessions for this course (including future ones)
        $stmt = $pdo->prepare("SELECT s.id, s.start_time, s.expiry_time, ar.timestamp 
                              FROM attendance_sessions s 
                              LEFT JOIN attendance_records ar ON s.id = ar.session_id AND ar.student_id = ?
                              WHERE s.course_id = ? 
                              ORDER BY s.start_time DESC");
        $stmt->execute([$_SESSION['user_id'], $course['id']]);
        $all_sessions = $stmt->fetchAll();
        
        // Get only completed sessions (expired)
        $completed_sessions = array_filter($all_sessions, function($session) {
            return strtotime($session['expiry_time']) < time();
        });
        
        // Get attendance count
        $attended_sessions = count(array_filter($completed_sessions, function($session) {
            return !empty($session['timestamp']);
        }));
        
        $total_sessions = count($completed_sessions);
        $percentage = $total_sessions > 0 ? round(($attended_sessions / $total_sessions) * 100, 2) : 0;
        
        $course_attendance[$course['id']] = $completed_sessions;
        $attendance_stats[$course['id']] = [
            'total_sessions' => $total_sessions,
            'attended_sessions' => $attended_sessions,
            'percentage' => $percentage,
            'all_sessions' => $all_sessions
        ];
    }
    
} catch(PDOException $e) {
    error_log("Error in my_courses.php: " . $e->getMessage());
    $courses = [];
    $course_attendance = [];
    $attendance_stats = [];
}

// Debug information (remove in production)
$debug_info = [
    'student_id' => $_SESSION['user_id'],
    'courses_count' => count($courses),
    'current_time' => date('Y-m-d H:i:s'),
    'current_utc' => gmdate('Y-m-d H:i:s')
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #28a745; color: white; padding: 15px 20px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .nav-menu a { background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #138496; }
        .course-list { display: grid; gap: 20px; margin-top: 20px; }
        .course-item { background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #17a2b8; }
        .session-list { margin-top: 15px; }
        .session-item { background: white; padding: 10px; margin: 5px 0; border-radius: 4px; border-left: 3px solid #28a745; }
        .session-missed { border-left-color: #dc3545; background: #f8d7da; }
        .session-upcoming { border-left-color: #ffc107; background: #fff3cd; }
        .empty-state { text-align: center; padding: 40px; color: #6c757d; }
        .attendance-stats { display: flex; gap: 20px; margin: 10px 0; flex-wrap: wrap; }
        .stat { background: white; padding: 10px 15px; border-radius: 4px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .progress-bar { background: #e9ecef; border-radius: 10px; height: 10px; margin: 10px 0; overflow: hidden; }
        .progress-fill { background: #28a745; height: 100%; transition: width 0.3s ease; }
        .good-attendance { color: #28a745; }
        .warning-attendance { color: #ffc107; }
        .poor-attendance { color: #dc3545; }
        .debug-info { background: #f8f9fa; padding: 10px; border-radius: 4px; margin: 10px 0; font-size: 12px; color: #6c757d; display: none; } /* Hidden by default */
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

        <!-- Debug Information (Enable for testing) -->
        <div class="debug-info">
            <strong>Debug Info:</strong><br>
            Student ID: <?php echo $debug_info['student_id']; ?><br>
            Courses: <?php echo $debug_info['courses_count']; ?><br>
            Current Time: <?php echo $debug_info['current_time']; ?><br>
            Current UTC: <?php echo $debug_info['current_utc']; ?>
        </div>

        <div class="card">
            <h2>My Courses & Attendance Details</h2>
            
            <?php if (empty($courses)): ?>
                <div class="empty-state">
                    <h3>No Courses Enrolled</h3>
                    <p>You are not enrolled in any courses yet. Please contact your lecturer.</p>
                </div>
            <?php else: ?>
                <div class="course-list">
                    <?php foreach ($courses as $course): 
                        $stats = $attendance_stats[$course['id']] ?? ['total_sessions' => 0, 'attended_sessions' => 0, 'percentage' => 0];
                        $sessions = $course_attendance[$course['id']] ?? [];
                        $all_sessions = $stats['all_sessions'] ?? [];
                        
                        $percentage = $stats['percentage'];
                        $attendance_class = $percentage >= 75 ? 'good-attendance' : 
                                          ($percentage >= 50 ? 'warning-attendance' : 'poor-attendance');
                        
                        // Count upcoming sessions
                        $upcoming_sessions = array_filter($all_sessions, function($session) {
                            return strtotime($session['expiry_time']) > time();
                        });
                    ?>
                        <div class="course-item">
                            <h3><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></h3>
                            
                            <!-- Attendance Progress Bar -->
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo min($percentage, 100); ?>%"></div>
                            </div>
                            
                            <div class="attendance-stats">
                                <div class="stat">
                                    <strong>Completed Sessions</strong><br>
                                    <?php echo $stats['total_sessions']; ?>
                                </div>
                                <div class="stat">
                                    <strong>Attended</strong><br>
                                    <?php echo $stats['attended_sessions']; ?>
                                </div>
                                <div class="stat">
                                    <strong>Missed</strong><br>
                                    <?php echo $stats['total_sessions'] - $stats['attended_sessions']; ?>
                                </div>
                                <div class="stat">
                                    <strong>Attendance</strong><br>
                                    <span class="<?php echo $attendance_class; ?>">
                                        <?php echo $percentage; ?>%
                                    </span>
                                </div>
                                <?php if (count($upcoming_sessions) > 0): ?>
                                <div class="stat" style="background: #fff3cd;">
                                    <strong>Upcoming</strong><br>
                                    <?php echo count($upcoming_sessions); ?> sessions
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <h4>Session History:</h4>
                            <div class="session-list">
                                <?php if (empty($all_sessions)): ?>
                                    <p>No sessions scheduled for this course yet.</p>
                                <?php else: ?>
                                    <?php foreach ($all_sessions as $session): 
                                        $is_completed = strtotime($session['expiry_time']) < time();
                                        $is_attended = !empty($session['timestamp']);
                                        $session_class = $is_completed ? 
                                            ($is_attended ? '' : 'session-missed') : 
                                            'session-upcoming';
                                    ?>
                                        <div class="session-item <?php echo $session_class; ?>">
                                            <strong>
                                                <?php echo date('M j, Y g:i A', strtotime($session['start_time'])); ?>
                                                <?php if (!$is_completed): ?>
                                                    (Upcoming)
                                                <?php endif; ?>
                                            </strong><br>
                                            <?php if ($is_completed): ?>
                                                <?php if ($is_attended): ?>
                                                    ✅ Attended at <?php echo date('g:i A', strtotime($session['timestamp'])); ?>
                                                <?php else: ?>
                                                    ❌ Missed
                                                <?php endif; ?>
                                            <?php else: ?>
                                                ⏰ Expires at <?php echo date('g:i A', strtotime($session['expiry_time'])); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div style="margin-top: 15px; font-size: 14px; color: #6c757d;">
                                <strong>Enrolled:</strong> <?php echo date('M j, Y', strtotime($course['enrolled_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Refresh Button -->
                <div style="text-align: center; margin-top: 20px;">
                    <button onclick="window.location.reload()" class="btn" style="background: #17a2b8; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;">
                        🔄 Refresh Attendance Data
                    </button>
                    <p style="font-size: 12px; color: #6c757d; margin-top: 5px;">
                        Last updated: <?php echo date('g:i A'); ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto-refresh page every 30 seconds to show updated attendance
        setInterval(() => {
            const shouldRefresh = confirm('Refresh attendance data?');
            if (shouldRefresh) {
                window.location.reload();
            }
        }, 30000); // 30 seconds

        // Show debug info with Ctrl+D
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                const debugInfo = document.querySelector('.debug-info');
                debugInfo.style.display = debugInfo.style.display === 'none' ? 'block' : 'none';
            }
        });
    </script>
</body>
</html>