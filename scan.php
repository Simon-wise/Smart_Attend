<?php
// scan.php - QR Code Scanner with Camera
require_once 'includes/config.php';
require_once 'includes/functions.php';

$token = $_GET['token'] ?? '';
$message = '';
$success = false;
$session_info = null;

// Process token if provided (from manual entry or scanned QR)
if (!empty($token)) {
    processAttendance($token);
}

function processAttendance($token) {
    global $pdo, $message, $success, $session_info;
    
    try {
        $stmt = $pdo->prepare("SELECT s.*, c.course_code, c.course_name 
                              FROM attendance_sessions s 
                              JOIN courses c ON s.course_id = c.id 
                              WHERE s.token = ? AND s.expiry_time > UTC_TIMESTAMP()");
        $stmt->execute([$token]);
        $session = $stmt->fetch();

        if ($session) {
            // Check if student is logged in
            if (!isLoggedIn() || !isStudent()) {
                $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] . '?token=' . $token;
                $_SESSION['message'] = "Please login as student to mark attendance.";
                redirect('login.php');
            }

            $student_id = $_SESSION['user_id'];
            
            // Check if student is enrolled in the course
            $stmt = $pdo->prepare("SELECT cs.id FROM course_students cs WHERE cs.course_id = ? AND cs.student_id = ?");
            $stmt->execute([$session['course_id'], $student_id]);
            
            if (!$stmt->fetch()) {
                $message = "Error: You are not enrolled in " . $session['course_code'];
            } else {
                // Check for duplicate attendance
                $stmt = $pdo->prepare("SELECT id FROM attendance_records WHERE session_id = ? AND student_id = ?");
                $stmt->execute([$session['id'], $student_id]);
                
                if ($stmt->fetch()) {
                    $message = "You have already marked attendance for " . $session['course_code'] . " session.";
                } else {
                    // Mark attendance
                    $timestamp = date('Y-m-d H:i:s');
                    $stmt = $pdo->prepare("INSERT INTO attendance_records (session_id, student_id, timestamp) VALUES (?, ?, ?)");
                    $stmt->execute([$session['id'], $student_id, $timestamp]);
                    
                    $message = "✅ Attendance marked successfully for " . $session['course_code'] . " - " . $session['course_name'] . "!";
                    $success = true;
                    $session_info = $session;
                }
            }
        } else {
            $message = "❌ Invalid or expired QR code. Please ask your lecturer for a new one.";
        }
    } catch(PDOException $e) {
        $message = "System error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Scanner - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f8f9fa; }
        .container { max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #28a745; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #dc3545; }
        .info { background: #d1ecf1; color: #0c5460; padding: 15px; border-radius: 4px; margin-bottom: 20px; border-left: 4px solid #17a2b8; }
        .scanner-container { margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        #qr-scanner { width: 100%; max-width: 400px; margin: 0 auto; }
        #qr-video { width: 100%; border: 2px solid #007bff; border-radius: 8px; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px; margin: 5px; border: none; cursor: pointer; }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
        .btn-warning { background: #ffc107; color: black; }
        .btn-warning:hover { background: #e0a800; }
        .manual-entry { background: #fff3cd; padding: 15px; border-radius: 8px; margin: 20px 0; }
        .session-info { background: #e7f3ff; padding: 15px; border-radius: 8px; margin: 15px 0; text-align: left; }
        .hidden { display: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📱 QR Attendance Scanner</h1>
        
        <?php if (!empty($message)): ?>
            <div class="<?php echo $success ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
                <?php if ($success && $session_info): ?>
                    <div class="session-info">
                        <strong>Course:</strong> <?php echo $session_info['course_code'] . ' - ' . $session_info['course_name']; ?><br>
                        <strong>Time:</strong> <?php echo date('M j, Y g:i A'); ?><br>
                        <strong>Session:</strong> <?php echo date('g:i A', strtotime($session_info['start_time'])); ?> to <?php echo date('g:i A', strtotime($session_info['expiry_time'])); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- QR Code Scanner -->
        <div class="scanner-container" id="scanner-section">
            <h3>Scan QR Code</h3>
            <p>Point your camera at the QR code shown by your lecturer</p>
            
            <div id="qr-scanner">
                <video id="qr-video" playsinline></video>
                <div id="qr-status">Initializing camera...</div>
            </div>
            
            <div style="margin: 15px 0;">
                <button id="start-camera" class="btn btn-success">🎥 Start Camera</button>
                <button id="stop-camera" class="btn btn-warning" style="display: none;">⏹️ Stop Camera</button>
            </div>
        </div>

        <!-- Manual Token Entry -->
        <div class="manual-entry">
            <h3>Manual Entry</h3>
            <p>If camera isn't working, enter the token manually:</p>
            <form method="GET" style="display: flex; gap: 10px; justify-content: center; align-items: center; flex-wrap: wrap;">
                <input type="text" name="token" placeholder="Enter session token" 
                       style="padding: 10px; border: 1px solid #ddd; border-radius: 4px; min-width: 200px;"
                       value="<?php echo htmlspecialchars($token); ?>">
                <button type="submit" class="btn">Submit Token</button>
            </form>
        </div>

        <!-- Navigation -->
        <div style="margin-top: 30px; border-top: 1px solid #dee2e6; padding-top: 20px;">
            <?php if (isLoggedIn() && isStudent()): ?>
                <a href="/qr-attendance-system/dashboard/student/" class="btn">Student Dashboard</a>
                <a href="/qr-attendance-system/dashboard/student/scan_qr.php" class="btn">Back to Scanner</a>
            <?php else: ?>
                <a href="login.php" class="btn">Student Login</a>
            <?php endif; ?>
            <a href="/qr-attendance-system/" class="btn">Home Page</a>
        </div>
    </div>

    <!-- QR Scanner JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script>
        // QR Scanner Elements
        const video = document.getElementById('qr-video');
        const status = document.getElementById('qr-status');
        const startBtn = document.getElementById('start-camera');
        const stopBtn = document.getElementById('stop-camera');
        let stream = null;
        let scanning = false;

        // Start Camera Function
        startBtn.addEventListener('click', async () => {
            try {
                status.textContent = 'Requesting camera...';
                
                // Request camera access
                stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        facingMode: "environment", // Prefer rear camera
                        width: { ideal: 1280 },
                        height: { ideal: 720 }
                    } 
                });
                
                video.srcObject = stream;
                video.play();
                
                status.textContent = 'Camera started. Point at QR code...';
                startBtn.style.display = 'none';
                stopBtn.style.display = 'inline-block';
                scanning = true;
                
                // Start QR scanning
                scanQRCode();
                
            } catch (err) {
                console.error('Camera error:', err);
                status.textContent = '❌ Camera access denied. Please allow camera permissions or use manual entry.';
                status.style.color = 'red';
            }
        });

        // Stop Camera Function
        stopBtn.addEventListener('click', () => {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                video.srcObject = null;
            }
            scanning = false;
            startBtn.style.display = 'inline-block';
            stopBtn.style.display = 'none';
            status.textContent = 'Camera stopped.';
        });

        // QR Code Scanning Function
        function scanQRCode() {
            if (!scanning) return;

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            function tick() {
                if (video.readyState === video.HAVE_ENOUGH_DATA) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    
                    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                    const code = jsQR(imageData.data, imageData.width, imageData.height);
                    
                    if (code) {
                        status.textContent = '✅ QR Code detected! Processing...';
                        status.style.color = 'green';
                        
                        // Extract token from URL (assuming format: .../scan.php?token=ABC123)
                        const url = new URL(code.data);
                        const token = url.searchParams.get('token');
                        
                        if (token) {
                            // Redirect to process the token
                            window.location.href = `scan.php?token=${token}`;
                        } else {
                            status.textContent = '❌ Invalid QR code format.';
                            status.style.color = 'red';
                            setTimeout(() => {
                                status.textContent = 'Point at QR code...';
                                status.style.color = 'black';
                            }, 2000);
                        }
                    }
                }
                
                if (scanning) {
                    requestAnimationFrame(tick);
                }
            }
            
            tick();
        }

        // Auto-start camera if no token provided and page is loaded directly
        document.addEventListener('DOMContentLoaded', () => {
            const urlParams = new URLSearchParams(window.location.search);
            if (!urlParams.has('token')) {
                // Auto-start camera after a brief delay
                setTimeout(() => {
                    startBtn.click();
                }, 1000);
            }
        });

        // Handle page visibility changes
        document.addEventListener('visibilitychange', () => {
            if (document.hidden && stream) {
                // Stop camera when page is hidden to save resources
                stopBtn.click();
            }
        });
    </script>
</body>
</html>