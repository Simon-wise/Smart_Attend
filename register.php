<!DOCTYPE html>
<!-- register.php -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - QR Attendance System</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f5f5f5; }
        .register-container { max-width: 500px; margin: 50px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="password"], input[type="email"], select { 
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; 
        }
        button { width: 100%; padding: 12px; background: #28a745; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #218838; }
        .user-type { display: flex; gap: 20px; margin-bottom: 20px; }
        .user-type label { display: flex; align-items: center; gap: 5px; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #d1edff; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .name-fields { display: flex; gap: 15px; }
        .name-fields .form-group { flex: 1; }
    </style>
</head>
<body>
    <div class="register-container">
        <h2>Register - QR Attendance System</h2>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <form action="php/auth/register_process.php" method="POST" id="registerForm">
            <div class="user-type">
                <label><input type="radio" name="user_type" value="lecturer" required onclick="toggleFields()"> Lecturer</label>
                <label><input type="radio" name="user_type" value="student" required onclick="toggleFields()"> Student</label>
            </div>
            
            <div class="name-fields">
                <div class="form-group">
                    <label for="f_name">First Name:</label>
                    <input type="text" id="f_name" name="f_name" required>
                </div>
                
                <div class="form-group">
                    <label for="l_name">Last Name:</label>
                    <input type="text" id="l_name" name="l_name" required>
                </div>
            </div>

            <div class="form-group" id="email-field">
                <label for="email">Email Address:</label>
                <input type="email" id="email" name="email">
            </div>
            
            <div class="form-group" id="regno-field" style="display: none;">
                <label for="registration_no">Registration Number:</label>
                <input type="text" id="registration_no" name="registration_no">
            </div>
            
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <button type="submit">Register</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            Already have an account? <a href="login.php">Login here</a>
        </p>
    </div>

    <script>
        function toggleFields() {
            const isStudent = document.querySelector('input[name="user_type"]:checked').value === 'student';
            
            document.getElementById('email-field').style.display = isStudent ? 'none' : 'block';
            document.getElementById('regno-field').style.display = isStudent ? 'block' : 'none';
            
            // Update required attributes
            document.getElementById('email').required = !isStudent;
            document.getElementById('registration_no').required = isStudent;
            
            // Clear fields when switching
            if (isStudent) {
                document.getElementById('email').value = '';
            } else {
                document.getElementById('registration_no').value = '';
            }
        }

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters long!');
                return false;
            }
        });

        // Initialize form on page load
        document.addEventListener('DOMContentLoaded', function() {
            toggleFields();
        });
    </script>
</body>
</html>