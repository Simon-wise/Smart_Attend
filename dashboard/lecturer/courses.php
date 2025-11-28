<?php
// dashboard/lecturer/courses.php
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

// Fetch lecturer's courses
try {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE lecturer_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $courses = $stmt->fetchAll();
} catch(PDOException $e) {
    $message = "Error fetching courses: " . $e->getMessage();
    $courses = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - QR Attendance</title>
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
        input[type="text"], input[type="email"] { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #218838; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .btn-secondary { background: #6c757d; }
        .btn-secondary:hover { background: #545b62; }
        .course-list { display: grid; gap: 15px; }
        .course-item { background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #007bff; }
        .course-actions { margin-top: 10px; display: flex; gap: 10px; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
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
            <a href="../../php/auth/logout.php">Logout</a>
        </div>

        <?php if ($message): ?>
            <div class="message success"><?php echo $message; ?></div>
        <?php endif; ?>

        <div class="card">
            <h2>Create New Course</h2>
            <form action="../../php/courses/create_course.php" method="POST">
                <div class="form-group">
                    <label for="course_code">Course Code:</label>
                    <input type="text" id="course_code" name="course_code" required placeholder="e.g., CS101">
                </div>
                
                <div class="form-group">
                    <label for="course_name">Course Name:</label>
                    <input type="text" id="course_name" name="course_name" required placeholder="e.g., Introduction to Computer Science">
                </div>
                
                <button type="submit">Create Course</button>
            </form>
        </div>

        <div class="card">
            <h2>My Courses (<?php echo count($courses); ?>)</h2>
            
            <?php if (empty($courses)): ?>
                <p>No courses found. Create your first course above.</p>
            <?php else: ?>
                <div class="course-list">
                    <?php foreach ($courses as $course): ?>
                    <div class="course-item">
                        <h3><?php echo htmlspecialchars($course['course_code']); ?> - <?php echo htmlspecialchars($course['course_name']); ?></h3>
                        <p><strong>Created:</strong> <?php echo date('M j, Y', strtotime($course['created_at'])); ?></p>
                        
                        <div class="course-actions">
                            <a href="enroll_students.php?course_id=<?php echo $course['id']; ?>" class="btn-secondary" style="padding: 5px 10px; text-decoration: none;">➕ Enroll Students</a>
                            <a href="manage_students.php?course_id=<?php echo $course['id']; ?>" class="btn-secondary" style="padding: 5px 10px; text-decoration: none;">👥 Manage Students</a>
                            <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn-secondary" style="padding: 5px 10px; text-decoration: none;">✏️ Edit</a>
                            <a href="delete_course.php?id=<?php echo $course['id']; ?>" class="btn-danger" style="padding: 5px 10px; text-decoration: none;" onclick="return confirm('Are you sure you want to delete this course? This will also delete all attendance sessions and records for this course.')">🗑️ Delete</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>