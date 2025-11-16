<?php
// public/tenant/profile.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'tenant') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Get tenant profile information
$query = "SELECT u.*, t.*, un.unit_number, un.rent_amount, 
          p.name as property_name, p.address as property_address,
          ar.score as arrears_score,
          (SELECT COUNT(*) FROM invoices i WHERE i.tenant_id = t.id AND i.status = 'paid') as paid_invoices,
          (SELECT COUNT(*) FROM invoices i WHERE i.tenant_id = t.id AND i.status = 'overdue') as overdue_invoices,
          (SELECT MIN(move_in_date) FROM tenants WHERE user_id = u.id) as first_move_in
          FROM users u
          JOIN tenants t ON u.id = t.user_id
          JOIN units un ON t.unit_id = un.id
          JOIN properties p ON un.property_id = p.id
          LEFT JOIN arrears_scores ar ON t.id = ar.tenant_id AND ar.month = YEAR(CURRENT_DATE())
          WHERE u.id = ?";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile updates
$update_success = '';
$update_error = '';

if ($_POST) {
    if (isset($_POST['update_profile'])) {
        $name = $_POST['name'];
        $phone = $_POST['phone'];
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        try {
            // Start transaction
            $db->beginTransaction();
            
            // Update basic info
            $update_query = "UPDATE users SET name = ?, phone = ? WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$name, $phone, $user_id]);
            
            // Update password if provided
            if (!empty($new_password)) {
                if (empty($current_password)) {
                    throw new Exception("Current password is required to set new password");
                }
                
                if ($new_password !== $confirm_password) {
                    throw new Exception("New passwords do not match");
                }
                
                // Verify current password
                $user_query = "SELECT password_hash FROM users WHERE id = ?";
                $user_stmt = $db->prepare($user_query);
                $user_stmt->execute([$user_id]);
                $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!password_verify($current_password, $user_data['password_hash'])) {
                    throw new Exception("Current password is incorrect");
                }
                
                // Update password
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $password_query = "UPDATE users SET password_hash = ? WHERE id = ?";
                $password_stmt = $db->prepare($password_query);
                $password_stmt->execute([$password_hash, $user_id]);
            }
            
            $db->commit();
            $update_success = "Profile updated successfully!";
            
            // Update session data
            $_SESSION['user_name'] = $name;
            $_SESSION['user_phone'] = $phone;
            
            // Refresh profile data
            $stmt->execute([$user_id]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            $db->rollBack();
            $update_error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - M~Keja</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>M~Keja</h2>
                <p>Tenant Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="invoices.php">My Invoices</a></li>
                    <li><a href="payments.php">Payment History</a></li>
                    <li><a href="receipts.php">Receipts</a></li>
                    <li><a href="profile.php" class="active">Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>My Profile</h1>
                <div class="user-menu">
                    <span>Welcome, <?php echo htmlspecialchars($profile['name']); ?></span>
                </div>
            </div>

            <?php if ($update_success): ?>
                <div class="alert alert-success"><?php echo $update_success; ?></div>
            <?php endif; ?>
            <?php if ($update_error): ?>
                <div class="alert alert-error"><?php echo $update_error; ?></div>
            <?php endif; ?>

            <div class="grid-2-col">
                <!-- Profile Information -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Personal Information</h3>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($profile['name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" value="<?php echo htmlspecialchars($profile['email']); ?>" disabled>
                            <small class="text-muted">Email cannot be changed</small>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($profile['phone']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="move_in_date">Move-in Date</label>
                            <input type="text" id="move_in_date" value="<?php echo date('F j, Y', strtotime($profile['move_in_date'])); ?>" disabled>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                    </form>
                </div>

                <!-- Account Security -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Change Password</h3>
                    </div>
                    <form method="POST">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password">
                        </div>
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">Change Password</button>
                    </form>
                </div>
            </div>

            <!-- Rental Information -->
            <div class="grid-2-col">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Rental Information</h3>
                    </div>
                    <div class="rental-info">
                        <div class="info-item">
                            <span class="info-label">Property</span>
                            <span class="info-value"><?php echo htmlspecialchars($profile['property_name']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Unit Number</span>
                            <span class="info-value"><?php echo htmlspecialchars($profile['unit_number']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Monthly Rent</span>
                            <span class="info-value">Ksh <?php echo number_format($profile['rent_amount'], 2); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Property Address</span>
                            <span class="info-value"><?php echo htmlspecialchars($profile['property_address']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tenant Since</span>
                            <span class="info-value"><?php echo date('F Y', strtotime($profile['first_move_in'])); ?></span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Payment History Summary</h3>
                    </div>
                    <div class="payment-summary">
                        <div class="summary-item">
                            <span class="summary-label">Arrears Score</span>
                            <span class="summary-value">
                                <span class="arrears-score score-<?php echo getScoreClass($profile['arrears_score']); ?>">
                                    <?php echo $profile['arrears_score'] ?? 'N/A'; ?>
                                </span>
                            </span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Paid Invoices</span>
                            <span class="summary-value text-success"><?php echo $profile['paid_invoices']; ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Overdue Invoices</span>
                            <span class="summary-value text-danger"><?php echo $profile['overdue_invoices']; ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Payment Rate</span>
                            <span class="summary-value">
                                <?php 
                                $total_invoices = $profile['paid_invoices'] + $profile['overdue_invoices'];
                                $payment_rate = $total_invoices > 0 ? ($profile['paid_invoices'] / $total_invoices) * 100 : 100;
                                echo number_format($payment_rate, 1); ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Emergency Contacts -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Emergency Contacts</h3>
                </div>
                <div class="emergency-contacts">
                    <div class="contact-item">
                        <div class="contact-icon">🏢</div>
                        <div class="contact-info">
                            <h4>Property Management</h4>
                            <p>Mike Manager</p>
                            <p>Phone: +254 700 000 002</p>
                            <p>Email: manager@mkeja.com</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">👤</div>
                        <div class="contact-info">
                            <h4>Landlord</h4>
                            <p>John Landlord</p>
                            <p>Phone: +254 700 000 001</p>
                            <p>Email: landlord@mkeja.com</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">🛠️</div>
                        <div class="contact-info">
                            <h4>Maintenance</h4>
                            <p>For urgent repairs and maintenance issues</p>
                            <p>Phone: +254 700 000 004</p>
                            <p>Available: 24/7 for emergencies</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Actions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Account Actions</h3>
                </div>
                <div class="account-actions">
                    <button class="btn btn-secondary" onclick="exportMyData()">
                        Export My Data
                    </button>
                    <button class="btn btn-danger" onclick="requestAccountDeletion()">
                        Request Account Deletion
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/tenant.js"></script>
    <script>
    function exportMyData() {
        if (confirm('This will export all your personal data and payment history. Continue?')) {
            alert('Your data export has been initiated. You will receive an email with the download link.');
        }
    }

    function requestAccountDeletion() {
        if (confirm('Are you sure you want to request account deletion? This action cannot be undone.')) {
            alert('Account deletion request has been submitted. Our team will contact you shortly.');
        }
    }

    // Password strength indicator
    document.getElementById('new_password').addEventListener('input', function(e) {
        const password = e.target.value;
        const strength = checkPasswordStrength(password);
        updatePasswordStrength(strength);
    });

    function checkPasswordStrength(password) {
        let strength = 0;
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/\d/)) strength++;
        if (password.match(/[^a-zA-Z\d]/)) strength++;
        return strength;
    }

    function updatePasswordStrength(strength) {
        const indicator = document.getElementById('passwordStrength') || createPasswordStrengthIndicator();
        const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
        const colors = ['#ef4444', '#f59e0b', '#eab308', '#84cc16', '#22c55e'];
        
        indicator.textContent = texts[strength];
        indicator.style.color = colors[strength];
    }

    function createPasswordStrengthIndicator() {
        const group = document.querySelector('#new_password').parentElement;
        const indicator = document.createElement('div');
        indicator.id = 'passwordStrength';
        indicator.className = 'password-strength';
        indicator.style.fontSize = '0.875rem';
        indicator.style.marginTop = '5px';
        group.appendChild(indicator);
        return indicator;
    }
    </script>
</body>
</html>

<?php
function getScoreClass($score) {
    if ($score === null) return 'na';
    if ($score >= 80) return 'excellent';
    if ($score >= 60) return 'good';
    if ($score >= 40) return 'fair';
    return 'poor';
}
?>