<?php
// dashboard/lecturer/enroll_students.php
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

// Fetch lecturer's courses for dropdown
try {
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE lecturer_id = ? ORDER BY course_code");
    $stmt->execute([$_SESSION['user_id']]);
    $courses = $stmt->fetchAll();
} catch(PDOException $e) {
    $message = "Error fetching courses: " . $e->getMessage();
    $courses = [];
}

// If course_id is provided in URL, use it as default
$selected_course_id = $_GET['course_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll Students - QR Attendance</title>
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
        input[type="text"], input[type="email"], select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #218838; }
        .btn-info { background: #17a2b8; }
        .btn-info:hover { background: #138496; }
        .tabs { display: flex; gap: 10px; margin-bottom: 20px; }
        .tab { padding: 10px 20px; background: #e9ecef; border: none; border-radius: 4px; cursor: pointer; }
        .tab.active { background: #007bff; color: white; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .student-list { margin-top: 20px; }
        .student-item { background: #f8f9fa; padding: 10px; margin: 5px 0; border-radius: 4px; border-left: 4px solid #28a745; }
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
            <h2>Enroll Students</h2>
            
            <?php if (empty($courses)): ?>
                <div class="message info">
                    You need to create a course first before enrolling students. 
                    <a href="courses.php">Create a Course</a>
                </div>
            <?php else: ?>
                <div class="tabs">
                    <button class="tab active" onclick="showTab('manual')">Manual Enrollment</button>
                    <button class="tab" onclick="showTab('csv')">CSV Bulk Upload</button>
                </div>

                <!-- Manual Enrollment Tab -->
                <div id="manual-tab" class="tab-content active">
                    <h3>Manual Student Enrollment</h3>
                    <form action="../../php/courses/enroll_student.php" method="POST">
                        <div class="form-group">
                            <label for="course_id">Select Course:</label>
                            <select id="course_id" name="course_id" required>
                                <option value="">-- Select Course --</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" 
                                        <?php echo $selected_course_id == $course['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="registration_no">Student Registration Number:</label>
                            <input type="text" id="registration_no" name="registration_no" required 
                                   placeholder="e.g., BU/ARUA/2021/001">
                        </div>
                        
                        <div class="form-group">
                            <label for="f_name">First Name:</label>
                            <input type="text" id="f_name" name="f_name" required placeholder="Student's first name">
                        </div>
                        
                        <div class="form-group">
                            <label for="l_name">Last Name:</label>
                            <input type="text" id="l_name" name="l_name" required placeholder="Student's last name">
                        </div>
                        
                        <div class="form-group">
                            <label for="password">Temporary Password:</label>
                            <input type="text" id="password" name="password" required value="123456" 
                                   placeholder="Student will change this later">
                        </div>
                        
                        <button type="submit">Enroll Student</button>
                    </form>
                </div>

                <!-- CSV Upload Tab -->
                <div id="csv-tab" class="tab-content">
                    <h3>Bulk Upload via CSV</h3>
                    <div class="message info">
                        <strong>CSV Format:</strong> registration_no, f_name, l_name, password<br>
                        <strong>Example:</strong> BU/ARUA/2021/001, John, Doe, 123456
                    </div>
                    
                    <form action="../../php/courses/upload_csv.php" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="csv_course_id">Select Course:</label>
                            <select id="csv_course_id" name="course_id" required>
                                <option value="">-- Select Course --</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>">
                                        <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="csv_file">Upload CSV File:</label>
                            <input type="file" id="csv_file" name="csv_file" accept=".csv" required>
                        </div>
                        
                        <button type="submit" class="btn-info">Upload and Enroll Students</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Display enrolled students for selected course -->
        <?php if ($selected_course_id): ?>
        <div class="card">
            <h3>Currently Enrolled Students</h3>
            <?php
            try {
                $stmt = $pdo->prepare("SELECT s.registration_no, s.f_name, s.l_name 
                                      FROM students s 
                                      JOIN course_students cs ON s.id = cs.student_id 
                                      WHERE cs.course_id = ? 
                                      ORDER BY s.registration_no");
                $stmt->execute([$selected_course_id]);
                $enrolled_students = $stmt->fetchAll();
                
                if (empty($enrolled_students)) {
                    echo "<p>No students enrolled in this course yet.</p>";
                } else {
                    echo '<div class="student-list">';
                    foreach ($enrolled_students as $student) {
                        echo '<div class="student-item">';
                        echo '<strong>' . htmlspecialchars($student['registration_no']) . '</strong> - ';
                        echo htmlspecialchars($student['f_name'] . ' ' . $student['l_name']);
                        echo '</div>';
                    }
                    echo '</div>';
                }
            } catch(PDOException $e) {
                echo "<p>Error loading enrolled students: " . $e->getMessage() . "</p>";
            }
            ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
        }
    </script>
</body>
</html>