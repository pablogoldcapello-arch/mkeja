<?php
// public/manager/properties.php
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
    if (isset($_POST['create_property'])) {
        $name = $_POST['name'];
        $address = $_POST['address'];
        $landlord_id = $_POST['landlord_id'];
        
        $query = "INSERT INTO properties (landlord_id, name, address) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$landlord_id, $name, $address])) {
            $success = "Property created successfully!";
        } else {
            $error = "Failed to create property.";
        }
    }
}

// Get all properties with landlord info
$query = "SELECT p.*, u.name as landlord_name 
          FROM properties p 
          JOIN users u ON p.landlord_id = u.id 
          ORDER BY p.created_at DESC";
$properties = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get landlords for dropdown
$landlords = $db->query("SELECT id, name FROM users WHERE role = 'landlord'")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Properties - M~Keja</title>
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
                    <li><a href="properties.php" class="active">Properties</a></li>
                    <li><a href="units.php">Units</a></li>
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
                <h1>Properties Management</h1>
                <div class="user-menu">
                    <button class="btn btn-primary" onclick="toggleModal('createPropertyModal')">
                        Add Property
                    </button>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Properties Grid -->
            <div class="properties-grid">
                <?php foreach ($properties as $property): ?>
                <div class="property-card">
                    <div class="property-header">
                        <h3><?php echo htmlspecialchars($property['name']); ?></h3>
                        <span class="property-badge">Active</span>
                    </div>
                    <div class="property-address">
                        <p><?php echo htmlspecialchars($property['address']); ?></p>
                    </div>
                    <div class="property-meta">
                        <div class="meta-item">
                            <span class="meta-label">Landlord</span>
                            <span class="meta-value"><?php echo htmlspecialchars($property['landlord_name']); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Created</span>
                            <span class="meta-value"><?php echo date('M j, Y', strtotime($property['created_at'])); ?></span>
                        </div>
                    </div>
                    <div class="property-actions">
                        <a href="units.php?property_id=<?php echo $property['id']; ?>" class="btn btn-primary btn-sm">View Units</a>
                        <a href="properties.php?action=edit&id=<?php echo $property['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Create Property Modal -->
    <div id="createPropertyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Property</h3>
                <button class="modal-close" onclick="toggleModal('createPropertyModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="name">Property Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" rows="3" required></textarea>
                    </div>
                    <div class="form-group">
                        <label for="landlord_id">Landlord</label>
                        <select id="landlord_id" name="landlord_id" required>
                            <option value="">Select Landlord</option>
                            <?php foreach ($landlords as $landlord): ?>
                            <option value="<?php echo $landlord['id']; ?>"><?php echo htmlspecialchars($landlord['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('createPropertyModal')">Cancel</button>
                    <button type="submit" name="create_property" class="btn btn-primary">Create Property</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/manager.js"></script>
</body>
</html>