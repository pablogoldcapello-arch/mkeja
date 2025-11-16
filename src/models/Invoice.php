<?php
// src/models/Invoice.php
class Invoice {
    private $conn;
    private $table_name = "invoices";

    public $id;
    public $tenant_id;
    public $unit_id;
    public $amount_due;
    public $due_date;
    public $status;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET tenant_id=:tenant_id, unit_id=:unit_id, 
                  amount_due=:amount_due, due_date=:due_date, status='pending'";
        
        $stmt = $this->conn->prepare($query);
        
        $stmt->bindParam(":tenant_id", $this->tenant_id);
        $stmt->bindParam(":unit_id", $this->unit_id);
        $stmt->bindParam(":amount_due", $this->amount_due);
        $stmt->bindParam(":due_date", $this->due_date);
        
        return $stmt->execute();
    }

    public function getByTenant($tenant_id) {
        $query = "SELECT i.*, u.unit_number, p.name as property_name 
                  FROM " . $this->table_name . " i
                  JOIN units u ON i.unit_id = u.id
                  JOIN properties p ON u.property_id = p.id
                  WHERE i.tenant_id = ? 
                  ORDER BY i.due_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $tenant_id);
        $stmt->execute();
        
        return $stmt;
    }

    public function updateStatus($id, $status) {
        $query = "UPDATE " . $this->table_name . " 
                  SET status = :status 
                  WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":status", $status);
        $stmt->bindParam(":id", $id);
        
        return $stmt->execute();
    }
}
?>