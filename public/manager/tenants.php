<?php
// public/manager/tenants.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'manager') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle form submissions
if ($_POST) {
    if (isset($_POST['create_tenant'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $unit_id = $_POST['unit_id'];
        $move_in_date = $_POST['move_in_date'];
        $password = 'password'; // Default password
        
        try {
            $db->beginTransaction();
            
            // Create user account
            $user_query = "INSERT INTO users (name, email, password_hash, role, phone) 
                          VALUES (?, ?, ?, 'tenant', ?)";
            $user_stmt = $db->prepare($user_query);
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $user_stmt->execute([$name, $email, $password_hash, $phone]);
            $user_id = $db->lastInsertId();
            
            // Create tenant record
            $tenant_query = "INSERT INTO tenants (user_id, unit_id, move_in_date) VALUES (?, ?, ?)";
            $tenant_stmt = $db->prepare($tenant_query);
            $tenant_stmt->execute([$user_id, $unit_id, $move_in_date]);
            
            // Update unit status
            $unit_query = "UPDATE units SET status = 'occupied' WHERE id = ?";
            $unit_stmt = $db->prepare($unit_query);
            $unit_stmt->execute([$unit_id]);
            
            $db->commit();
            $success = "Tenant created successfully! Default password: 'password'";
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Failed to create tenant: " . $e->getMessage();
        }
    }
}

// Get all tenants with their details
$query = "SELECT t.*, u.name, u.email, u.phone, un.unit_number, un.rent_amount, 
          p.name as property_name, ar.score as arrears_score
          FROM tenants t
          JOIN users u ON t.user_id = u.id
          JOIN units un ON t.unit_id = un.id
          JOIN properties p ON un.property_id = p.id
          LEFT JOIN arrears_scores ar ON t.id = ar.tenant_id AND ar.month = YEAR(CURRENT_DATE())
          ORDER BY t.created_at DESC";
$tenants = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get vacant units for dropdown
$vacant_units = $db->query("SELECT u.id, u.unit_number, p.name as property_name 
                           FROM units u 
                           JOIN properties p ON u.property_id = p.id 
                           WHERE u.status = 'vacant'")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenants - M~Keja</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>M~Keja</h2>
                <p>Manager Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="properties.php">Properties</a></li>
                    <li><a href="units.php">Units</a></li>
                    <li><a href="tenants.php" class="active">Tenants</a></li>
                    <li><a href="invoices.php">Invoices</a></li>
                    <li><a href="payments.php">Payments</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Tenants Management</h1>
                <div class="user-menu">
                    <button class="btn btn-primary" onclick="toggleModal('createTenantModal')">
                        Add Tenant
                    </button>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Tenants Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Tenants</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tenant Name</th>
                            <th>Contact</th>
                            <th>Unit</th>
                            <th>Property</th>
                            <th>Rent Amount</th>
                            <th>Move-in Date</th>
                            <th>Arrears Score</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tenants as $tenant): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tenant['name']); ?></td>
                            <td>
                                <div><?php echo htmlspecialchars($tenant['email']); ?></div>
                                <div class="text-muted"><?php echo htmlspecialchars($tenant['phone']); ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($tenant['unit_number']); ?></td>
                            <td><?php echo htmlspecialchars($tenant['property_name']); ?></td>
                            <td>Ksh <?php echo number_format($tenant['rent_amount'], 2); ?></td>
                            <td><?php echo date('M j, Y', strtotime($tenant['move_in_date'])); ?></td>
                            <td>
                                <span class="arrears-score score-<?php echo getScoreClass($tenant['arrears_score']); ?>">
                                    <?php echo $tenant['arrears_score'] ?? 'N/A'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="invoices.php?tenant_id=<?php echo $tenant['id']; ?>" class="btn btn-primary btn-sm">View Invoices</a>
                                <a href="tenants.php?action=edit&id=<?php echo $tenant['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Create Tenant Modal -->
    <div id="createTenantModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Tenant</h3>
                <button class="modal-close" onclick="toggleModal('createTenantModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label for="unit_id">Assign to Unit</label>
                        <select id="unit_id" name="unit_id" required>
                            <option value="">Select Unit</option>
                            <?php foreach ($vacant_units as $unit): ?>
                            <option value="<?php echo $unit['id']; ?>">
                                <?php echo htmlspecialchars($unit['property_name'] . ' - ' . $unit['unit_number']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="move_in_date">Move-in Date</label>
                        <input type="date" id="move_in_date" name="move_in_date" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('createTenantModal')">Cancel</button>
                    <button type="submit" name="create_tenant" class="btn btn-primary">Create Tenant</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/manager.js"></script>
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