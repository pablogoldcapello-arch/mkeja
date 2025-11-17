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
$success = '';
$error = '';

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
    
    if (isset($_POST['update_property'])) {
        $property_id = $_POST['property_id'];
        $name = $_POST['name'];
        $address = $_POST['address'];
        
        // Verify that the property belongs to the landlord
        $verify_query = "SELECT id FROM properties WHERE id = ? AND landlord_id = ?";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->execute([$property_id, $landlord_id]);
        
        if ($verify_stmt->rowCount() > 0) {
            $query = "UPDATE properties SET name = ?, address = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$name, $address, $property_id])) {
                $success = "Property updated successfully!";
            } else {
                $error = "Failed to update property.";
            }
        } else {
            $error = "Property not found or access denied.";
        }
    }
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $property_id = $_GET['id'];
    
    // Verify that the property belongs to the landlord and has no units
    $verify_query = "SELECT p.id, COUNT(u.id) as unit_count 
                    FROM properties p 
                    LEFT JOIN units u ON p.id = u.property_id 
                    WHERE p.id = ? AND p.landlord_id = ? 
                    GROUP BY p.id";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->execute([$property_id, $landlord_id]);
    $property = $verify_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($property) {
        if ($property['unit_count'] == 0) {
            $delete_query = "DELETE FROM properties WHERE id = ?";
            $delete_stmt = $db->prepare($delete_query);
            if ($delete_stmt->execute([$property_id])) {
                $success = "Property deleted successfully!";
            } else {
                $error = "Failed to delete property.";
            }
        } else {
            $error = "Cannot delete property with existing units. Please remove all units first.";
        }
    } else {
        $error = "Property not found or access denied.";
    }
}

// Get property for editing
$edit_property = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $property_id = $_GET['id'];
    $query = "SELECT * FROM properties WHERE id = ? AND landlord_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$property_id, $landlord_id]);
    $edit_property = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get landlord's properties with stats
