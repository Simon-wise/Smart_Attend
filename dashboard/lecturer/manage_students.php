<?php
// dashboard/lecturer/manage_students.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isLecturer()) {
    redirect('../../login.php');
}

$course_id = $_GET['course_id'] ?? 0;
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

// Handle student removal
if (isset($_GET['remove_student'])) {
    $student_id = $_GET['remove_student'];
    
    try {
        // Verify the student is enrolled in this course
        $stmt = $pdo->prepare("SELECT cs.id FROM course_students cs WHERE cs.course_id = ? AND cs.student_id = ?");
        $stmt->execute([$course_id, $student_id]);
        
        if ($stmt->fetch()) {
            // Remove student from course
            $stmt = $pdo->prepare("DELETE FROM course_students WHERE course_id = ? AND student_id = ?");
            $stmt->execute([$course_id, $student_id]);
            
            $_SESSION['message'] = "Student removed from course successfully!";
            redirect("manage_students.php?course_id=" . $course_id);
        } else {
            $message = "Student not found in this course!";
        }
    } catch(PDOException $e) {
        $message = "Error removing student: " . $e->getMessage();
    }
}

// Fetch enrolled students with attendance stats
try {
    $stmt = $pdo->prepare("SELECT s.id, s.registration_no, s.f_name, s.l_name, cs.enrolled_at,
                                  COUNT(ar.id) as attendance_count,
                                  (SELECT COUNT(*) FROM attendance_sessions ass WHERE ass.course_id = ? AND ass.expiry_time < UTC_TIMESTAMP()) as total_sessions
                           FROM students s 
                           JOIN course_students cs ON s.id = cs.student_id 
                           LEFT JOIN attendance_records ar ON s.id = ar.student_id 
                           LEFT JOIN attendance_sessions ass ON ar.session_id = ass.id AND ass.course_id = ?
                           WHERE cs.course_id = ? 
                           GROUP BY s.id, s.registration_no, s.f_name, s.l_name, cs.enrolled_at
                           ORDER BY s.registration_no");
    $stmt->execute([$course_id, $course_id, $course_id]);
    $enrolled_students = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $enrolled_students = [];
    error_log("Error fetching students: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - QR Attendance</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #f8f9fa; }
        .header { background: #343a40; color: white; padding: 15px 20px; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 20px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .nav-menu { display: flex; gap: 10px; margin-bottom: 20px; }
        .nav-menu a { background: #007bff; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; }
        .nav-menu a:hover { background: #0056b3; }
        .btn { padding: 8px 15px; text-decoration: none; border-radius: 4px; margin: 2px; font-size: 14px; display: inline-block; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-success { background: #28a745; color: white; }
        .students-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .students-table th, .students-table td { padding: 12px; text-align: left; border-bottom: 1px solid #dee2e6; }
        .students-table th { background: #f8f9fa; font-weight: bold; }
        .students-table tr:hover { background: #f8f9fa; }
        .empty-state { text-align: center; padding: 40px; color: #6c757d; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .course-info { background: #e9ecef; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .progress-bar { background: #e9ecef; border-radius: 10px; height: 8px; margin: 5px 0; overflow: hidden; }
        .progress-fill { background: #28a745; height: 100%; }
        .good-attendance { color: #28a745; }
        .warning-attendance { color: #ffc107; }
        .poor-attendance { color: #dc3545; }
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

        <?php if (isset($_SESSION['message'])): ?>
            <div class="message success">
                <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="message error">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Manage Students - <?php echo htmlspecialchars($course['course_code']); ?></h2>
                <div>
                    <a href="enroll_students.php?course_id=<?php echo $course_id; ?>" class="btn btn-success">➕ Enroll New Students</a>
                    <a href="courses.php" class="btn btn-secondary">← Back to Courses</a>
                </div>
            </div>

            <div class="course-info">
                <h3><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></h3>
                <p><strong>Total Enrolled Students:</strong> <?php echo count($enrolled_students); ?></p>
            </div>

            <h3>Enrolled Students</h3>
            <?php if (empty($enrolled_students)): ?>
                <div class="empty-state">
                    <h3>No Students Enrolled</h3>
                    <p>No students are currently enrolled in this course.</p>
                    <a href="enroll_students.php?course_id=<?php echo $course_id; ?>" class="btn btn-success">Enroll Students</a>
                </div>
            <?php else: ?>
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Registration No.</th>
                            <th>Student Name</th>
                            <th>Enrollment Date</th>
                            <th>Attendance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrolled_students as $index => $student): 
                            $total_sessions = $student['total_sessions'] ?: 0;
                            $attendance_count = $student['attendance_count'] ?: 0;
                            $percentage = $total_sessions > 0 ? round(($attendance_count / $total_sessions) * 100, 2) : 0;
                            $attendance_class = $percentage >= 75 ? 'good-attendance' : 
                                              ($percentage >= 50 ? 'warning-attendance' : 'poor-attendance');
                        ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo htmlspecialchars($student['registration_no']); ?></td>
                                <td><?php echo htmlspecialchars($student['f_name'] . ' ' . $student['l_name']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($student['enrolled_at'])); ?></td>
                                <td>
                                    <div>
                                        <span class="<?php echo $attendance_class; ?>">
                                            <?php echo $attendance_count; ?>/<?php echo $total_sessions; ?> 
                                            (<?php echo $percentage; ?>%)
                                        </span>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo min($percentage, 100); ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="?course_id=<?php echo $course_id; ?>&remove_student=<?php echo $student['id']; ?>" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('Are you sure you want to remove <?php echo htmlspecialchars($student['f_name'] . ' ' . $student['l_name']); ?> from this course? This will delete their attendance records for this course.')">
                                        🗑️ Remove
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <h4>📊 Summary</h4>
                    <p><strong>Total Students:</strong> <?php echo count($enrolled_students); ?></p>
                    <p><strong>Completed Sessions:</strong> <?php echo $enrolled_students[0]['total_sessions'] ?? 0; ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>