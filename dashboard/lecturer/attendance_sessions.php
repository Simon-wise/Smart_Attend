<?php
// dashboard/lecturer/attendance_sessions.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isLecturer()) {
    redirect('../../login.php');
}

$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// Handle session actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $session_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    try {
        // Verify the session belongs to the logged-in lecturer
        $stmt = $pdo->prepare("SELECT s.id FROM attendance_sessions s 
                              JOIN courses c ON s.course_id = c.id 
                              WHERE s.id = ? AND c.lecturer_id = ?");
        $stmt->execute([$session_id, $_SESSION['user_id']]);
        
        if ($stmt->fetch()) {
            switch ($action) {
                case 'end':
                    $stmt = $pdo->prepare("UPDATE attendance_sessions SET expiry_time = UTC_TIMESTAMP() WHERE id = ?");
                    $stmt->execute([$session_id]);
                    $_SESSION['message'] = "Session ended successfully!";
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM attendance_sessions WHERE id = ?");
                    $stmt->execute([$session_id]);
                    $_SESSION['message'] = "Session deleted successfully!";
                    break;
                    
                case 'pause':
                    // Add a pause_status column or use expiry_time to pause
                    $_SESSION['message'] = "Pause functionality coming soon!";
                    break;
            }
        } else {
            $_SESSION['message'] = "Session not found or access denied!";
        }
        
        redirect('attendance_sessions.php');
        
    } catch(PDOException $e) {
        $_SESSION['message'] = "Error: " . $e->getMessage();
        redirect('attendance_sessions.php');
    }
}

// Fetch lecturer's courses
try {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE lecturer_id = ? ORDER BY course_code");
    $stmt->execute([$_SESSION['user_id']]);
    $courses = $stmt->fetchAll();
} catch(PDOException $e) {
    $message = "Error fetching courses: " . $e->getMessage();
    $courses = [];
}

