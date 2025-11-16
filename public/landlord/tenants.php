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

// Get landlord's tenants with arrears scores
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
    <title>Tenants - M~Keja</title>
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
                </div>
            </div>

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
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="tenantsTable">
                        <thead>
                            <tr>
                                <th>Tenant Name</th>
                                <th>Contact</th>
                                <th>Property & Unit</th>
                                <th>Rent Amount</th>
                                <th>Move-in Date</th>
                                <th>Payment History</th>
                                <th>Arrears Score</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tenants as $tenant): ?>
                            <tr data-score="<?php echo getScoreLevel($tenant['arrears_score']); ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($tenant['tenant_name']); ?></strong>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($tenant['email']); ?></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($tenant['phone']); ?></div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($tenant['property_name']); ?></div>
                                    <div class="text-muted">Unit <?php echo htmlspecialchars($tenant['unit_number']); ?></div>
                                </td>
                                <td>Ksh <?php echo number_format($tenant['rent_amount'], 2); ?></td>
                                <td><?php echo date('M j, Y', strtotime($tenant['move_in_date'])); ?></td>
                                <td>
                                    <div class="payment-stats">
                                        <span class="stat-paid"><?php echo $tenant['paid_invoices']; ?> paid</span>
                                        <span class="stat-overdue"><?php echo $tenant['overdue_invoices']; ?> overdue</span>
                                    </div>
                                </td>
                                <td>
                                    <span class="arrears-score score-<?php echo getScoreClass($tenant['arrears_score']); ?>">
                                        <?php echo $tenant['arrears_score'] ?? 'N/A'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-paid">Active</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($tenants)): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="empty-state-sm">
                                        <div class="empty-icon">👥</div>
                                        <p>No tenants found</p>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Arrears Score Legend -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Arrears Score Guide</h3>
                </div>
                <div class="score-legend">
                    <div class="legend-item">
                        <span class="legend-color score-excellent"></span>
                        <span class="legend-text">Excellent (80-100): Always pays on time</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color score-good"></span>
                        <span class="legend-text">Good (60-79): Mostly pays on time</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color score-fair"></span>
                        <span class="legend-text">Fair (40-59): Occasionally late</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color score-poor"></span>
                        <span class="legend-text">Poor (0-39): Frequently late, high risk</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/landlord.js"></script>
    <script>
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
?>