$query = "SELECT p.*, 
          COUNT(DISTINCT u.id) as total_units,
          COUNT(DISTINCT t.id) as occupied_units,
          COUNT(DISTINCT CASE WHEN u.status = 'vacant' THEN u.id END) as vacant_units,
          COALESCE(SUM(CASE WHEN i.status = 'paid' THEN i.amount_due ELSE 0 END), 0) as total_revenue,
          COALESCE(SUM(CASE WHEN i.status = 'overdue' THEN i.amount_due ELSE 0 END), 0) as overdue_amount
          FROM properties p
          LEFT JOIN units u ON p.id = u.property_id
          LEFT JOIN tenants t ON u.id = t.unit_id
          LEFT JOIN invoices i ON t.id = i.tenant_id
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
                <h1>My Properties</h1>
                <div class="user-menu">
                    <span>Total: <?php echo count($properties); ?> Properties</span>
                    <button class="btn btn-primary" onclick="toggleModal('createPropertyModal')">
                        <span class="btn-icon">+</span> Add Property
                    </button>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Properties Summary -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($properties); ?></div>
                    <div class="stat-label">Total Properties</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo array_sum(array_column($properties, 'total_units')); ?>
                    </div>
                    <div class="stat-label">Total Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo array_sum(array_column($properties, 'occupied_units')); ?>
                    </div>
                    <div class="stat-label">Occupied Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        Ksh <?php echo number_format(array_sum(array_column($properties, 'total_revenue')), 0); ?>
                    </div>
                    <div class="stat-label">Total Revenue</div>
                </div>
            </div>

            <!-- Properties Grid -->
            <div class="properties-grid">
                <?php foreach ($properties as $property): 
                    $occupancy_rate = $property['total_units'] > 0 ? ($property['occupied_units'] / $property['total_units']) * 100 : 0;
                ?>
                <div class="property-card">
                    <div class="property-header">
                        <h3><?php echo htmlspecialchars($property['name']); ?></h3>
                        <div class="property-status">
                            <span class="status-badge status-<?php echo $property['total_units'] > 0 ? 'active' : 'inactive'; ?>">
                                <?php echo $property['total_units'] > 0 ? 'Active' : 'No Units'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="property-address">
                        <div class="address-icon">📍</div>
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
                            <span class="stat-number"><?php echo $property['vacant_units']; ?></span>
                            <span class="stat-label">Vacant</span>
                        </div>
                    </div>
                    
                    <div class="property-metrics">
                        <div class="metric">
                            <span class="metric-label">Occupancy Rate</span>
                            <div class="metric-bar">
                                <div class="metric-fill" style="width: <?php echo $occupancy_rate; ?>%"></div>
                            </div>
                            <span class="metric-value"><?php echo number_format($occupancy_rate, 1); ?>%</span>
                        </div>
                    </div>
                    
                    <div class="property-financials">
                        <div class="financial-item">
                            <span class="financial-label">Total Revenue</span>
                            <span class="financial-value">Ksh <?php echo number_format($property['total_revenue'], 0); ?></span>
                        </div>
                        <?php if ($property['overdue_amount'] > 0): ?>
                        <div class="financial-item overdue">
                            <span class="financial-label">Overdue</span>
                            <span class="financial-value">Ksh <?php echo number_format($property['overdue_amount'], 0); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="property-actions">
                        <a href="units.php?property_id=<?php echo $property['id']; ?>" class="btn btn-primary btn-sm">
                            <span class="btn-icon">🏠</span> Units
                        </a>
                        <button class="btn btn-secondary btn-sm" onclick="editProperty(<?php echo $property['id']; ?>)">
                            <span class="btn-icon">✏️</span> Edit
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?php echo $property['id']; ?>, '<?php echo htmlspecialchars($property['name']); ?>')">
                            <span class="btn-icon">🗑️</span> Delete
                        </button>
                    </div>
                    
                    <div class="property-footer">
                        <small class="text-muted">
                            Created: <?php echo date('M j, Y', strtotime($property['created_at'])); ?>
                            <?php if ($property['updated_at'] != $property['created_at']): ?>
                            • Updated: <?php echo date('M j, Y', strtotime($property['updated_at'])); ?>
                            <?php endif; ?>
                        </small>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($properties)): ?>
                <div class="empty-state">
                    <div class="empty-icon">🏠</div>
                    <h3>No Properties Yet</h3>
                    <p>Get started by adding your first property to manage.</p>
                    <button class="btn btn-primary" onclick="toggleModal('createPropertyModal')">
                        <span class="btn-icon">+</span> Add Your First Property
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
                        <label for="name">Property Name *</label>
                        <input type="text" id="name" name="name" placeholder="e.g., Sunshine Apartments" required>
                        <small class="form-help">Give your property a recognizable name</small>
                    </div>
                    <div class="form-group">
                        <label for="address">Full Address *</label>
                        <textarea id="address" name="address" rows="3" placeholder="Enter complete property address including street, city, and postal code" required></textarea>
                        <small class="form-help">Include full address for identification</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('createPropertyModal')">Cancel</button>
                    <button type="submit" name="create_property" class="btn btn-primary">
                        <span class="btn-icon">+</span> Create Property
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Property Modal -->
    <div id="editPropertyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Property</h3>
                <button class="modal-close" onclick="toggleModal('editPropertyModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_property_id" name="property_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_name">Property Name *</label>
                        <input type="text" id="edit_name" name="name" placeholder="e.g., Sunshine Apartments" required>
                        <small class="form-help">Give your property a recognizable name</small>
                    </div>
                    <div class="form-group">
                        <label for="edit_address">Full Address *</label>
                        <textarea id="edit_address" name="address" rows="3" placeholder="Enter complete property address including street, city, and postal code" required></textarea>
                        <small class="form-help">Include full address for identification</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('editPropertyModal')">Cancel</button>
                    <button type="submit" name="update_property" class="btn btn-primary">
                        <span class="btn-icon">💾</span> Update Property
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deletePropertyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close" onclick="toggleModal('deletePropertyModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="delete-warning">
                    <div class="warning-icon">⚠️</div>
                    <h4>Are you sure you want to delete this property?</h4>
                    <p>You are about to delete: <strong id="deletePropertyName"></strong></p>
                    <div class="warning-notes">
                        <p><strong>Note:</strong> This action cannot be undone. The property will be permanently removed from the system.</p>
                        <p><strong>Requirements:</strong> Property must have no units to be deleted.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="toggleModal('deletePropertyModal')">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                    <span class="btn-icon">🗑️</span> Delete Property
                </a>
            </div>
        </div>
    </div>

    <script src="../js/landlord.js"></script>
    <script>
    // Modal functionality
    function toggleModal(modalId) {
        const modal = document.getElementById(modalId);
        modal.classList.toggle('show');
    }

    // Close modal when clicking outside
    document.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('show');
        }
    });

    // Edit property function
    function editProperty(propertyId) {
        // In a real application, you would fetch the property data via AJAX
        // For now, we'll redirect to the edit page with the property ID
        window.location.href = `properties.php?action=edit&id=${propertyId}`;
    }

    // Delete confirmation function
    function confirmDelete(propertyId, propertyName) {
        document.getElementById('deletePropertyName').textContent = propertyName;
        document.getElementById('confirmDeleteBtn').href = `properties.php?action=delete&id=${propertyId}`;
        toggleModal('deletePropertyModal');
    }

    // Initialize edit modal if we're in edit mode
    <?php if ($edit_property): ?>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('edit_name').value = '<?php echo addslashes($edit_property['name']); ?>';
        document.getElementById('edit_address').value = '<?php echo addslashes($edit_property['address']); ?>';
        document.getElementById('edit_property_id').value = '<?php echo $edit_property['id']; ?>';
        toggleModal('editPropertyModal');
    });
    <?php endif; ?>

    // Auto-close alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    });

    // Form validation
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const inputs = form.querySelectorAll('input[required], textarea[required]');
                let valid = true;
                
                inputs.forEach(input => {
                    if (!input.value.trim()) {
                        valid = false;
                        input.style.borderColor = '#ef4444';
                    } else {
                        input.style.borderColor = '';
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                }
            });
        });
    });
    </script>
</body>
</html>