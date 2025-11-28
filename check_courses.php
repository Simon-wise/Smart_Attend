<?php
// check_courses.php
require_once 'includes/config.php';

try {
    $stmt = $pdo->query("SELECT * FROM courses");
    $courses = $stmt->fetchAll();
    
    echo "<h2>Courses in Database:</h2>";
    if (empty($courses)) {
        echo "No courses found!<br>";
    } else {
        foreach ($courses as $course) {
            echo "ID: " . $course['id'] . " | ";
            echo "Code: " . $course['course_code'] . " | ";
            echo "Name: " . $course['course_name'] . " | ";
            echo "Lecturer ID: " . $course['lecturer_id'] . "<br>";
        }
    }
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>