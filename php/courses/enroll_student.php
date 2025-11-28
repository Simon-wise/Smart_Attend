<?php
// php/courses/enroll_student.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isLecturer()) {
    redirect('../../login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'] ?? '';
    $registration_no = trim($_POST['registration_no'] ?? '');
    $f_name = trim($_POST['f_name'] ?? '');
    $l_name = trim($_POST['l_name'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($course_id) || empty($registration_no) || empty($f_name) || empty($l_name) || empty($password)) {
        $_SESSION['message'] = "All fields are required!";
        redirect('../../dashboard/lecturer/enroll_students.php');
    }

    try {
        // Verify the course belongs to the logged-in lecturer
        $stmt = $pdo->prepare("SELECT id FROM courses WHERE id = ? AND lecturer_id = ?");
        $stmt->execute([$course_id, $_SESSION['user_id']]);
        
        if (!$stmt->fetch()) {
            $_SESSION['message'] = "Invalid course selection!";
            redirect('../../dashboard/lecturer/enroll_students.php');
        }

        // Check if student already exists (by registration number)
        $stmt = $pdo->prepare("SELECT id FROM students WHERE registration_no = ?");
        $stmt->execute([$registration_no]);
        $existing_student = $stmt->fetch();

        if ($existing_student) {
            $student_id = $existing_student['id'];
        } else {
            // Create new student account
            $hashed_password = hashPassword($password);
            $stmt = $pdo->prepare("INSERT INTO students (registration_no, f_name, l_name, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$registration_no, $f_name, $l_name, $hashed_password]);
            $student_id = $pdo->lastInsertId();
        }

        // Check if student is already enrolled in this course
        $stmt = $pdo->prepare("SELECT id FROM course_students WHERE course_id = ? AND student_id = ?");
        $stmt->execute([$course_id, $student_id]);
        
        if ($stmt->fetch()) {
            $_SESSION['message'] = "Student is already enrolled in this course!";
            redirect('../../dashboard/lecturer/enroll_students.php?course_id=' . $course_id);
        }

        // Enroll student in course
        $stmt = $pdo->prepare("INSERT INTO course_students (course_id, student_id) VALUES (?, ?)");
        $stmt->execute([$course_id, $student_id]);

        $_SESSION['message'] = "Student enrolled successfully!";
        redirect('../../dashboard/lecturer/enroll_students.php?course_id=' . $course_id);

    } catch(PDOException $e) {
        $_SESSION['message'] = "Error enrolling student: " . $e->getMessage();
        redirect('../../dashboard/lecturer/enroll_students.php');
    }
} else {
    redirect('../../dashboard/lecturer/enroll_students.php');
}
?>