<?php
// php/courses/upload_csv.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || !isLecturer()) {
    redirect('../../login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'] ?? '';

    if (empty($course_id)) {
        $_SESSION['message'] = "Please select a course!";
        redirect('../../dashboard/lecturer/enroll_students.php');
    }

    // Verify the course belongs to the logged-in lecturer
    try {
        $stmt = $pdo->prepare("SELECT id, course_code FROM courses WHERE id = ? AND lecturer_id = ?");
        $stmt->execute([$course_id, $_SESSION['user_id']]);
        $course = $stmt->fetch();
        
        if (!$course) {
            $_SESSION['message'] = "Invalid course selection!";
            redirect('../../dashboard/lecturer/enroll_students.php');
        }
    } catch(PDOException $e) {
        $_SESSION['message'] = "Database error: " . $e->getMessage();
        redirect('../../dashboard/lecturer/enroll_students.php');
    }

    // Process CSV file
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
        $csv_file = $_FILES['csv_file']['tmp_name'];
        $enrolled_count = 0;
        $errors = [];

        if (($handle = fopen($csv_file, "r")) !== FALSE) {
            $line_number = 0;
            
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                $line_number++;
                
                // Skip empty lines
                if (count($data) < 4 || empty(trim($data[0]))) {
                    continue;
                }

                $registration_no = trim($data[0]);
                $f_name = trim($data[1]);
                $l_name = trim($data[2]);
                $password = trim($data[3]);

                // Validate data
                if (empty($registration_no) || empty($f_name) || empty($l_name) || empty($password)) {
                    $errors[] = "Line $line_number: Missing required fields";
                    continue;
                }

                try {
                    // Check if student exists
                    $stmt = $pdo->prepare("SELECT id FROM students WHERE registration_no = ?");
                    $stmt->execute([$registration_no]);
                    $existing_student = $stmt->fetch();

                    if ($existing_student) {
                        $student_id = $existing_student['id'];
                    } else {
                        // Create new student
                        $hashed_password = hashPassword($password);
                        $stmt = $pdo->prepare("INSERT INTO students (registration_no, f_name, l_name, password) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$registration_no, $f_name, $l_name, $hashed_password]);
                        $student_id = $pdo->lastInsertId();
                    }

                    // Check if already enrolled
                    $stmt = $pdo->prepare("SELECT id FROM course_students WHERE course_id = ? AND student_id = ?");
                    $stmt->execute([$course_id, $student_id]);
                    
                    if (!$stmt->fetch()) {
                        // Enroll student
                        $stmt = $pdo->prepare("INSERT INTO course_students (course_id, student_id) VALUES (?, ?)");
                        $stmt->execute([$course_id, $student_id]);
                        $enrolled_count++;
                    }

                } catch(PDOException $e) {
                    $errors[] = "Line $line_number: " . $e->getMessage();
                }
            }
            fclose($handle);

            // Prepare result message
            $message = "CSV processing complete. Successfully enrolled $enrolled_count students.";
            if (!empty($errors)) {
                $message .= " Errors: " . implode("; ", array_slice($errors, 0, 5)); // Show first 5 errors
                if (count($errors) > 5) {
                    $message .= " ... and " . (count($errors) - 5) . " more errors";
                }
            }
            
            $_SESSION['message'] = $message;
            redirect('../../dashboard/lecturer/enroll_students.php?course_id=' . $course_id);

        } else {
            $_SESSION['message'] = "Error reading CSV file!";
            redirect('../../dashboard/lecturer/enroll_students.php');
        }
    } else {
        $_SESSION['message'] = "Please upload a valid CSV file!";
        redirect('../../dashboard/lecturer/enroll_students.php');
    }
} else {
    redirect('../../dashboard/lecturer/enroll_students.php');
}
?>