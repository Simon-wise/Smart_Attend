<?php
// dashboard/student/scan_qr.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isStudent()) {
    redirect('../../login.php');
}

$message = '';
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// Get recent scans for this student
try {
    $stmt = $pdo->prepare("SELECT ar.timestamp, c.course_code, c.course_name 
                          FROM attendance_records ar 
                          JOIN attendance_sessions s ON ar.session_id = s.id 
                          JOIN courses c ON s.course_id = c.id 
                          WHERE ar.student_id = ? 
                          ORDER BY ar.timestamp DESC 
                          LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_scans = $stmt->fetchAll();
} catch(PDOException $e) {
    $recent_scans = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #28a745; color: white; padding: 15px 20px; }
        .container { max-width: 800px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .nav-menu a { background: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #138496; }
        .scan-section { text-align: center; padding: 30px; background: #e9ecef; border-radius: 8px; margin: 20px 0; }
        .btn { padding: 12px 24px; text-decoration: none; border-radius: 4px; font-size: 16px; display: inline-block; margin: 10px; }
        .btn-success { background: #28a745; color: white; }
        .btn-primary { background: #007bff; color: white; }
        .message { padding: 15px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .recent-scans { margin-top: 30px; }
        .scan-item { background: #f8f9fa; padding: 10px; margin: 5px 0; border-radius: 4px; border-left: 4px solid #28a745; }
        .instructions { background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107; }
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

        <?php if ($message): ?>
            <div class="message <?php echo strpos($message, 'Error') !== false ? 'error' : (strpos($message, 'already') !== false ? 'info' : 'success'); ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h2>Scan QR Code for Attendance</h2>

            <!-- Instructions -->
            <div class="instructions">
                <h3>📋 How to Mark Attendance:</h3>
                <ol style="text-align: left; margin: 10px 0; padding-left: 20px;">
                    <li>Wait for your lecturer to display the QR code in class</li>
                    <li>Click the "Open QR Scanner" button below</li>
                    <li>Allow camera access when prompted</li>
                    <li>Point your camera at the QR code</li>
                    <li>Your attendance will be marked automatically</li>
                </ol>
                <p><strong>Note:</strong> You must be physically present in class. QR codes expire quickly!</p>
            </div>

            <!-- QR Scanning Section -->
            <div class="scan-section">
                <h3>🎯 Ready to Scan</h3>
                <p>Click the button below to open the QR code scanner.</p>
                
                <a href="../../scan.php" class="btn btn-success" style="font-size: 18px; padding: 15px 30px;">
                    📱 Open QR Scanner
                </a>
                
                <p style="margin-top: 15px; font-size: 14px; color: #6c757d;">
                    Alternatively, if your lecturer provided a direct link, you can use that instead.
                </p>
            </div>

            <!-- Manual Entry (Fallback) -->
            <div style="text-align: center; margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                <h4>Manual Token Entry</h4>
                <p>If QR scanning isn't working, ask your lecturer for the session token:</p>
                <form action="../../scan.php" method="GET" style="display: inline-block;">
                    <input type="text" name="token" placeholder="Enter session token" 
                           style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; width: 300px; margin-right: 10px;">
                    <button type="submit" class="btn btn-primary">Submit Token</button>
                </form>
            </div>

            <!-- Recent Scans -->
            <?php if (!empty($recent_scans)): ?>
                <div class="recent-scans">
                    <h3>Recent Attendance Records</h3>
                    <?php foreach ($recent_scans as $scan): ?>
                        <div class="scan-item">
                            <strong><?php echo htmlspecialchars($scan['course_code']); ?></strong> - 
                            <?php echo date('M j, Y g:i A', strtotime($scan['timestamp'])); ?>
                        </div>
                    <?php endforeach; ?>
                    <div style="text-align: center; margin-top: 15px;">
                        <a href="attendance_history.php" class="btn btn-primary">View Full History</a>
                    </div>
                </div>
            <?php else: ?>
                <div style="text-align: center; margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                    <h3>No Recent Attendance</h3>
                    <p>Your recent attendance records will appear here after you scan QR codes.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Troubleshooting -->
        <div class="card">
            <h3>❓ Troubleshooting</h3>
            <div style="text-align: left;">
                <p><strong>Camera not working?</strong></p>
                <ul>
                    <li>Make sure you've allowed camera access for this website</li>
                    <li>Try using a different browser (Chrome or Firefox work best)</li>
                    <li>Ensure you have a working camera on your device</li>
                </ul>
                
                <p><strong>QR code not scanning?</strong></p>
                <ul>
                    <li>Make sure you're pointing directly at the QR code</li>
                    <li>Ensure good lighting in the room</li>
                    <li>Try getting closer to the displayed QR code</li>
                    <li>Use the manual token entry as a backup</li>
                </ul>
                
                <p><strong>Getting an error message?</strong></p>
                <ul>
                    <li>QR codes expire quickly - make sure you're scanning during class time</li>
                    <li>You can only mark attendance once per session</li>
                    <li>You must be enrolled in the course to mark attendance</li>
                    <li>Contact your lecturer if problems persist</li>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>