// Fetch active sessions
$active_sessions = [];
$expired_sessions = [];
try {
    $current_utc = gmdate('Y-m-d H:i:s');
    
    // Active sessions
    $stmt = $pdo->prepare("SELECT s.*, c.course_code, c.course_name 
                          FROM attendance_sessions s 
                          JOIN courses c ON s.course_id = c.id 
                          WHERE c.lecturer_id = ? AND s.expiry_time > ? 
                          ORDER BY s.created_at DESC");
    $stmt->execute([$_SESSION['user_id'], $current_utc]);
    $active_sessions = $stmt->fetchAll();
    
    // Expired sessions (last 24 hours)
    $stmt = $pdo->prepare("SELECT s.*, c.course_code, c.course_name 
                          FROM attendance_sessions s 
                          JOIN courses c ON s.course_id = c.id 
                          WHERE c.lecturer_id = ? AND s.expiry_time <= ? AND s.created_at > DATE_SUB(?, INTERVAL 1 DAY)
                          ORDER BY s.created_at DESC");
    $stmt->execute([$_SESSION['user_id'], $current_utc, $current_utc]);
    $expired_sessions = $stmt->fetchAll();
    
} catch(PDOException $e) {
    error_log("Error fetching sessions: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Sessions - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #343a40; color: white; padding: 15px 20px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; }
        .nav-menu a { background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #0056b3; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #218838; }
        .btn { padding: 8px 15px; text-decoration: none; border-radius: 4px; margin: 2px; font-size: 14px; display: inline-block; }
        .btn-primary { background: #007bff; color: white; }
        .btn-warning { background: #ffc107; color: black; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .session-list { display: grid; gap: 15px; margin-top: 20px; }
        .session-item { background: #f8f9fa; padding: 20px; border-radius: 8px; }
        .session-active { border-left: 4px solid #28a745; }
        .session-expired { border-left: 4px solid #dc3545; background: #f8d7da; }
        .qr-container { text-align: center; margin: 20px 0; padding: 20px; background: white; border: 2px solid #e9ecef; border-radius: 8px; }
        .qr-image { width: 250px; height: 250px; border: 1px solid #ddd; padding: 10px; background: white; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .timer-active { color: green; font-weight: bold; }
        .timer-warning { color: orange; font-weight: bold; }
        .timer-expired { color: red; font-weight: bold; }
        .session-actions { margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap; }
        .empty-state { text-align: center; padding: 40px; color: #6c757d; }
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

        <?php if ($message): ?>
            <div class="message success">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Start New Attendance Session</h2>
            
            <?php if (empty($courses)): ?>
                <div class="message info">
                    You need to create a course first. <a href="courses.php">Create a Course</a>
                </div>
            <?php else: ?>
                <form action="../../php/attendance/start_session.php" method="POST">
                    <div class="form-group">
                        <label for="course_id">Select Course:</label>
                        <select id="course_id" name="course_id" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>">
                                    <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="duration">Session Duration (minutes):</label>
                        <select id="duration" name="duration" required>
                            <option value="1">1 minute</option>
                            <option value="2">2 minutes</option>
                            <option value="5" selected>5 minutes</option>
                            <option value="10">10 minutes</option>
                            <option value="15">15 minutes</option>
                            <option value="30">30 minutes</option>
                            <option value="45">45 minutes</option>
                            <option value="60">60 minutes</option>
                        </select>
                    </div>
                    
                    <button type="submit">Start Attendance Session</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Active Sessions -->
        <div class="card">
            <h2>Active Attendance Sessions (<?php echo count($active_sessions); ?>)</h2>
            
            <?php if (empty($active_sessions)): ?>
                <div class="empty-state">
                    <h3>No Active Sessions</h3>
                    <p>Start a new session above to begin taking attendance.</p>
                </div>
            <?php else: ?>
                <div class="session-list">
                    <?php foreach ($active_sessions as $session): ?>
                        <div class="session-item session-active">
                            <h3><?php echo htmlspecialchars($session['course_code'] . ' - ' . $session['course_name']); ?></h3>
                            <p><strong>Started:</strong> <?php echo date('M j, Y g:i A', strtotime($session['start_time'])); ?> UTC</p>
                            <p><strong>Expires:</strong> <?php echo date('M j, Y g:i A', strtotime($session['expiry_time'])); ?> UTC</p>
                            <p><strong>Time Left:</strong> 
                                <span id="timer-<?php echo $session['id']; ?>" class="timer-active">
                                    Calculating...
                                </span>
                            </p>
                            
                            <div class="qr-container">
                                <h4>Scan this QR Code:</h4>
                                <?php
                                $scan_url = "http://localhost/qr-attendance-system/scan.php?token=" . $session['token'];
                                $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($scan_url);
                                ?>
                                <img src="<?php echo $qr_url; ?>" 
                                     alt="QR Code"
                                     class="qr-image">
                                <p><small>Students scan this to mark attendance</small></p>
                                <p><strong>Direct Link:</strong><br>
                                   <a href="<?php echo $scan_url; ?>" target="_blank" style="font-size: 12px;">
                                       <?php echo $scan_url; ?>
                                   </a>
                                </p>
                            </div>
                            
                            <div class="session-actions">
                                <a href="?action=end&id=<?php echo $session['id']; ?>" class="btn btn-warning" onclick="return confirm('End this session early?')">
                                    ⏹️ End Session
                                </a>
                                <a href="view_attendance.php?session_id=<?php echo $session['id']; ?>" class="btn btn-primary">
                                    👥 View Attendance
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Expired Sessions -->
        <div class="card">
            <h2>Recent Expired Sessions (<?php echo count($expired_sessions); ?>)</h2>
            
            <?php if (empty($expired_sessions)): ?>
                <div class="empty-state">
                    <h3>No Recent Expired Sessions</h3>
                    <p>Expired sessions from the last 24 hours will appear here.</p>
                </div>
            <?php else: ?>
                <div class="session-list">
                    <?php foreach ($expired_sessions as $session): ?>
                        <div class="session-item session-expired">
                            <h3><?php echo htmlspecialchars($session['course_code'] . ' - ' . $session['course_name']); ?></h3>
                            <p><strong>Started:</strong> <?php echo date('M j, Y g:i A', strtotime($session['start_time'])); ?> UTC</p>
                            <p><strong>Expired:</strong> <?php echo date('M j, Y g:i A', strtotime($session['expiry_time'])); ?> UTC</p>
                            <p><strong>Status:</strong> <span class="timer-expired">EXPIRED</span></p>
                            
                            <div class="session-actions">
                                <a href="view_attendance.php?session_id=<?php echo $session['id']; ?>" class="btn btn-primary">
                                    👥 View Attendance
                                </a>
                                <a href="?action=delete&id=<?php echo $session['id']; ?>" class="btn btn-danger" onclick="return confirm('Permanently delete this session?')">
                                    🗑️ Delete
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

<script>
    // Simple reliable timer function
    function startTimers() {
        <?php foreach ($active_sessions as $session): ?>
            (function() {
                const sessionId = <?php echo $session['id']; ?>;
                const expiryTime = new Date("<?php echo $session['expiry_time']; ?>Z");
                const timerElement = document.getElementById('timer-' + sessionId);
                
                if (!timerElement) {
                    console.error('Timer element not found for session:', sessionId);
                    return;
                }
                
                function updateTimer() {
                    const now = new Date();
                    const distance = expiryTime - now;
                    
                    if (distance <= 0) {
                        timerElement.innerHTML = "EXPIRED";
                        timerElement.className = "timer-expired";
                        // Stop this timer
                        clearInterval(timerInterval);
                        // Reload page after 3 seconds
                        setTimeout(() => window.location.reload(), 3000);
                    } else {
                        const minutes = Math.floor(distance / (1000 * 60));
                        const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                        timerElement.innerHTML = minutes + "m " + seconds + "s";
                        
                        if (minutes < 1) {
                            timerElement.className = "timer-warning";
                        } else {
                            timerElement.className = "timer-active";
                        }
                    }
                }
                
                // Start the timer for this session
                const timerInterval = setInterval(updateTimer, 1000);
                updateTimer(); // Initial call
                
            })();
        <?php endforeach; ?>
    }
    
    // Start all timers when page loads
    document.addEventListener('DOMContentLoaded', startTimers);
</script>
</body>
</html>