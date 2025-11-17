<?php
// public/landlord/units.php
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
    if (isset($_POST['create_unit'])) {
        $property_id = $_POST['property_id'];
        $unit_number = $_POST['unit_number'];
        $rent_amount = $_POST['rent_amount'];
        $description = $_POST['description'] ?? '';
        
        // Verify property belongs to landlord
        $verify_query = "SELECT id FROM properties WHERE id = ? AND landlord_id = ?";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->execute([$property_id, $landlord_id]);
        
        if ($verify_stmt->rowCount() > 0) {
            $query = "INSERT INTO units (property_id, unit_number, rent_amount, description) VALUES (?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$property_id, $unit_number, $rent_amount, $description])) {
                $success = "Unit created successfully!";
            } else {
                $error = "Failed to create unit. Unit number might already exist in this property.";
            }
        } else {
            $error = "Property not found or access denied.";
        }
    }
    
    if (isset($_POST['update_unit'])) {
        $unit_id = $_POST['unit_id'];
        $property_id = $_POST['property_id'];
        $unit_number = $_POST['unit_number'];
        $rent_amount = $_POST['rent_amount'];
        $description = $_POST['description'] ?? '';
        $status = $_POST['status'] ?? 'vacant';
        
        // Verify unit belongs to landlord's property
        $verify_query = "SELECT u.id FROM units u 
                        JOIN properties p ON u.property_id = p.id 
                        WHERE u.id = ? AND p.landlord_id = ?";
        $verify_stmt = $db->prepare($verify_query);
        $verify_stmt->execute([$unit_id, $landlord_id]);
        
        if ($verify_stmt->rowCount() > 0) {
            $query = "UPDATE units SET property_id = ?, unit_number = ?, rent_amount = ?, 
                     description = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $db->prepare($query);
            if ($stmt->execute([$property_id, $unit_number, $rent_amount, $description, $status, $unit_id])) {
                $success = "Unit updated successfully!";
            } else {
                $error = "Failed to update unit.";
            }
        } else {
            $error = "Unit not found or access denied.";
        }
    }
}

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $unit_id = $_GET['id'];
    
    // Verify unit belongs to landlord and has no tenants
    $verify_query = "SELECT u.id, COUNT(t.id) as tenant_count 
                    FROM units u 
                    JOIN properties p ON u.property_id = p.id 
                    LEFT JOIN tenants t ON u.id = t.unit_id 
                    WHERE u.id = ? AND p.landlord_id = ? 
                    GROUP BY u.id";
    $verify_stmt = $db->prepare($verify_query);
    $verify_stmt->execute([$unit_id, $landlord_id]);
    $unit = $verify_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($unit) {
        if ($unit['tenant_count'] == 0) {
            $delete_query = "DELETE FROM units WHERE id = ?";
            $delete_stmt = $db->prepare($delete_query);
            if ($delete_stmt->execute([$unit_id])) {
                $success = "Unit deleted successfully!";
            } else {
                $error = "Failed to delete unit.";
            }
        } else {
            $error = "Cannot delete unit with active tenant. Please remove the tenant first.";
        }
    } else {
        $error = "Unit not found or access denied.";
    }
}

// Get unit for editing
$edit_unit = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['id'])) {
    $unit_id = $_GET['id'];
    $query = "SELECT u.*, p.name as property_name 
              FROM units u 
              JOIN properties p ON u.property_id = p.id 
              WHERE u.id = ? AND p.landlord_id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$unit_id, $landlord_id]);
    $edit_unit = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Filter by property if specified
$property_filter = isset($_GET['property_id']) ? $_GET['property_id'] : '';
$where_condition = "p.landlord_id = ?";
$params = [$landlord_id];

if ($property_filter) {
    $where_condition .= " AND u.property_id = ?";
    $params[] = $property_filter;
}

// Get landlord's units with detailed information
$query = "SELECT u.*, p.name as property_name, p.address as property_address,
          t.id as tenant_id, us.name as tenant_name, us.email as tenant_email,
          COUNT(i.id) as total_invoices,
          COUNT(CASE WHEN i.status = 'paid' THEN 1 END) as paid_invoices,
          COUNT(CASE WHEN i.status = 'overdue' THEN 1 END) as overdue_invoices,
          COALESCE(SUM(CASE WHEN i.status = 'paid' THEN i.amount_due ELSE 0 END), 0) as total_revenue
          FROM units u
          JOIN properties p ON u.property_id = p.id
          LEFT JOIN tenants t ON u.id = t.unit_id
          LEFT JOIN users us ON t.user_id = us.id
          LEFT JOIN invoices i ON t.id = i.tenant_id
          WHERE $where_condition
          GROUP BY u.id
          ORDER BY p.name, u.unit_number";
