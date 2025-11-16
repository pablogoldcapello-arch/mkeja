<?php
// cron/generate_invoices.php
require_once '../src/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get all occupied units
$query = "SELECT t.id as tenant_id, u.id as unit_id, u.rent_amount 
          FROM tenants t 
          JOIN units u ON t.unit_id = u.id 
          WHERE u.status = 'occupied'";
$tenants = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

$generated = 0;
$errors = 0;

foreach ($tenants as $tenant) {
    $due_date = date('Y-m-d', strtotime('first day of next month'));
    
    $invoice_query = "INSERT INTO invoices (tenant_id, unit_id, amount_due, due_date) 
                     VALUES (?, ?, ?, ?)";
    $stmt = $db->prepare($invoice_query);
    
    if ($stmt->execute([$tenant['tenant_id'], $tenant['unit_id'], $tenant['rent_amount'], $due_date])) {
        $generated++;
    } else {
        $errors++;
    }
}

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => "Generated $generated invoices, $errors errors"
]);
?>