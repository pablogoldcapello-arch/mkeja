<?php
// public/manager/units.php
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
    if (isset($_POST['create_unit'])) {
        $property_id = $_POST['property_id'];
        $unit_number = $_POST['unit_number'];
        $rent_amount = $_POST['rent_amount'];
        
        $query = "INSERT INTO units (property_id, unit_number, rent_amount) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$property_id, $unit_number, $rent_amount])) {
            $success = "Unit created successfully!";
        } else {
            $error = "Failed to create unit.";
        }
    }
}

// Get all units with property info
$query = "SELECT u.*, p.name as property_name, p.address,
          (SELECT COUNT(*) FROM tenants t WHERE t.unit_id = u.id) as tenant_count
          FROM units u 
          JOIN properties p ON u.property_id = p.id 
          ORDER BY u.created_at DESC";
$units = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get properties for dropdown
$properties = $db->query("SELECT id, name FROM properties ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Units - M~Keja</title>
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
                    <li><a href="units.php" class="active">Units</a></li>
                    <li><a href="tenants.php">Tenants</a></li>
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
                <h1>Units Management</h1>
                <div class="user-menu">
                    <button class="btn btn-primary" onclick="toggleModal('createUnitModal')">
                        Add Unit
                    </button>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Units Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Units</h3>
                </div>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Unit Number</th>
                            <th>Property</th>
                            <th>Rent Amount</th>
                            <th>Status</th>
                            <th>Tenant</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($units as $unit): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($unit['unit_number']); ?></td>
                            <td><?php echo htmlspecialchars($unit['property_name']); ?></td>
                            <td>Ksh <?php echo number_format($unit['rent_amount'], 2); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $unit['status'] == 'occupied' ? 'paid' : 'pending'; ?>">
                                    <?php echo ucfirst($unit['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $unit['tenant_count'] > 0 ? 'Occupied' : 'Vacant'; ?>
                            </td>
                            <td>
                                <a href="tenants.php?unit_id=<?php echo $unit['id']; ?>" class="btn btn-primary btn-sm">Assign Tenant</a>
                                <a href="units.php?action=edit&id=<?php echo $unit['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Create Unit Modal -->
    <div id="createUnitModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Unit</h3>
                <button class="modal-close" onclick="toggleModal('createUnitModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="property_id">Property</label>
                        <select id="property_id" name="property_id" required>
                            <option value="">Select Property</option>
                            <?php foreach ($properties as $property): ?>
                            <option value="<?php echo $property['id']; ?>"><?php echo htmlspecialchars($property['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="unit_number">Unit Number</label>
                        <input type="text" id="unit_number" name="unit_number" required>
                    </div>
                    <div class="form-group">
                        <label for="rent_amount">Monthly Rent (Ksh)</label>
                        <input type="number" id="rent_amount" name="rent_amount" step="0.01" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('createUnitModal')">Cancel</button>
                    <button type="submit" name="create_unit" class="btn btn-primary">Create Unit</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/manager.js"></script>
</body>
</html>