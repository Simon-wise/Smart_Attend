<?php
// php/auth/login_process.php

require_once '../../includes/config.php';
require_once '../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = $_POST['user_type'];
    $password = $_POST['password'];
    
    try {
        if ($user_type === 'lecturer') {
            $email = $_POST['email'];
            $stmt = $pdo->prepare("SELECT * FROM lecturers WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
        } else {
            $registration_no = $_POST['registration_no'];
            $stmt = $pdo->prepare("SELECT * FROM students WHERE registration_no = ?");
            $stmt->execute([$registration_no]);
            $user = $stmt->fetch();
        }
        
        if ($user && verifyPassword($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = $user_type;
            $_SESSION['f_name'] = $user['f_name'];
            $_SESSION['l_name'] = $user['l_name'];
            
            if ($user_type === 'lecturer') {
                $_SESSION['email'] = $user['email'];
                redirect('../../dashboard/lecturer/');
            } else {
                $_SESSION['registration_no'] = $user['registration_no'];
                redirect('../../dashboard/student/');
            }
        } else {
            // Login failed
            $_SESSION['error'] = "Invalid credentials!";
            redirect('../../login.php');
        }
    } catch(PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
        redirect('../../login.php');
    }
} else {
    redirect('../../login.php');
}
?>