<?php
// create a user 
require_once('../src/config/config.php');
require_once('../src/config/database.php');
require_once('../src/models/User.php');

$database = new Database();
$db = $database->getConnection();
$new_user = new User($db);

$cannot_create_user = '';
if($_POST){
    $new_user->name = $_POST['name'];
    $new_user->email = $_POST['email'];
    $new_user->password_hash = $_POST['password'];
    $new_user->role = $_POST['role'];
    $new_user->phone = $_POST['phone'];
    if ($new_user->create()){
        header(header:"Location:index.php");
        exit;
    }else{
        $cannot_create_user = 'Failed to create an account';

    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - M~Keja</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>M~Keja</h1>
                <p>Rental Management System</p>
                <p>Create account</p>
            </div>
            
            <?php if ($cannot_create_user): ?>
                <div class="alert alert-error"><?php echo $cannot_create_user; ?></div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="name" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="phone" id="phone" name="phone" required>
                </div>
                <div class="form-group">
                    <!-- FIX ME: this is to be  drop down of roles -->
                    <label for="role">Role</label>
                    <input type="role" id="role" name="role" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="password">Terms of use and Service</label>
                    
                    <p></p><input type="checkbox" id="checkbox" name="terms of service" required> By Create an account with use you accept the terms of use and service </p>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">Create Account</button>
            </form>
            
            
        </div>
    </div>
</body>
</html>