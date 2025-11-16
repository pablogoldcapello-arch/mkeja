<?php
// public/landlord/invoices.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'landlord') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$landlord_id = $_SESSION['user_id'];

// Get landlord's invoices with tenant and property info
$query = "SELECT i.*, t.id as tenant_id, u.name as tenant_name, 
          un.unit_number, p.name as property_name, i.status as invoice_status,
          (SELECT COUNT(*) FROM payments pm WHERE pm.invoice_id = i.id AND pm.status = 'completed') as payment_count
          FROM invoices i
          JOIN tenants t ON i.tenant_id = t.id
          JOIN users u ON t.user_id = u.id
          JOIN units un ON i.unit_id = un.id
          JOIN properties p ON un.property_id = p.id
          WHERE p.landlord_id = ?
          ORDER BY i.due_date DESC";
$stmt = $db->prepare($query);
$stmt->execute([$landlord_id]);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate invoice statistics
$total_invoices = count($invoices);
$paid_invoices = count(array_filter($invoices, function($inv) { return $inv['invoice_status'] == 'paid'; }));
$pending_invoices = count(array_filter($invoices, function($inv) { return $inv['invoice_status'] == 'pending'; }));
$overdue_invoices = count(array_filter($invoices, function($inv) { return $inv['invoice_status'] == 'overdue'; }));
$total_pending_amount = array_sum(array_map(function($inv) { 
    return $inv['invoice_status'] == 'pending' ? $inv['amount_due'] : 0; 
}, $invoices));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoices - M~Keja</title>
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
                    <li><a href="tenants.php">Tenants</a></li>
                    <li><a href="invoices.php" class="active">Invoices</a></li>
                    <li><a href="payments.php">Payments</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Rent Invoices</h1>
                <div class="user-menu">
                    <span>Pending Amount: Ksh <?php echo number_format($total_pending_amount, 2); ?></span>
                </div>
            </div>

            <!-- Invoice Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_invoices; ?></div>
                    <div class="stat-label">Total Invoices</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $paid_invoices; ?></div>
                    <div class="stat-label">Paid</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $pending_invoices; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $overdue_invoices; ?></div>
                    <div class="stat-label">Overdue</div>
                </div>
            </div>

            <!-- Invoices Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Invoices</h3>
                    <div class="filter-options">
                        <select id="statusFilter" onchange="filterInvoices()">
                            <option value="">All Status</option>
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                            <option value="overdue">Overdue</option>
                        </select>
                        <select id="propertyFilter" onchange="filterInvoices()">
                            <option value="">All Properties</option>
                            <?php
                            $properties = $db->query("SELECT DISTINCT p.name FROM properties p JOIN units un ON p.id = un.property_id JOIN invoices i ON un.id = i.unit_id WHERE p.landlord_id = $landlord_id")->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($properties as $property): ?>
                            <option value="<?php echo htmlspecialchars($property['name']); ?>">
                                <?php echo htmlspecialchars($property['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="invoicesTable">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Tenant & Property</th>
                                <th>Unit</th>
                                <th>Amount Due</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Days Remaining</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $invoice): 
                                $due_date = new DateTime($invoice['due_date']);
                                $today = new DateTime();
                                $days_remaining = $today->diff($due_date)->days;
                                $is_overdue = $today > $due_date;
                            ?>
                            <tr data-status="<?php echo $invoice['invoice_status']; ?>" data-property="<?php echo htmlspecialchars($invoice['property_name']); ?>">
                                <td>#INV-<?php echo str_pad($invoice['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div><strong><?php echo htmlspecialchars($invoice['tenant_name']); ?></strong></div>
                                    <div class="text-muted"><?php echo htmlspecialchars($invoice['property_name']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($invoice['unit_number']); ?></td>
                                <td>
                                    <strong>Ksh <?php echo number_format($invoice['amount_due'], 2); ?></strong>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($invoice['due_date'])); ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $invoice['invoice_status']; ?>">
                                        <?php echo ucfirst($invoice['invoice_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($invoice['invoice_status'] == 'paid'): ?>
                                        <span class="text-success">Paid</span>
                                    <?php elseif ($is_overdue): ?>
                                        <span class="text-danger">Overdue by <?php echo $days_remaining; ?> days</span>
                                    <?php else: ?>
                                        <span class="text-warning"><?php echo $days_remaining; ?> days</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($invoice['payment_count'] > 0): ?>
                                    <a href="payments.php?invoice_id=<?php echo $invoice['id']; ?>" class="btn btn-success btn-sm">View Payment</a>
                                    <?php else: ?>
                                    <span class="text-muted">No payment</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($invoices)): ?>
                            <tr>
                                <td colspan="8" class="text-center">
                                    <div class="empty-state-sm">
                                        <div class="empty-icon">📄</div>
                                        <p>No invoices found</p>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="grid-2-col">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Invoice Actions</h3>
                    </div>
                    <div class="quick-actions">
                        <button class="btn btn-primary" onclick="sendReminderToAll()">
                            Send Reminders to All
                        </button>
                        <button class="btn btn-secondary" onclick="exportInvoices()">
                            Export Invoices
                        </button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Overdue Invoices</h3>
                    </div>
                    <div class="overdue-list">
                        <?php 
                        $overdue_invoices_list = array_filter($invoices, function($inv) { 
                            return $inv['invoice_status'] == 'overdue'; 
                        });
                        ?>
                        <?php if (!empty($overdue_invoices_list)): ?>
                            <?php foreach (array_slice($overdue_invoices_list, 0, 3) as $overdue): ?>
                            <div class="overdue-item">
                                <div class="overdue-info">
                                    <strong><?php echo htmlspecialchars($overdue['tenant_name']); ?></strong>
                                    <span>Unit <?php echo htmlspecialchars($overdue['unit_number']); ?></span>
                                </div>
                                <div class="overdue-amount">
                                    Ksh <?php echo number_format($overdue['amount_due'], 2); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php if (count($overdue_invoices_list) > 3): ?>
                            <div class="text-center">
                                <small class="text-muted">
                                    +<?php echo count($overdue_invoices_list) - 3; ?> more overdue invoices
                                </small>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <p class="text-success">No overdue invoices! 🎉</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/landlord.js"></script>
    <script>
    function filterInvoices() {
        const statusFilter = document.getElementById('statusFilter').value;
        const propertyFilter = document.getElementById('propertyFilter').value;
        const rows = document.querySelectorAll('#invoicesTable tbody tr');
        
        rows.forEach(row => {
            const status = row.getAttribute('data-status');
            const property = row.getAttribute('data-property');
            
            const statusMatch = !statusFilter || status === statusFilter;
            const propertyMatch = !propertyFilter || property === propertyFilter;
            
            if (statusMatch && propertyMatch) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function sendReminderToAll() {
        if (confirm('Send payment reminders to all tenants with pending invoices?')) {
            // In a real app, this would call your backend
            alert('Reminders sent successfully!');
        }
    }

    function exportInvoices() {
        alert('Invoice export functionality would be implemented here.');
    }
    </script>
</body>
</html>