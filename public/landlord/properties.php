<?php
// public/landlord/properties.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'landlord') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$landlord_id = $_SESSION['user_id'];

// Handle form submissions
if ($_POST) {
    if (isset($_POST['create_property'])) {
        $name = $_POST['name'];
        $address = $_POST['address'];
        
        $query = "INSERT INTO properties (landlord_id, name, address) VALUES (?, ?, ?)";
        $stmt = $db->prepare($query);
        if ($stmt->execute([$landlord_id, $name, $address])) {
            $success = "Property created successfully!";
        } else {
            $error = "Failed to create property.";
        }
    }
}

// Get landlord's properties with stats
$query = "SELECT p.*, 
          COUNT(DISTINCT u.id) as total_units,
          COUNT(DISTINCT t.id) as occupied_units,
          COALESCE(SUM(CASE WHEN i.status = 'paid' THEN i.amount_due ELSE 0 END), 0) as total_revenue
          FROM properties p
          LEFT JOIN units u ON p.id = u.property_id
          LEFT JOIN tenants t ON u.id = t.unit_id
          LEFT JOIN invoices i ON t.id = i.tenant_id AND i.status = 'paid'
          WHERE p.landlord_id = ?
          GROUP BY p.id
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$landlord_id]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Properties - M~Keja</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>M~Keja</h2>
                <p>Landlord Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="properties.php" class="active">My Properties</a></li>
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
                <h1>My Properties</h1>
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
                    <div class="property-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $property['total_units']; ?></span>
                            <span class="stat-label">Total Units</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $property['occupied_units']; ?></span>
                            <span class="stat-label">Occupied</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number">Ksh <?php echo number_format($property['total_revenue'], 0); ?></span>
                            <span class="stat-label">Revenue</span>
                        </div>
                    </div>
                    <div class="property-actions">
                        <a href="units.php?property_id=<?php echo $property['id']; ?>" class="btn btn-primary btn-sm">Manage Units</a>
                        <a href="properties.php?action=edit&id=<?php echo $property['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($properties)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🏠</div>
                    <h3>No Properties Yet</h3>
                    <p>Get started by adding your first property to manage.</p>
                    <button class="btn btn-primary" onclick="toggleModal('createPropertyModal')">
                        Add Your First Property
                    </button>
                </div>
                <?php endif; ?>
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
                        <input type="text" id="name" name="name" placeholder="e.g., Sunshine Apartments" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Full Address</label>
                        <textarea id="address" name="address" rows="3" placeholder="Enter complete property address" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('createPropertyModal')">Cancel</button>
                    <button type="submit" name="create_property" class="btn btn-primary">Create Property</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/landlord.js"></script>
</body>
</html>