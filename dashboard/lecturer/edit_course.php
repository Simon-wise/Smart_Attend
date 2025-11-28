<?php
// dashboard/lecturer/edit_course.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isLecturer()) {
    redirect('../../login.php');
}

$course_id = $_GET['id'] ?? 0;
$message = '';

// Fetch course details
try {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND lecturer_id = ?");
    $stmt->execute([$course_id, $_SESSION['user_id']]);
    $course = $stmt->fetch();
    
    if (!$course) {
        $_SESSION['message'] = "Course not found or access denied!";
        redirect('courses.php');
    }
} catch(PDOException $e) {
    $_SESSION['message'] = "Error: " . $e->getMessage();
    redirect('courses.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_code = trim($_POST['course_code'] ?? '');
    $course_name = trim($_POST['course_name'] ?? '');
    
    if (empty($course_code) || empty($course_name)) {
        $message = "Course code and name are required!";
    } else {
        try {
            // Check if course code already exists (excluding current course)
            $stmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? AND lecturer_id = ? AND id != ?");
            $stmt->execute([$course_code, $_SESSION['user_id'], $course_id]);
            
            if ($stmt->fetch()) {
                $message = "A course with this code already exists!";
            } else {
                // Update course
                $stmt = $pdo->prepare("UPDATE courses SET course_code = ?, course_name = ? WHERE id = ? AND lecturer_id = ?");
                $stmt->execute([$course_code, $course_name, $course_id, $_SESSION['user_id']]);
                
                $_SESSION['message'] = "Course updated successfully!";
                redirect('courses.php');
            }
        } catch(PDOException $e) {
            $message = "Error updating course: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #343a40; color: white; padding: 15px 20px; }
        .container { max-width: 600px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; }
        .nav-menu a { background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #0056b3; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; font-size: 16px; }
        button { background: #28a745; color: white; padding: 12px 30px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #218838; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #545b62; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .course-info { background: #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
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
            <h2>Edit Course</h2>
            
            <?php if ($message): ?>
                <div class="message error">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="course-info">
                <p><strong>Created:</strong> <?php echo date('M j, Y', strtotime($course['created_at'])); ?></p>
                <p><strong>Last Updated:</strong> <?php echo date('M j, Y g:i A', strtotime($course['created_at'])); ?></p>
            </div>

            <form method="POST">
                <div class="form-group">
                    <label for="course_code">Course Code:</label>
                    <input type="text" id="course_code" name="course_code" 
                           value="<?php echo htmlspecialchars($course['course_code']); ?>" 
                           required placeholder="e.g., CS101">
                </div>
                
                <div class="form-group">
                    <label for="course_name">Course Name:</label>
                    <input type="text" id="course_name" name="course_name" 
                           value="<?php echo htmlspecialchars($course['course_name']); ?>" 
                           required placeholder="e.g., Introduction to Computer Science">
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit">Update Course</button>
                    <a href="courses.php" class="btn-secondary" style="padding: 12px 30px; text-decoration: none; display: inline-block;">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>