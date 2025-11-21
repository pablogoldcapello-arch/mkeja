<?php
// src/config/database.php
class Database {
    private $host = "localhost";
    private $db_name = "mkeja";
    private $username = "root";
    private $password = "";

    // ##production
    // private $db_name = "mykejaco_mykeja";
    // private $username = "mykejaco_admin";
    // private $password = ",RQ=}2LPKZ%tGOfk";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }
        return $this->conn;
    }
}
?>