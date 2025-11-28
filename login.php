<!DOCTYPE html>
<!-- login.php -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - QR Attendance System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .login-container { max-width: 400px; margin: 100px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="password"], input[type="email"], select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .user-type { display: flex; gap: 20px; margin-bottom: 20px; }
        .user-type label { display: flex; align-items: center; gap: 5px; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login to QR Attendance System</h2>
        <form action="php/auth/login_process.php" method="POST">
            <div class="user-type">
                <label><input type="radio" name="user_type" value="lecturer" required> Lecturer</label>
                <label><input type="radio" name="user_type" value="student" required> Student</label>
            </div>
            
            <div class="form-group" id="email-field">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group" id="regno-field" style="display: none;">
                <label for="registration_no">Registration Number:</label>
                <input type="text" id="registration_no" name="registration_no">
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit">Login</button>
        </form>
        <p style="text-align: center; margin-top: 20px;">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
    </div>

    <script>
        document.querySelectorAll('input[name="user_type"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const isStudent = this.value === 'student';
                document.getElementById('email-field').style.display = isStudent ? 'none' : 'block';
                document.getElementById('regno-field').style.display = isStudent ? 'block' : 'none';
                
                // Update required attributes
                document.getElementById('email').required = !isStudent;
                document.getElementById('registration_no').required = isStudent;
            });
        });
    </script>
</body>
</html>