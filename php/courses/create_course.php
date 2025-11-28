<?php
// php/courses/create_course.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

echo "<pre>DEBUG: Script started\n";
echo "SESSION: "; print_r($_SESSION); echo "\n";
echo "POST: "; print_r($_POST); echo "\n";

if (!isLoggedIn() || !isLecturer()) {
    echo "DEBUG: Not logged in or not lecturer\n";
    redirect('../../login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "DEBUG: POST request detected\n";
    
    $course_code = trim($_POST['course_code'] ?? '');
    $course_name = trim($_POST['course_name'] ?? '');
    $lecturer_id = $_SESSION['user_id'];
    
    echo "DEBUG: Course Code: '$course_code'\n";
    echo "DEBUG: Course Name: '$course_name'\n";
    echo "DEBUG: Lecturer ID: '$lecturer_id'\n";

    // Validation
    if (empty($course_code) || empty($course_name)) {
        echo "DEBUG: Validation failed - empty fields\n";
        $_SESSION['message'] = "Course code and name are required!";
        redirect('../../dashboard/lecturer/courses.php');
    }

    try {
        echo "DEBUG: Starting database operations\n";
        
        // Check if course code already exists for this lecturer
        $stmt = $pdo->prepare("SELECT id FROM courses WHERE lecturer_id = ? AND course_code = ?");
        $stmt->execute([$lecturer_id, $course_code]);
        
        if ($stmt->fetch()) {
            echo "DEBUG: Course code already exists\n";
            $_SESSION['message'] = "A course with this code already exists!";
            redirect('../../dashboard/lecturer/courses.php');
        }

        echo "DEBUG: Inserting new course\n";
        // Insert new course
        $stmt = $pdo->prepare("INSERT INTO courses (lecturer_id, course_code, course_name) VALUES (?, ?, ?)");
        $result = $stmt->execute([$lecturer_id, $course_code, $course_name]);
        
        echo "DEBUG: Insert result: " . ($result ? "SUCCESS" : "FAILED") . "\n";
        echo "DEBUG: Last insert ID: " . $pdo->lastInsertId() . "\n";

        $_SESSION['message'] = "Course created successfully!";
        echo "DEBUG: Redirecting to courses page\n";
        redirect('../../dashboard/lecturer/courses.php');

    } catch(PDOException $e) {
        echo "DEBUG: Database error: " . $e->getMessage() . "\n";
        $_SESSION['message'] = "Error creating course: " . $e->getMessage();
        redirect('../../dashboard/lecturer/courses.php');
    }
} else {
    echo "DEBUG: Not a POST request\n";
    redirect('../../dashboard/lecturer/courses.php');
}

echo "DEBUG: Script ended\n";
?>