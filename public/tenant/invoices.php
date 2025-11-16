<?php
// public/tenant/invoices.php
require_once '../../src/config/config.php';
require_once '../../src/config/database.php';

if ($_SESSION['user_role'] != 'tenant') {
    header("Location: ../login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Get tenant's invoices with property and unit info
$query = "SELECT i.*, un.unit_number, un.rent_amount, p.name as property_name, 
          p.address as property_address, i.status as invoice_status,
          DATEDIFF(i.due_date, CURDATE()) as days_remaining,
          (SELECT COUNT(*) FROM payments pm WHERE pm.invoice_id = i.id AND pm.status = 'completed') as payment_count
          FROM invoices i
          JOIN tenants t ON i.tenant_id = t.id
          JOIN units un ON i.unit_id = un.id
          JOIN properties p ON un.property_id = p.id
          WHERE t.user_id = ?
          ORDER BY i.due_date DESC";
$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current tenant info
$tenant_query = "SELECT t.*, un.unit_number, p.name as property_name 
                 FROM tenants t
                 JOIN units un ON t.unit_id = un.id
                 JOIN properties p ON un.property_id = p.id
                 WHERE t.user_id = ?";
$tenant_stmt = $db->prepare($tenant_query);
$tenant_stmt->execute([$user_id]);
$tenant_info = $tenant_stmt->fetch(PDO::FETCH_ASSOC);

// Calculate invoice statistics
$total_invoices = count($invoices);
$paid_invoices = count(array_filter($invoices, function($inv) { return $inv['invoice_status'] == 'paid'; }));
$pending_invoices = count(array_filter($invoices, function($inv) { return $inv['invoice_status'] == 'pending'; }));
$overdue_invoices = count(array_filter($invoices, function($inv) { return $inv['invoice_status'] == 'overdue'; }));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Invoices - M~Keja</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>M~Keja</h2>
                <p>Tenant Portal</p>
            </div>
            <nav class="sidebar-nav">
                <ul>
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="invoices.php" class="active">My Invoices</a></li>
                    <li><a href="payments.php">Payment History</a></li>
                    <li><a href="receipts.php">Receipts</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../logout.php">Logout</a></li>
                </ul>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>My Rent Invoices</h1>
                <div class="user-menu">
                    <span>Current Unit: <?php echo htmlspecialchars($tenant_info['property_name'] . ' - ' . $tenant_info['unit_number']); ?></span>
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

            <!-- Current Invoice -->
            <?php if (!empty($invoices)): 
                $current_invoice = $invoices[0]; // Most recent invoice
            ?>
            <div class="card current-invoice">
                <div class="card-header">
                    <h3 class="card-title">Current Invoice</h3>
                    <div class="invoice-actions">
                        <?php if ($current_invoice['invoice_status'] == 'pending' || $current_invoice['invoice_status'] == 'overdue'): ?>
                        <button class="btn btn-primary" onclick="payInvoice(<?php echo $current_invoice['id']; ?>)">
                            Pay Now
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="invoice-details">
                    <div class="invoice-main">
                        <div class="invoice-amount">
                            <h2>Ksh <?php echo number_format($current_invoice['amount_due'], 2); ?></h2>
                            <p class="due-date">
                                Due: <?php echo date('F j, Y', strtotime($current_invoice['due_date'])); ?>
                            </p>
                        </div>
                        <div class="invoice-status">
                            <span class="badge badge-<?php echo $current_invoice['invoice_status']; ?>">
                                <?php echo ucfirst($current_invoice['invoice_status']); ?>
                            </span>
                            <?php if ($current_invoice['invoice_status'] == 'pending'): ?>
                                <p class="days-remaining">
                                    <?php 
                                    if ($current_invoice['days_remaining'] > 0) {
                                        echo $current_invoice['days_remaining'] . ' days remaining';
                                    } else {
                                        echo 'Due today';
                                    }
                                    ?>
                                </p>
                            <?php elseif ($current_invoice['invoice_status'] == 'overdue'): ?>
                                <p class="days-overdue">
                                    Overdue by <?php echo abs($current_invoice['days_remaining']); ?> days
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="invoice-meta">
                        <div class="meta-item">
                            <span class="meta-label">Invoice Number</span>
                            <span class="meta-value">#INV-<?php echo str_pad($current_invoice['id'], 4, '0', STR_PAD_LEFT); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Property</span>
                            <span class="meta-value"><?php echo htmlspecialchars($current_invoice['property_name']); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Unit</span>
                            <span class="meta-value"><?php echo htmlspecialchars($current_invoice['unit_number']); ?></span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-label">Monthly Rent</span>
                            <span class="meta-value">Ksh <?php echo number_format($current_invoice['rent_amount'], 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Invoice History -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Invoice History</h3>
                    <div class="filter-options">
                        <select id="statusFilter" onchange="filterInvoices()">
                            <option value="">All Status</option>
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                            <option value="overdue">Overdue</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table" id="invoicesTable">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Period</th>
                                <th>Amount</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Payment Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $invoice): ?>
                            <tr data-status="<?php echo $invoice['invoice_status']; ?>">
                                <td>#INV-<?php echo str_pad($invoice['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo date('F Y', strtotime($invoice['due_date'])); ?></td>
                                <td>Ksh <?php echo number_format($invoice['amount_due'], 2); ?></td>
                                <td><?php echo date('M j, Y', strtotime($invoice['due_date'])); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $invoice['invoice_status']; ?>">
                                        <?php echo ucfirst($invoice['invoice_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($invoice['payment_count'] > 0): ?>
                                        <?php 
                                        $payment_date = $db->query("SELECT payment_date FROM payments WHERE invoice_id = {$invoice['id']} AND status = 'completed' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                                        echo $payment_date ? date('M j, Y', strtotime($payment_date['payment_date'])) : 'N/A';
                                        ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not paid</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($invoice['invoice_status'] == 'pending' || $invoice['invoice_status'] == 'overdue'): ?>
                                    <button class="btn btn-primary btn-sm" onclick="payInvoice(<?php echo $invoice['id']; ?>)">
                                        Pay
                                    </button>
                                    <?php elseif ($invoice['invoice_status'] == 'paid'): ?>
                                    <a href="receipts.php?invoice_id=<?php echo $invoice['id']; ?>" class="btn btn-success btn-sm">
                                        Receipt
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($invoices)): ?>
                            <tr>
                                <td colspan="7" class="text-center">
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

            <!-- Payment Information -->
            <div class="grid-2-col">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Payment Methods</h3>
                    </div>
                    <div class="payment-methods">
                        <div class="payment-method">
                            <div class="method-icon">📱</div>
                            <div class="method-info">
                                <h4>M-Pesa STK Push</h4>
                                <p>Pay instantly using M-Pesa. You'll receive a prompt on your phone.</p>
                            </div>
                        </div>
                        <div class="payment-method">
                            <div class="method-icon">🏦</div>
                            <div class="method-info">
                                <h4>Bank Transfer</h4>
                                <p>Transfer to our bank account. Contact manager for details.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Need Help?</h3>
                    </div>
                    <div class="help-content">
                        <p>If you're experiencing issues with payment or have questions about your invoice, please contact:</p>
                        <div class="contact-info">
                            <p><strong>Property Manager:</strong> Mike Manager</p>
                            <p><strong>Phone:</strong> +254 700 000 002</p>
                            <p><strong>Email:</strong> manager@mkeja.com</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/tenant.js"></script>
    <script>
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

    function payInvoice(invoiceId) {
        if (confirm('Are you sure you want to pay this invoice?')) {
            // Show loading state
            const buttons = document.querySelectorAll(`button[onclick="payInvoice(${invoiceId})"]`);
            buttons.forEach(button => {
                const originalText = button.innerHTML;
                button.innerHTML = 'Processing...';
                button.disabled = true;
            });

            // Simulate STK Push payment
            simulateSTKPayment(invoiceId);
        }
    }

    function simulateSTKPayment(invoiceId) {
        // In a real app, this would call your backend to initiate STK Push
        setTimeout(() => {
            alert('STK Push sent to your phone! Please enter your M-Pesa PIN to complete payment.');
            
            // Simulate payment confirmation
            confirmPayment(invoiceId);
        }, 2000);
    }

    function confirmPayment(invoiceId) {
        fetch('../api/confirm_payment.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                invoice_id: invoiceId,
                transaction_ref: 'MPE' + Date.now(),
                status: 'completed'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Payment completed successfully! Receipt has been generated.');
                location.reload();
            } else {
                alert('Payment failed: ' + data.message);
                // Reset buttons
                const buttons = document.querySelectorAll(`button[onclick="payInvoice(${invoiceId})"]`);
                buttons.forEach(button => {
                    button.innerHTML = 'Pay';
                    button.disabled = false;
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Payment processing error. Please try again.');
            // Reset buttons
            const buttons = document.querySelectorAll(`button[onclick="payInvoice(${invoiceId})"]`);
            buttons.forEach(button => {
                button.innerHTML = 'Pay';
                button.disabled = false;
            });
        });
    }
    </script>
</body>
</html>