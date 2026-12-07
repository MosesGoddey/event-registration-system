<?php
require_once 'config.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstName = sanitizeInput($_POST['first_name']);
    $lastName = sanitizeInput($_POST['last_name']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } else {
        $conn = getDBConnection();
        
        // Check if email already exists
        $checkStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Email already registered!";
        } else {
            // Create admin user with REAL password hash
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $userRole = 'admin';
            
            $insertStmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password_hash, user_role) VALUES (?, ?, ?, ?, ?)");
            $insertStmt->bind_param("sssss", $firstName, $lastName, $email, $passwordHash, $userRole);
            
            if ($insertStmt->execute()) {
                $message = "Admin account created successfully! Email: $email | Password: $password";
            } else {
                $error = "Failed to create admin: " . $conn->error;
            }
            $insertStmt->close();
        }
        
        $checkStmt->close();
        closeDBConnection($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Admin Account</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; }
        .container { max-width: 500px; margin: 50px auto; background: white; padding: 30px; border-radius: 8px; }
        .warning { background: #fff3cd; padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #856404; }
        h2 { margin-bottom: 20px; text-align: center; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { width: 100%; padding: 12px; background: #dc3545; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; margin-top: 10px; }
        .btn:hover { background: #c82333; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 4px; margin-bottom: 15px; }
        .link { text-align: center; margin-top: 15px; }
        .link a { color: #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <div class="warning">
            <strong>⚠️ Security Note:</strong> Delete this file after creating your admin account!
        </div>
        
        <h2>Create Admin Account</h2>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="success">
                <strong>✅ Success!</strong><br>
                <?php echo $message; ?><br><br>
                <strong>SAVE THESE CREDENTIALS NOW!</strong>
            </div>
            <div class="link">
                <a href="login.php">Go to Login Page</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>First Name:</label>
                    <input type="text" name="first_name" value="Admin" required>
                </div>
                
                <div class="form-group">
                    <label>Last Name:</label>
                    <input type="text" name="last_name" value="User" required>
                </div>
                
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" value="admin@event.com" required>
                </div>
                
                <div class="form-group">
                    <label>Password:</label>
                    <input type="text" name="password" value="admin123" required>
                    <small style="color: #666;">Choose a strong password!</small>
                </div>
                
                <button type="submit" class="btn">Create Admin Account</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>