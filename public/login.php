<?php
// public/login.php
require_once '../src/config/config.php';
require_once '../src/config/database.php';
require_once '../src/models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$login_error = '';

if ($_POST) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if ($user->login($email, $password)) {
        $_SESSION['user_id'] = $user->id;
        $_SESSION['user_name'] = $user->name;
        $_SESSION['user_email'] = $user->email;
        $_SESSION['user_role'] = $user->role;
        $_SESSION['user_phone'] = $user->phone;
        
        header("Location: index.php");
        exit;
    } else {
        $login_error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - M~Keja</title>
    <link rel="stylesheet" href="css/styles.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>M~Keja</h1>
                <p>Rental Management System</p>
            </div>
            
            <?php if ($login_error): ?>
                <div class="alert alert-error"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">Login</button>
            </form>
            <div>
                <p>Don't have an account  create an account <strong><a href="create_account.php">Create Account</a></strong> </p>
            </div>
            
            <div class="demo-accounts">
                <h3>Demo Accounts:</h3>
                <p><strong>Landlord:</strong> landlord@mkeja.com / password</p>
                <p><strong>Manager:</strong> manager@mkeja.com / password</p>
                <p><strong>Tenant:</strong> tenant@mkeja.com / password</p>
            </div>
        </div>
    </div>
</body>
</html>