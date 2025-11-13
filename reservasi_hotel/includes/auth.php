<?php
session_start();

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function login($username, $password) {
        $query = "SELECT * FROM users WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            // Plain text password comparison (no hashing)
            if($password === $user['password']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                return true;
            }
        }
        return false;
    }
    
    public function register($username, $password, $nama_lengkap, $email, $no_telp, $alamat) {
        // Store password as-is (no hashing)
        $query = "INSERT INTO users (username, password, nama_lengkap, email, no_telp, alamat, role) 
                  VALUES (:username, :password, :nama_lengkap, :email, :no_telp, :alamat, 'pelanggan')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":username", $username);
        $stmt->bindParam(":password", $password);
        $stmt->bindParam(":nama_lengkap", $nama_lengkap);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":no_telp", $no_telp);
        $stmt->bindParam(":alamat", $alamat);
        
        return $stmt->execute();
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
    }
    
    public function isPelanggan() {
        return isset($_SESSION['role']) && $_SESSION['role'] == 'pelanggan';
    }
    
    public function logout() {
        session_destroy();
        header("Location: index.php");
        exit();
    }
    
    public function getCurrentUser() {
        if($this->isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'nama_lengkap' => $_SESSION['nama_lengkap'],
                'role' => $_SESSION['role']
            ];
        }
        return null;
    }
}
?>
