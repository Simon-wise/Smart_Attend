<?php
// dashboard/lecturer/index.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isLecturer()) {
    redirect('../../login.php');
}

// Get course count
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as course_count FROM courses WHERE lecturer_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $course_count = $stmt->fetch()['course_count'];
} catch(PDOException $e) {
    $course_count = 0;
}

// Get student count across all courses
try {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT cs.student_id) as student_count 
                          FROM course_students cs 
                          JOIN courses c ON cs.course_id = c.id 
                          WHERE c.lecturer_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $student_count = $stmt->fetch()['student_count'];
} catch(PDOException $e) {
    $student_count = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Dashboard - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #343a40; color: white; padding: 15px 20px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .welcome { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-top: 15px; }
        .nav-menu a { background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #0056b3; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 20px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2em; font-weight: bold; color: #007bff; }
        .stat-label { color: #6c757d; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>QR Attendance System</h1>
        <p>Welcome, <?php echo $_SESSION['f_name'] . ' ' . $_SESSION['l_name']; ?> (Lecturer)</p>
    </div>
    
    <div class="container">
        <div class="welcome">
            <h2>Lecturer Dashboard</h2>
            <p>Manage your courses and track student attendance.</p>
            
            <div class="nav-menu">
                <a href="courses.php">My Courses</a>
                <a href="enroll_students.php">Enroll Students</a>
                <a href="attendance_sessions.php">Start Attendance</a>
                <a href="#">View Reports</a>
                <a href="../../php/auth/logout.php">Logout</a>
            </div>
        </div>
        
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $course_count; ?></div>
                <div class="stat-label">Total Courses</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $student_count; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">0</div>
                <div class="stat-label">Active Sessions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">0</div>
                <div class="stat-label">Today's Attendance</div>
            </div>
        </div>
    </div>
</body>
</html>