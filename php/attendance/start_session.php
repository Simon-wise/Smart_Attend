<?php
// php/attendance/start_session.php - FIXED WITH UTC TIMES
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isLoggedIn() || !isLecturer()) {
    $_SESSION['message'] = "Please login as lecturer to start sessions.";
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'] ?? '';
    $duration = intval($_POST['duration'] ?? 5);

    // Validation
    if (empty($course_id) || $duration <= 0) {
        $_SESSION['message'] = "Please select a course and duration!";
        header("Location: ../../dashboard/lecturer/attendance_sessions.php");
        exit();
    }

    try {
        // Verify the course belongs to the logged-in lecturer
        $stmt = $pdo->prepare("SELECT id, course_code FROM courses WHERE id = ? AND lecturer_id = ?");
        $stmt->execute([$course_id, $_SESSION['user_id']]);
        $course = $stmt->fetch();
        
        if (!$course) {
            $_SESSION['message'] = "Invalid course selection!";
            header("Location: ../../dashboard/lecturer/attendance_sessions.php");
            exit();
        }

        // Generate unique token
        $token = bin2hex(random_bytes(32));
        
        // Calculate times using UTC
        $start_time = gmdate('Y-m-d H:i:s'); // UTC time
        $expiry_time = gmdate('Y-m-d H:i:s', strtotime("+$duration minutes")); // UTC time

        // Create attendance session
        $stmt = $pdo->prepare("INSERT INTO attendance_sessions (course_id, token, start_time, expiry_time) VALUES (?, ?, ?, ?)");
        $result = $stmt->execute([$course_id, $token, $start_time, $expiry_time]);
        
        if ($result) {
            $_SESSION['message'] = "Attendance session started successfully! QR code is now active for $duration minutes.";
        } else {
            $_SESSION['message'] = "Failed to create attendance session. Please try again.";
        }

        header("Location: ../../dashboard/lecturer/attendance_sessions.php");
        exit();

    } catch(PDOException $e) {
        $_SESSION['message'] = "Database error: " . $e->getMessage();
        header("Location: ../../dashboard/lecturer/attendance_sessions.php");
        exit();
    }
} else {
    header("Location: ../../dashboard/lecturer/attendance_sessions.php");
    exit();
}
?>