$stmt = $db->prepare($query);
$stmt->execute($params);
$units = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get landlord's properties for dropdown
$properties = $db->query("SELECT id, name FROM properties WHERE landlord_id = $landlord_id ORDER BY name")
                 ->fetchAll(PDO::FETCH_ASSOC);

// Calculate unit statistics
$total_units = count($units);
$occupied_units = count(array_filter($units, function($unit) { return $unit['status'] == 'occupied'; }));
$vacant_units = count(array_filter($units, function($unit) { return $unit['status'] == 'vacant'; }));
$total_monthly_rent = array_sum(array_column($units, 'rent_amount'));
$estimated_monthly_revenue = array_sum(array_map(function($unit) { 
    return $unit['status'] == 'occupied' ? $unit['rent_amount'] : 0; 
}, $units));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Units - M~Keja</title>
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
                    <li><a href="properties.php">My Properties</a></li>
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
                <h1>Manage Units</h1>
                <div class="user-menu">
                    <span><?php echo $total_units; ?> Units</span>
                    <button class="btn btn-primary" onclick="toggleModal('createUnitModal')">
                        <span class="btn-icon">+</span> Add Unit
                    </button>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Units Summary -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_units; ?></div>
                    <div class="stat-label">Total Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $occupied_units; ?></div>
                    <div class="stat-label">Occupied</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $vacant_units; ?></div>
                    <div class="stat-label">Vacant</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">Ksh <?php echo number_format($estimated_monthly_revenue, 0); ?></div>
                    <div class="stat-label">Monthly Revenue</div>
                </div>
            </div>

            <!-- Filters and Actions -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Units</h3>
                    <div class="filter-actions">
                        <select id="propertyFilter" onchange="filterUnits()">
                            <option value="">All Properties</option>
                            <?php foreach ($properties as $property): ?>
                            <option value="<?php echo $property['id']; ?>" <?php echo $property_filter == $property['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($property['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <select id="statusFilter" onchange="filterUnits()">
                            <option value="">All Status</option>
                            <option value="occupied">Occupied</option>
                            <option value="vacant">Vacant</option>
                        </select>
                        <input type="text" id="searchInput" placeholder="Search units..." onkeyup="searchUnits()">
                    </div>
                </div>
            </div>

            <!-- Units Grid/Table -->
            <div class="units-container">
                <?php if (!empty($units)): ?>
                <div class="units-grid">
                    <?php foreach ($units as $unit): 
                        $occupancy_class = $unit['status'] == 'occupied' ? 'occupied' : 'vacant';
                        $has_tenant = !empty($unit['tenant_id']);
                    ?>
                    <div class="unit-card" data-property="<?php echo $unit['property_id']; ?>" data-status="<?php echo $unit['status']; ?>" data-unit="<?php echo strtolower($unit['unit_number']); ?>">
                        <div class="unit-header">
                            <div class="unit-info">
                                <h3><?php echo htmlspecialchars($unit['unit_number']); ?></h3>
                                <span class="unit-property"><?php echo htmlspecialchars($unit['property_name']); ?></span>
                            </div>
                            <div class="unit-status">
                                <span class="status-badge status-<?php echo $occupancy_class; ?>">
                                    <?php echo ucfirst($unit['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="unit-details">
                            <div class="detail-item">
                                <span class="detail-label">Monthly Rent</span>
                                <span class="detail-value">Ksh <?php echo number_format($unit['rent_amount'], 2); ?></span>
                            </div>
                            
                            <?php if ($has_tenant): ?>
                            <div class="detail-item">
                                <span class="detail-label">Current Tenant</span>
                                <span class="detail-value tenant-name"><?php echo htmlspecialchars($unit['tenant_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Tenant Email</span>
                                <span class="detail-value"><?php echo htmlspecialchars($unit['tenant_email']); ?></span>
                            </div>
                            <?php else: ?>
                            <div class="detail-item">
                                <span class="detail-label">Tenant</span>
                                <span class="detail-value text-muted">No tenant assigned</span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($unit['description']): ?>
                            <div class="detail-item full-width">
                                <span class="detail-label">Description</span>
                                <span class="detail-value"><?php echo htmlspecialchars($unit['description']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="unit-stats">
                            <div class="stat-mini">
                                <span class="stat-mini-number"><?php echo $unit['total_invoices']; ?></span>
                                <span class="stat-mini-label">Invoices</span>
                            </div>
                            <div class="stat-mini">
                                <span class="stat-mini-number"><?php echo $unit['paid_invoices']; ?></span>
                                <span class="stat-mini-label">Paid</span>
                            </div>
                            <div class="stat-mini">
                                <span class="stat-mini-number"><?php echo $unit['overdue_invoices']; ?></span>
                                <span class="stat-mini-label">Overdue</span>
                            </div>
                            <div class="stat-mini">
                                <span class="stat-mini-number">Ksh <?php echo number_format($unit['total_revenue'], 0); ?></span>
                                <span class="stat-mini-label">Revenue</span>
                            </div>
                        </div>
                        
                        <div class="unit-actions">
                            <?php if ($has_tenant): ?>
                            <a href="tenants.php?unit_id=<?php echo $unit['id']; ?>" class="btn btn-success btn-sm">
                                <span class="btn-icon">👤</span> View Tenant
                            </a>
                            <?php else: ?>
                            <a href="tenants.php?action=assign&unit_id=<?php echo $unit['id']; ?>" class="btn btn-primary btn-sm">
                                <span class="btn-icon">➕</span> Assign Tenant
                            </a>
                            <?php endif; ?>
                            
                            <button class="btn btn-secondary btn-sm" onclick="editUnit(<?php echo $unit['id']; ?>)">
                                <span class="btn-icon">✏️</span> Edit
                            </button>
                            
                            <?php if (!$has_tenant): ?>
                            <button class="btn btn-danger btn-sm" onclick="confirmDelete(<?php echo $unit['id']; ?>, '<?php echo htmlspecialchars($unit['property_name'] . ' - ' . $unit['unit_number']); ?>')">
                                <span class="btn-icon">🗑️</span> Delete
                            </button>
                            <?php else: ?>
                            <button class="btn btn-warning btn-sm" disabled title="Cannot delete occupied unit">
                                <span class="btn-icon">🚫</span> Delete
                            </button>
                            <?php endif; ?>
                        </div>
                        
                        <div class="unit-footer">
                            <small class="text-muted">
                                Created: <?php echo date('M j, Y', strtotime($unit['created_at'])); ?>
                                <?php if ($unit['updated_at'] != $unit['created_at']): ?>
                                • Updated: <?php echo date('M j, Y', strtotime($unit['updated_at'])); ?>
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">🏠</div>
                    <h3>No Units Found</h3>
                    <p><?php echo $property_filter ? 'No units found for the selected property.' : 'Get started by adding your first unit to a property.'; ?></p>
                    <?php if (!$property_filter): ?>
                    <button class="btn btn-primary" onclick="toggleModal('createUnitModal')">
                        <span class="btn-icon">+</span> Add Your First Unit
                    </button>
                    <?php else: ?>
                    <a href="units.php" class="btn btn-secondary">View All Units</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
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
            <form method="POST" id="createUnitForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="property_id">Property *</label>
                        <select id="property_id" name="property_id" required>
                            <option value="">Select Property</option>
                            <?php foreach ($properties as $property): ?>
                            <option value="<?php echo $property['id']; ?>"><?php echo htmlspecialchars($property['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-help">Select the property where this unit is located</small>
                    </div>
                    <div class="form-group">
                        <label for="unit_number">Unit Number *</label>
                        <input type="text" id="unit_number" name="unit_number" placeholder="e.g., A1, 101, Ground Floor" required>
                        <small class="form-help">Unique identifier for this unit within the property</small>
                    </div>
                    <div class="form-group">
                        <label for="rent_amount">Monthly Rent (Ksh) *</label>
                        <input type="number" id="rent_amount" name="rent_amount" min="0" step="0.01" placeholder="0.00" required>
                        <small class="form-help">Monthly rental amount in Kenyan Shillings</small>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" placeholder="Optional: Describe the unit features, size, amenities..."></textarea>
                        <small class="form-help">Additional information about the unit (optional)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('createUnitModal')">Cancel</button>
                    <button type="submit" name="create_unit" class="btn btn-primary">
                        <span class="btn-icon">+</span> Create Unit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Unit Modal -->
    <div id="editUnitModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Unit</h3>
                <button class="modal-close" onclick="toggleModal('editUnitModal')">&times;</button>
            </div>
            <form method="POST" id="editUnitForm">
                <input type="hidden" id="edit_unit_id" name="unit_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_property_id">Property *</label>
                        <select id="edit_property_id" name="property_id" required>
                            <option value="">Select Property</option>
                            <?php foreach ($properties as $property): ?>
                            <option value="<?php echo $property['id']; ?>"><?php echo htmlspecialchars($property['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_unit_number">Unit Number *</label>
                        <input type="text" id="edit_unit_number" name="unit_number" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_rent_amount">Monthly Rent (Ksh) *</label>
                        <input type="number" id="edit_rent_amount" name="rent_amount" min="0" step="0.01" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_description">Description</label>
                        <textarea id="edit_description" name="description" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit_status">Status</label>
                        <select id="edit_status" name="status">
                            <option value="vacant">Vacant</option>
                            <option value="occupied">Occupied</option>
                        </select>
                        <small class="form-help">Note: Status automatically changes when tenants are assigned/removed</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('editUnitModal')">Cancel</button>
                    <button type="submit" name="update_unit" class="btn btn-primary">
                        <span class="btn-icon">💾</span> Update Unit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteUnitModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="modal-close" onclick="toggleModal('deleteUnitModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="delete-warning">
                    <div class="warning-icon">⚠️</div>
                    <h4>Are you sure you want to delete this unit?</h4>
                    <p>You are about to delete: <strong id="deleteUnitName"></strong></p>
                    <div class="warning-notes">
                        <p><strong>Note:</strong> This action cannot be undone. The unit will be permanently removed from the system.</p>
                        <p><strong>Requirements:</strong> Unit must have no tenants to be deleted.</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="toggleModal('deleteUnitModal')">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">
                    <span class="btn-icon">🗑️</span> Delete Unit
                </a>
            </div>
        </div>
    </div>

    <script src="../js/landlord.js"></script>
    <script>
    // Modal functionality
    function toggleModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.toggle('show');
            document.body.style.overflow = modal.classList.contains('show') ? 'hidden' : '';
        }
    }

    // Close modal when clicking outside
    document.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            toggleModal(event.target.id);
        }
    });

    // Edit unit function
    function editUnit(unitId) {
        // In a real application, you would fetch the unit data via AJAX
        // For now, we'll redirect to the edit page with the unit ID
        window.location.href = `units.php?action=edit&id=${unitId}`;
    }

    // Delete confirmation function
    function confirmDelete(unitId, unitName) {
        document.getElementById('deleteUnitName').textContent = unitName;
        document.getElementById('confirmDeleteBtn').href = `units.php?action=delete&id=${unitId}`;
        toggleModal('deleteUnitModal');
    }

    // Filter units by property and status
    function filterUnits() {
        const propertyFilter = document.getElementById('propertyFilter').value;
        const statusFilter = document.getElementById('statusFilter').value;
        const unitCards = document.querySelectorAll('.unit-card');
        
        unitCards.forEach(card => {
            const propertyId = card.getAttribute('data-property');
            const status = card.getAttribute('data-status');
            
            const propertyMatch = !propertyFilter || propertyId === propertyFilter;
            const statusMatch = !statusFilter || status === statusFilter;
            
            if (propertyMatch && statusMatch) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Search units
    function searchUnits() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const unitCards = document.querySelectorAll('.unit-card');
        
        unitCards.forEach(card => {
            const unitNumber = card.getAttribute('data-unit');
            const propertyName = card.querySelector('.unit-property').textContent.toLowerCase();
            const tenantName = card.querySelector('.tenant-name') ? card.querySelector('.tenant-name').textContent.toLowerCase() : '';
            
            if (unitNumber.includes(searchTerm) || propertyName.includes(searchTerm) || tenantName.includes(searchTerm)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Initialize edit modal if we're in edit mode
    <?php if ($edit_unit): ?>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('edit_property_id').value = '<?php echo $edit_unit['property_id']; ?>';
        document.getElementById('edit_unit_number').value = '<?php echo addslashes($edit_unit['unit_number']); ?>';
        document.getElementById('edit_rent_amount').value = '<?php echo $edit_unit['rent_amount']; ?>';
        document.getElementById('edit_description').value = '<?php echo addslashes($edit_unit['description']); ?>';
        document.getElementById('edit_status').value = '<?php echo $edit_unit['status']; ?>';
        document.getElementById('edit_unit_id').value = '<?php echo $edit_unit['id']; ?>';
        toggleModal('editUnitModal');
    });
    <?php endif; ?>

    // Auto-close alerts
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
        
        // Initialize filters from URL parameters
        const urlParams = new URLSearchParams(window.location.search);
        const propertyId = urlParams.get('property_id');
        if (propertyId) {
            document.getElementById('propertyFilter').value = propertyId;
            filterUnits();
        }
    });

    // Form validation
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const inputs = form.querySelectorAll('input[required], select[required]');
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

    // Quick actions
    function quickAssignTenant(unitId) {
        window.location.href = `tenants.php?action=assign&unit_id=${unitId}`;
    }

    function viewUnitInvoices(unitId) {
        window.location.href = `invoices.php?unit_id=${unitId}`;
    }
    </script>
</body>
</html>