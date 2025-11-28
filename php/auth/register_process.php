<?php
// php/auth/register_process.php

require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = $_POST['user_type'];
    $f_name = trim($_POST['f_name']);
    $l_name = trim($_POST['l_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($f_name) || empty($l_name) || empty($password)) {
        $_SESSION['error'] = "All fields are required!";
        redirect('../../register.php');
    }

    if ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match!";
        redirect('../../register.php');
    }

    if (strlen($password) < 6) {
        $_SESSION['error'] = "Password must be at least 6 characters long!";
        redirect('../../register.php');
    }

    try {
        // Check for duplicate users
        if ($user_type === 'lecturer') {
            $email = trim($_POST['email']);
            
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = "Valid email is required for lecturers!";
                redirect('../../register.php');
            }

            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM lecturers WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $_SESSION['error'] = "Email already registered!";
                redirect('../../register.php');
            }

            // Insert lecturer
            $hashed_password = hashPassword($password);
            $stmt = $pdo->prepare("INSERT INTO lecturers (f_name, l_name, email, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$f_name, $l_name, $email, $hashed_password]);

        } else { // Student registration
            $registration_no = trim($_POST['registration_no']);
            
            if (empty($registration_no)) {
                $_SESSION['error'] = "Registration number is required for students!";
                redirect('../../register.php');
            }

            // Check if registration number already exists
            $stmt = $pdo->prepare("SELECT id FROM students WHERE registration_no = ?");
            $stmt->execute([$registration_no]);
            if ($stmt->fetch()) {
                $_SESSION['error'] = "Registration number already exists!";
                redirect('../../register.php');
            }

            // Insert student
            $hashed_password = hashPassword($password);
            $stmt = $pdo->prepare("INSERT INTO students (registration_no, f_name, l_name, password) VALUES (?, ?, ?, ?)");
            $stmt->execute([$registration_no, $f_name, $l_name, $hashed_password]);
        }

        $_SESSION['success'] = "Registration successful! You can now login.";
        redirect('../../login.php');

    } catch(PDOException $e) {
        $_SESSION['error'] = "Registration failed: " . $e->getMessage();
        redirect('../../register.php');
    }
} else {
    redirect('../../register.php');
}
?>