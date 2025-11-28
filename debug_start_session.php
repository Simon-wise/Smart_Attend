<?php
// debug_start_session.php - Test session creation
require_once 'includes/config.php';
require_once 'includes/functions.php';

session_start();
$_SESSION['user_id'] = 1; // Set manually for testing
$_SESSION['user_type'] = 'lecturer';
$_SESSION['f_name'] = 'Test';
$_SESSION['l_name'] = 'Lecturer';

echo "<h2>Testing Session Creation</h2>";

// Test data
$course_id = 1; // Use an existing course ID
$duration = 5;

try {
    echo "Course ID: $course_id<br>";
    echo "Duration: $duration minutes<br>";
    
    // Verify course exists
    $stmt = $pdo->prepare("SELECT id, course_code FROM courses WHERE id = ?");
    $stmt->execute([$course_id]);
    $course = $stmt->fetch();
    
    if (!$course) {
        echo "❌ Course not found!<br>";
        exit;
    }
    echo "✅ Course found: " . $course['course_code'] . "<br>";
    
    // Generate token
    $token = bin2hex(random_bytes(32));
    echo "✅ Token generated: $token<br>";
    
    // Calculate times
    $start_time = date('Y-m-d H:i:s');
    $expiry_time = date('Y-m-d H:i:s', strtotime("+$duration minutes"));
    echo "✅ Start time: $start_time<br>";
    echo "✅ Expiry time: $expiry_time<br>";
    
    // Insert session
    $stmt = $pdo->prepare("INSERT INTO attendance_sessions (course_id, token, start_time, expiry_time) VALUES (?, ?, ?, ?)");
    $result = $stmt->execute([$course_id, $token, $start_time, $expiry_time]);
    
    if ($result) {
        echo "✅ Session inserted successfully!<br>";
        echo "Last insert ID: " . $pdo->lastInsertId() . "<br>";
    } else {
        echo "❌ Failed to insert session<br>";
    }
    
} catch(PDOException $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}
?>