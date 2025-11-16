<?php
// public/manager/invoices.php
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
    if (isset($_POST['generate_invoice'])) {
        $tenant_id = $_POST['tenant_id'];
        $amount_due = $_POST['amount_due'];
        $due_date = $_POST['due_date'];
        
        // Get tenant's unit
        $query = "SELECT unit_id FROM tenants WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$tenant_id]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($tenant) {
            $invoice_query = "INSERT INTO invoices (tenant_id, unit_id, amount_due, due_date) 
                             VALUES (?, ?, ?, ?)";
            $invoice_stmt = $db->prepare($invoice_query);
            if ($invoice_stmt->execute([$tenant_id, $tenant['unit_id'], $amount_due, $due_date])) {
                $success = "Invoice generated successfully!";
            } else {
                $error = "Failed to generate invoice.";
            }
        }
    }
}

// Get all invoices with tenant and unit info
$query = "SELECT i.*, t.id as tenant_id, u.name as tenant_name, un.unit_number, 
          p.name as property_name, i.status as invoice_status
          FROM invoices i
          JOIN tenants t ON i.tenant_id = t.id
          JOIN users u ON t.user_id = u.id
          JOIN units un ON i.unit_id = un.id
          JOIN properties p ON un.property_id = p.id
          ORDER BY i.due_date DESC";
$invoices = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Get tenants for dropdown
$tenants = $db->query("SELECT t.id, u.name, un.unit_number, p.name as property_name 
                      FROM tenants t
                      JOIN users u ON t.user_id = u.id
                      JOIN units un ON t.unit_id = un.id
                      JOIN properties p ON un.property_id = p.id
                      ORDER BY u.name")->fetchAll(PDO::FETCH_ASSOC);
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
                <p>Manager Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="properties.php">Properties</a></li>
                    <li><a href="units.php">Units</a></li>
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
                <h1>Invoices Management</h1>
                <div class="user-menu">
                    <button class="btn btn-primary" onclick="toggleModal('generateInvoiceModal')">
                        Generate Invoice
                    </button>
                    <a href="cron/generate_invoices.php" class="btn btn-success">Auto-Generate Monthly</a>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Invoices Table -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">All Invoices</h3>
                    <div class="filter-options">
                        <select id="statusFilter" onchange="filterInvoices()">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="paid">Paid</option>
                            <option value="overdue">Overdue</option>
                        </select>
                    </div>
                </div>
                <table class="table" id="invoicesTable">
                    <thead>
                        <tr>
                            <th>Invoice ID</th>
                            <th>Tenant</th>
                            <th>Unit</th>
                            <th>Property</th>
                            <th>Amount Due</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $invoice): ?>
                        <tr data-status="<?php echo $invoice['invoice_status']; ?>">
                            <td>#INV-<?php echo str_pad($invoice['id'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td><?php echo htmlspecialchars($invoice['tenant_name']); ?></td>
                            <td><?php echo htmlspecialchars($invoice['unit_number']); ?></td>
                            <td><?php echo htmlspecialchars($invoice['property_name']); ?></td>
                            <td>Ksh <?php echo number_format($invoice['amount_due'], 2); ?></td>
                            <td><?php echo date('M j, Y', strtotime($invoice['due_date'])); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $invoice['invoice_status']; ?>">
                                    <?php echo ucfirst($invoice['invoice_status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M j, Y', strtotime($invoice['created_at'])); ?></td>
                            <td>
                                <a href="receipts.php?invoice_id=<?php echo $invoice['id']; ?>" class="btn btn-primary btn-sm">View</a>
                                <?php if ($invoice['invoice_status'] == 'pending'): ?>
                                <a href="invoices.php?action=mark_paid&id=<?php echo $invoice['id']; ?>" class="btn btn-success btn-sm">Mark Paid</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Generate Invoice Modal -->
    <div id="generateInvoiceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Generate New Invoice</h3>
                <button class="modal-close" onclick="toggleModal('generateInvoiceModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="tenant_id">Tenant</label>
                        <select id="tenant_id" name="tenant_id" required onchange="updateRentAmount()">
                            <option value="">Select Tenant</option>
                            <?php foreach ($tenants as $tenant): ?>
                            <option value="<?php echo $tenant['id']; ?>" data-rent="<?php echo getUnitRent($db, $tenant['id']); ?>">
                                <?php echo htmlspecialchars($tenant['name'] . ' - ' . $tenant['property_name'] . ' ' . $tenant['unit_number']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="amount_due">Amount Due (Ksh)</label>
                        <input type="number" id="amount_due" name="amount_due" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="due_date">Due Date</label>
                        <input type="date" id="due_date" name="due_date" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="toggleModal('generateInvoiceModal')">Cancel</button>
                    <button type="submit" name="generate_invoice" class="btn btn-primary">Generate Invoice</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/manager.js"></script>
    <script>
    function updateRentAmount() {
        const tenantSelect = document.getElementById('tenant_id');
        const amountInput = document.getElementById('amount_due');
        const selectedOption = tenantSelect.options[tenantSelect.selectedIndex];
        
        if (selectedOption && selectedOption.value) {
            const rentAmount = selectedOption.getAttribute('data-rent');
            amountInput.value = rentAmount;
        }
    }
    
    function filterInvoices() {
        const statusFilter = document.getElementById('statusFilter').value;
        const rows = document.querySelectorAll('#invoicesTable tbody tr');
        
        rows.forEach(row => {
            if (!statusFilter || row.getAttribute('data-status') === statusFilter) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    // Set due date to 1st of next month by default
    document.addEventListener('DOMContentLoaded', function() {
        const nextMonth = new Date();
        nextMonth.setMonth(nextMonth.getMonth() + 1);
        nextMonth.setDate(1);
        document.getElementById('due_date').valueAsDate = nextMonth;
    });
    </script>
</body>
</html>

<?php
function getUnitRent($db, $tenant_id) {
    $query = "SELECT un.rent_amount 
              FROM tenants t 
              JOIN units un ON t.unit_id = un.id 
              WHERE t.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$tenant_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['rent_amount'] : 0;
}
?>