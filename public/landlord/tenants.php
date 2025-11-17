<?php
// public/landlord/tenants.php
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
    // Assign tenant to unit
    if (isset($_POST['assign_tenant'])) {
        $user_id = $_POST['user_id'];
        $unit_id = $_POST['unit_id'];
        $move_in_date = $_POST['move_in_date'];
        
        try {
            $db->beginTransaction();
            
            // Check if unit is available and belongs to landlord
            $unit_check = "SELECT u.id, u.status, p.landlord_id 
                          FROM units u 
                          JOIN properties p ON u.property_id = p.id 
                          WHERE u.id = ? AND p.landlord_id = ?";
            $unit_stmt = $db->prepare($unit_check);
            $unit_stmt->execute([$unit_id, $landlord_id]);
            $unit = $unit_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$unit) {
                throw new Exception("Unit not found or access denied.");
            }
            
            if ($unit['status'] == 'occupied') {
                throw new Exception("This unit is already occupied.");
            }
            
            // Check if user exists and is a tenant
            $user_check = "SELECT id, name, email FROM users WHERE id = ? AND role = 'tenant'";
            $user_stmt = $db->prepare($user_check);
            $user_stmt->execute([$user_id]);
            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                throw new Exception("Tenant user not found.");
            }
            
            // Check if user is already assigned to another unit
            $existing_tenant = "SELECT id FROM tenants WHERE user_id = ?";
            $existing_stmt = $db->prepare($existing_tenant);
            $existing_stmt->execute([$user_id]);
            
            if ($existing_stmt->rowCount() > 0) {
                throw new Exception("This tenant is already assigned to another unit.");
            }
            
            // Assign tenant to unit
            $assign_query = "INSERT INTO tenants (user_id, unit_id, move_in_date) VALUES (?, ?, ?)";
            $assign_stmt = $db->prepare($assign_query);
            $assign_stmt->execute([$user_id, $unit_id, $move_in_date]);
            
            // Update unit status
            $update_unit = "UPDATE units SET status = 'occupied' WHERE id = ?";
            $update_stmt = $db->prepare($update_unit);
            $update_stmt->execute([$unit_id]);
            
            $db->commit();
            $success = "Tenant assigned to unit successfully!";
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
    
    // Create new tenant and assign
    if (isset($_POST['create_tenant'])) {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $unit_id = $_POST['unit_id'];
        $move_in_date = $_POST['move_in_date'];
        
        try {
            $db->beginTransaction();
            
            // Check if unit is available
            $unit_check = "SELECT u.id, u.status, p.landlord_id, u.unit_number, p.name as property_name
                          FROM units u 
                          JOIN properties p ON u.property_id = p.id 
                          WHERE u.id = ? AND p.landlord_id = ?";
            $unit_stmt = $db->prepare($unit_check);
            $unit_stmt->execute([$unit_id, $landlord_id]);
            $unit = $unit_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$unit) {
                throw new Exception("Unit not found or access denied.");
            }
            
            if ($unit['status'] == 'occupied') {
                throw new Exception("This unit is already occupied.");
            }
            
            // Check if email already exists
            $email_check = "SELECT id FROM users WHERE email = ?";
            $email_stmt = $db->prepare($email_check);
            $email_stmt->execute([$email]);
            
            if ($email_stmt->rowCount() > 0) {
                throw new Exception("A user with this email already exists.");
            }
            
            // Create user account
            $password = 'password123'; // Default password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $user_query = "INSERT INTO users (name, email, password_hash, role, phone) VALUES (?, ?, ?, 'tenant', ?)";
            $user_stmt = $db->prepare($user_query);
            $user_stmt->execute([$name, $email, $password_hash, $phone]);
            $user_id = $db->lastInsertId();
            
            // Assign tenant to unit
            $assign_query = "INSERT INTO tenants (user_id, unit_id, move_in_date) VALUES (?, ?, ?)";
            $assign_stmt = $db->prepare($assign_query);
            $assign_stmt->execute([$user_id, $unit_id, $move_in_date]);
            
            // Update unit status
            $update_unit = "UPDATE units SET status = 'occupied' WHERE id = ?";
            $update_stmt = $db->prepare($update_unit);
            $update_stmt->execute([$unit_id]);
            
            $db->commit();
            $success = "New tenant created and assigned to unit successfully! Default password: password123";
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
    
    // Remove tenant from unit
    if (isset($_POST['remove_tenant'])) {
        $tenant_id = $_POST['tenant_id'];
        
        try {
            $db->beginTransaction();
            
            // Verify tenant belongs to landlord's property
            $tenant_check = "SELECT t.id, t.unit_id 
                            FROM tenants t 
                            JOIN units u ON t.unit_id = u.id 
                            JOIN properties p ON u.property_id = p.id 
                            WHERE t.id = ? AND p.landlord_id = ?";
            $tenant_stmt = $db->prepare($tenant_check);
            $tenant_stmt->execute([$tenant_id, $landlord_id]);
            $tenant = $tenant_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$tenant) {
                throw new Exception("Tenant not found or access denied.");
            }
            
            // Remove tenant
            $remove_query = "DELETE FROM tenants WHERE id = ?";
            $remove_stmt = $db->prepare($remove_query);
            $remove_stmt->execute([$tenant_id]);
            
            // Update unit status
            $update_unit = "UPDATE units SET status = 'vacant' WHERE id = ?";
            $update_stmt = $db->prepare($update_unit);
            $update_stmt->execute([$tenant['unit_id']]);
            
            $db->commit();
            $success = "Tenant removed from unit successfully!";
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Handle assignment action from URL
$assign_unit_id = isset($_GET['assign_unit']) ? $_GET['assign_unit'] : '';

// Get landlord's tenants with detailed information
$query = "SELECT t.*, u.name as tenant_name, u.email, u.phone, 
          un.unit_number, un.rent_amount, p.name as property_name,
          ar.score as arrears_score,
          COUNT(i.id) as total_invoices,
          COUNT(CASE WHEN i.status = 'paid' THEN 1 END) as paid_invoices,
          COUNT(CASE WHEN i.status = 'overdue' THEN 1 END) as overdue_invoices
          FROM tenants t
          JOIN users u ON t.user_id = u.id
          JOIN units un ON t.unit_id = un.id
          JOIN properties p ON un.property_id = p.id
          LEFT JOIN arrears_scores ar ON t.id = ar.tenant_id AND ar.month = YEAR(CURRENT_DATE())
          LEFT JOIN invoices i ON t.id = i.tenant_id
          WHERE p.landlord_id = ?
          GROUP BY t.id
          ORDER BY t.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute([$landlord_id]);
$tenants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get vacant units for assignment
$vacant_units = $db->query("
    SELECT u.id, u.unit_number, u.rent_amount, p.name as property_name 
    FROM units u 
    JOIN properties p ON u.property_id = p.id 
    WHERE u.status = 'vacant' AND p.landlord_id = $landlord_id 
    ORDER BY p.name, u.unit_number
")->fetchAll(PDO::FETCH_ASSOC);

// Get available tenant users (not assigned to any unit)
$available_tenants = $db->query("
    SELECT u.id, u.name, u.email, u.phone 
    FROM users u 
    WHERE u.role = 'tenant' 
    AND u.id NOT IN (SELECT user_id FROM tenants)
    ORDER BY u.name
")->fetchAll(PDO::FETCH_ASSOC);

// Calculate tenant statistics
$total_tenants = count($tenants);
$reliable_tenants = count(array_filter($tenants, function($tenant) {
    return ($tenant['arrears_score'] ?? 0) >= 70;
}));
$risk_tenants = count(array_filter($tenants, function($tenant) {
    return ($tenant['arrears_score'] ?? 0) < 50;
}));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Management - M~Keja</title>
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
                <h1>Tenant Management</h1>
                <div class="user-menu">
                    <span>Total Tenants: <?php echo $total_tenants; ?></span>
                    <div class="header-actions">
                        <button class="btn btn-secondary" onclick="toggleModal('assignTenantModal')">
                            <span class="btn-icon">👤</span> Assign Tenant
                        </button>
                        <button class="btn btn-primary" onclick="toggleModal('createTenantModal')">
                            <span class="btn-icon">➕</span> Create & Assign
                        </button>
                    </div>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Tenant Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_tenants; ?></div>
                    <div class="stat-label">Total Tenants</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $reliable_tenants; ?></div>
                    <div class="stat-label">Reliable Tenants</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $risk_tenants; ?></div>
                    <div class="stat-label">At Risk</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo $total_tenants > 0 ? round(($reliable_tenants / $total_tenants) * 100) : 0; ?>%
                    </div>
                    <div class="stat-label">Reliability Rate</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions-bar">
                <div class="quick-action" onclick="toggleModal('assignTenantModal')">
                    <div class="quick-action-icon">👥</div>
                    <div class="quick-action-content">
                        <h4>Assign Existing Tenant</h4>
                        <p>Assign a registered tenant to a vacant unit</p>
                    </div>
                </div>
                <div class="quick-action" onclick="toggleModal('createTenantModal')">
                    <div class="quick-action-icon">➕</div>
                    <div class="quick-action-content">
                        <h4>Create New Tenant</h4>
                        <p>Create new tenant account and assign to unit</p>
                    </div>
                </div>
                <div class="quick-action" onclick="viewVacantUnits()">
                    <div class="quick-action-icon">🏠</div>
                    <div class="quick-action-content">
                        <h4>View Vacant Units</h4>
                        <p>See all available units for assignment</p>
                    </div>
                </div>
            </div>

            <!-- Tenants Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Tenants</h3>
                    <div class="filter-options">
                        <select id="reliabilityFilter" onchange="filterTenants()">
                            <option value="">All Reliability</option>
                            <option value="excellent">Excellent (80-100)</option>
                            <option value="good">Good (60-79)</option>
                            <option value="fair">Fair (40-59)</option>
                            <option value="poor">Poor (0-39)</option>
                        </select>
                        <input type="text" id="searchInput" placeholder="Search tenants..." onkeyup="searchTenants()">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="tenantsTable">
                        <thead>
                            <tr>
                                <th>Tenant</th>
                                <th>Contact</th>
                                <th>Property & Unit</th>
                                <th>Rent Amount</th>
                                <th>Move-in Date</th>
                                <th>Payment History</th>
                                <th>Arrears Score</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tenants as $tenant): ?>
                            <tr data-score="<?php echo getScoreLevel($tenant['arrears_score']); ?>">
                                <td>
                                    <div class="tenant-avatar">
                                        <div class="avatar-placeholder">
                                            <?php echo getInitials($tenant['tenant_name']); ?>
                                        </div>
                                        <div class="tenant-info">
                                            <strong><?php echo htmlspecialchars($tenant['tenant_name']); ?></strong>
                                            <small class="text-muted">Tenant ID: T-<?php echo str_pad($tenant['id'], 4, '0', STR_PAD_LEFT); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($tenant['email']); ?></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($tenant['phone']); ?></div>
                                </td>
                                <td>
                                    <div class="property-unit">
                                        <strong><?php echo htmlspecialchars($tenant['property_name']); ?></strong>
                                        <div class="text-muted">Unit <?php echo htmlspecialchars($tenant['unit_number']); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="rent-amount">
                                        <strong>Ksh <?php echo number_format($tenant['rent_amount'], 2); ?></strong>
                                        <small class="text-muted">per month</small>
                                    </div>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($tenant['move_in_date'])); ?>
                                    <div class="text-muted">
                                        <?php 
                                        $months_occupied = (int)((time() - strtotime($tenant['move_in_date'])) / (30 * 24 * 60 * 60));
                                        echo $months_occupied . ' month' . ($months_occupied != 1 ? 's' : '');
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="payment-stats">
                                        <div class="stat-bar">
                                            <div class="stat-fill" style="width: <?php echo $tenant['total_invoices'] > 0 ? ($tenant['paid_invoices'] / $tenant['total_invoices']) * 100 : 0; ?>%"></div>
                                        </div>
                                        <div class="stat-numbers">
                                            <span class="stat-paid"><?php echo $tenant['paid_invoices']; ?> paid</span>
                                            <span class="stat-overdue"><?php echo $tenant['overdue_invoices']; ?> overdue</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="arrears-score score-<?php echo getScoreClass($tenant['arrears_score']); ?>">
                                        <?php echo $tenant['arrears_score'] ?? 'N/A'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-primary btn-sm" onclick="viewTenantDetails(<?php echo $tenant['id']; ?>)">
                                            <span class="btn-icon">👁️</span> View
                                        </button>
                                        <button class="btn btn-warning btn-sm" onclick="removeTenant(<?php echo $tenant['id']; ?>, '<?php echo htmlspecialchars($tenant['tenant_name']); ?>')">
                                            <span class="btn-icon">🚪</span> Remove
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($tenants)): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="empty-state-sm">
                                        <div class="empty-icon">👥</div>
                                        <h4>No Tenants Found</h4>
                                        <p>You haven't assigned any tenants to your units yet.</p>
                                        <div class="empty-actions">
                                            <button class="btn btn-primary" onclick="toggleModal('createTenantModal')">
                                                Create First Tenant
                                            </button>
                                            <button class="btn btn-secondary" onclick="toggleModal('assignTenantModal')">
                                                Assign Existing Tenant
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Vacant Units Summary -->
            <?php if (!empty($vacant_units)): ?>
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Vacant Units Available for Assignment</h3>
                    <span class="badge badge-pending"><?php echo count($vacant_units); ?> units available</span>
                </div>
                <div class="vacant-units-grid">
                    <?php foreach ($vacant_units as $unit): ?>
                    <div class="vacant-unit-card">
                        <div class="unit-header">
                            <h4><?php echo htmlspecialchars($unit['property_name']); ?></h4>
                            <span class="unit-number">Unit <?php echo htmlspecialchars($unit['unit_number']); ?></span>
                        </div>
                        <div class="unit-details">
                            <div class="rent-amount">Ksh <?php echo number_format($unit['rent_amount'], 2); ?>/month</div>
                        </div>
                        <div class="unit-actions">
                            <button class="btn btn-primary btn-sm" onclick="assignToThisUnit(<?php echo $unit['id']; ?>)">
                                <span class="btn-icon">👤</span> Assign Tenant
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Assign Tenant Modal -->
    <div id="assignTenantModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Assign Tenant to Unit</h3>
                <button class="modal-close" onclick="toggleModal('assignTenantModal')">&times;</button>
            </div>
            <form method="POST" id="assignTenantForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="user_id">Select Tenant *</label>
                        <select id="user_id" name="user_id" required>
                            <option value="">Choose a tenant...</option>
                            <?php foreach ($available_tenants as $tenant): ?>
                            <option value="<?php echo $tenant['id']; ?>">
                                <?php echo htmlspecialchars($tenant['name'] . ' - ' . $tenant['email'] . ' (' . $tenant['phone'] . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($available_tenants)): ?>
                        <div class="form-help text-warning">
                            No available tenants found. <a href="javascript:void(0)" onclick="toggleModal('createTenantModal')">Create a new tenant</a>.
                        </div>
                        <?php else: ?>
                        <div class="form-help">Select from registered tenants not currently assigned to any unit</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="assign_unit_id">Select Unit *</label>
                        <select id="assign_unit_id" name="unit_id" required>
                            <option value="">Choose a unit...</option>
                            <?php foreach ($vacant_units as $unit): ?>
                            <option value="<?php echo $unit['id']; ?>" <?php echo $assign_unit_id == $unit['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($unit['property_name'] . ' - Unit ' . $unit['unit_number'] . ' (Ksh ' . number_format($unit['rent_amount'], 2) . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($vacant_units)): ?>
                        <div class="form-help text-warning">No vacant units available. All units are currently occupied.</div>
                        <?php else: ?>
                        <div class="form-help">Select from available vacant units</div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="assign_move_in_date">Move-in Date *</label>
                        <input type="date" id="assign_move_in_date" name="move_in_date" value="<?php echo date('Y-m-d'); ?>" required>
                        <div class="form-help">Date when the tenant will move into the unit</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('assignTenantModal')">Cancel</button>
                    <button type="submit" name="assign_tenant" class="btn btn-primary" <?php echo (empty($available_tenants) || empty($vacant_units)) ? 'disabled' : ''; ?>>
                        <span class="btn-icon">👤</span> Assign Tenant
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Tenant Modal -->
    <div id="createTenantModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create New Tenant & Assign to Unit</h3>
                <button class="modal-close" onclick="toggleModal('createTenantModal')">&times;</button>
            </div>
            <form method="POST" id="createTenantForm">
                <div class="modal-body">
                    <div class="form-section">
                        <h4>Tenant Information</h4>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Full Name *</label>
                                <input type="text" id="name" name="name" placeholder="Enter tenant's full name" required>
                            </div>
                            <div class="form-group">
                                <label for="email">Email Address *</label>
                                <input type="email" id="email" name="email" placeholder="tenant@example.com" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" placeholder="+254700000000" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h4>Unit Assignment</h4>
                        <div class="form-group">
                            <label for="create_unit_id">Select Unit *</label>
                            <select id="create_unit_id" name="unit_id" required>
                                <option value="">Choose a unit...</option>
                                <?php foreach ($vacant_units as $unit): ?>
                                <option value="<?php echo $unit['id']; ?>">
                                    <?php echo htmlspecialchars($unit['property_name'] . ' - Unit ' . $unit['unit_number'] . ' (Ksh ' . number_format($unit['rent_amount'], 2) . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($vacant_units)): ?>
                            <div class="form-help text-warning">No vacant units available. Please create a unit first.</div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="create_move_in_date">Move-in Date *</label>
                            <input type="date" id="create_move_in_date" name="move_in_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-help">
                        <strong>Note:</strong> A default password (password123) will be created for the tenant. They can change it after logging in.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('createTenantModal')">Cancel</button>
                    <button type="submit" name="create_tenant" class="btn btn-primary" <?php echo empty($vacant_units) ? 'disabled' : ''; ?>>
                        <span class="btn-icon">➕</span> Create & Assign
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Remove Tenant Modal -->
    <div id="removeTenantModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Remove Tenant from Unit</h3>
                <button class="modal-close" onclick="toggleModal('removeTenantModal')">&times;</button>
            </div>
            <form method="POST" id="removeTenantForm">
                <input type="hidden" id="remove_tenant_id" name="tenant_id">
                <div class="modal-body">
                    <div class="remove-warning">
                        <div class="warning-icon">⚠️</div>
                        <h4>Are you sure you want to remove this tenant?</h4>
                        <p>You are about to remove: <strong id="removeTenantName"></strong></p>
                        
                        <div class="warning-details">
                            <div class="detail-item">
                                <span class="detail-label">Unit:</span>
                                <span class="detail-value" id="removeUnitInfo"></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Move-in Date:</span>
                                <span class="detail-value" id="removeMoveInDate"></span>
                            </div>
                        </div>
                        
                        <div class="warning-notes">
                            <p><strong>Note:</strong> This action will:</p>
                            <ul>
                                <li>Remove the tenant from the unit</li>
                                <li>Mark the unit as vacant</li>
                                <li>Preserve the tenant's user account for future assignments</li>
                                <li>Keep all payment history and records</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('removeTenantModal')">Cancel</button>
                    <button type="submit" name="remove_tenant" class="btn btn-danger">
                        <span class="btn-icon">🚪</span> Remove Tenant
                    </button>
                </div>
            </form>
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

    // Filter tenants
    function filterTenants() {
        const filter = document.getElementById('reliabilityFilter').value;
        const rows = document.querySelectorAll('#tenantsTable tbody tr');
        
        rows.forEach(row => {
            if (!filter || row.getAttribute('data-score') === filter) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // Search tenants
    function searchTenants() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const rows = document.querySelectorAll('#tenantsTable tbody tr');
        
        rows.forEach(row => {
            const tenantName = row.querySelector('.tenant-info strong').textContent.toLowerCase();
            const tenantEmail = row.querySelector('td:nth-child(2) div:first-child').textContent.toLowerCase();
            const propertyName = row.querySelector('.property-unit strong').textContent.toLowerCase();
            
            if (tenantName.includes(searchTerm) || tenantEmail.includes(searchTerm) || propertyName.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    // Remove tenant function
    function removeTenant(tenantId, tenantName) {
        // In a real app, you would fetch tenant details via AJAX
        // For now, we'll set basic info
        document.getElementById('removeTenantName').textContent = tenantName;
        document.getElementById('remove_tenant_id').value = tenantId;
        
        // Set placeholder values (in real app, fetch these from server)
        document.getElementById('removeUnitInfo').textContent = 'Unit information...';
        document.getElementById('removeMoveInDate').textContent = 'Move-in date...';
        
        toggleModal('removeTenantModal');
    }

    // Assign to specific unit
    function assignToThisUnit(unitId) {
        document.getElementById('assign_unit_id').value = unitId;
        document.getElementById('create_unit_id').value = unitId;
        toggleModal('assignTenantModal');
    }

    // View vacant units
    function viewVacantUnits() {
        const vacantSection = document.querySelector('.vacant-units-grid');
        if (vacantSection) {
            vacantSection.scrollIntoView({ behavior: 'smooth' });
        } else {
            alert('No vacant units available.');
        }
    }

    // View tenant details
    function viewTenantDetails(tenantId) {
        // In a real app, this would show a detailed view or redirect to tenant profile
        alert('Viewing details for tenant ID: ' + tenantId);
        // window.location.href = 'tenant_details.php?id=' + tenantId;
    }

    // Initialize modals based on URL parameters
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($assign_unit_id): ?>
        toggleModal('assignTenantModal');
        <?php endif; ?>

        // Auto-close alerts
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });

        // Set today's date as default for move-in dates
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('assign_move_in_date').value = today;
        document.getElementById('create_move_in_date').value = today;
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

function getScoreLevel($score) {
    if ($score === null) return 'na';
    if ($score >= 80) return 'excellent';
    if ($score >= 60) return 'good';
    if ($score >= 40) return 'fair';
    return 'poor';
}

function getInitials($name) {
    $names = explode(' ', $name);
    $initials = '';
    foreach ($names as $n) {
        $initials .= strtoupper($n[0]);
    }
    return substr($initials, 0, 2);
}