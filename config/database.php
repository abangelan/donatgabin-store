<?php
// Database Configuration untuk XAMPP
class Database {
    private $host = 'localhost';
    private $dbname = 'donat_gabin_store';
    private $username = 'root';
    private $password = '';
    private $pdo;

    public function connect() {
        try {
            $this->pdo = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            return $this->pdo;
        } catch (PDOException $e) {
            // Log error instead of showing it to user in production
            error_log("Database connection failed: " . $e->getMessage());
            die("Maaf, terjadi kesalahan koneksi database. Silakan coba beberapa saat lagi.");
        }
    }
}
?>