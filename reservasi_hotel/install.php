<?php
session_start();

// Cek apakah sudah terinstall
if (file_exists('config/database.php') && file_exists('config/installed.txt')) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';
$step = $_GET['step'] ?? 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if ($step == 1) {
        // Step 1: Database configuration
        $host = $_POST['host'] ?? 'localhost';
        $dbname = $_POST['dbname'] ?? 'reservasi_hotel';
        $username = $_POST['username'] ?? 'root';
        $password = $_POST['password'] ?? '';
        
        try {
            $pdo = new PDO("mysql:host=$host", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Buat database jika belum ada
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
            $pdo->exec("USE `$dbname`");
            
            // Simpan konfigurasi
            $_SESSION['db_config'] = [
                'host' => $host,
                'dbname' => $dbname,
                'username' => $username,
                'password' => $password
            ];
            
            header("Location: install.php?step=2");
            exit();
            
        } catch (PDOException $e) {
            $error = 'Koneksi database gagal: ' . $e->getMessage();
        }
    } elseif ($step == 2) {
        // Step 2: Create database structure
        try {
            $config = $_SESSION['db_config'];
            $pdo = new PDO("mysql:host={$config['host']};dbname={$config['dbname']}", 
                          $config['username'], $config['password']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Baca dan jalankan SQL
            $sql = file_get_contents('database.sql');
            $pdo->exec($sql);
            
            // Buat file konfigurasi
            $config_content = "<?php
class Database {
    private \$host = '{$config['host']}';
    private \$db_name = '{$config['dbname']}';
    private \$username = '{$config['username']}';
    private \$password = '{$config['password']}';
    public \$conn;

    public function getConnection() {
        \$this->conn = null;

        try {
            \$this->conn = new PDO(\"mysql:host=\" . \$this->host . \";dbname=\" . \$this->db_name, \$this->username, \$this->password);
            \$this->conn->exec(\"set names utf8\");
            \$this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException \$exception) {
            echo \"Connection error: \" . \$exception->getMessage();
        }

        return \$this->conn;
    }
}
?>";
            
            // Buat direktori config jika belum ada
            if (!is_dir('config')) {
                mkdir('config', 0755, true);
            }
            
            file_put_contents('config/database.php', $config_content);
            
            // Buat file installed
            file_put_contents('config/installed.txt', date('Y-m-d H:i:s'));
            
            $success = 'Instalasi berhasil! Sistem siap digunakan.';
            $step = 3;
            
        } catch (Exception $e) {
            $error = 'Gagal membuat struktur database: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalasi Sistem Reservasi Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .install-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 30px;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
            color: white;
        }
        .step.active {
            background-color: #007bff;
        }
        .step.completed {
            background-color: #28a745;
        }
        .step.pending {
            background-color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="install-card p-5">
                    <div class="text-center mb-4">
                        <i class="fas fa-hotel fa-3x text-primary mb-3"></i>
                        <h2 class="fw-bold">Instalasi Sistem</h2>
                        <p class="text-muted">Sistem Informasi Reservasi Kamar Hotel</p>
                    </div>
                    
                    <!-- Step Indicator -->
                    <div class="step-indicator">
                        <div class="step <?php echo $step >= 1 ? 'active' : 'pending'; ?>">
                            <?php echo $step > 1 ? '<i class="fas fa-check"></i>' : '1'; ?>
                        </div>
                        <div class="step <?php echo $step >= 2 ? 'active' : 'pending'; ?>">
                            <?php echo $step > 2 ? '<i class="fas fa-check"></i>' : '2'; ?>
                        </div>
                        <div class="step <?php echo $step >= 3 ? 'active' : 'pending'; ?>">
                            <?php echo $step > 3 ? '<i class="fas fa-check"></i>' : '3'; ?>
                        </div>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($step == 1): ?>
                        <!-- Step 1: Database Configuration -->
                        <form method="POST" action="">
                            <h5 class="mb-3">Konfigurasi Database</h5>
                            
                            <div class="mb-3">
                                <label for="host" class="form-label">Host Database</label>
                                <input type="text" class="form-control" id="host" name="host" 
                                       value="localhost" required>
                                <small class="text-muted">Biasanya 'localhost' untuk XAMPP</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="dbname" class="form-label">Nama Database</label>
                                <input type="text" class="form-control" id="dbname" name="dbname" 
                                       value="reservasi_hotel" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="username" class="form-label">Username Database</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="root" required>
                                <small class="text-muted">Biasanya 'root' untuk XAMPP</small>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label">Password Database</label>
                                <input type="password" class="form-control" id="password" name="password">
                                <small class="text-muted">Kosongkan jika tidak ada password</small>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-arrow-right me-2"></i>Lanjutkan
                                </button>
                            </div>
                        </form>
                        
                    <?php elseif ($step == 2): ?>
                        <!-- Step 2: Creating Database -->
                        <div class="text-center">
                            <h5 class="mb-3">Membuat Database</h5>
                            <div class="mb-4">
                                <i class="fas fa-spinner fa-spin fa-2x text-primary mb-3"></i>
                                <p>Sedang membuat struktur database...</p>
                            </div>
                            
                            <form method="POST" action="">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-database me-2"></i>Buat Database
                                </button>
                            </form>
                        </div>
                        
                    <?php elseif ($step == 3): ?>
                        <!-- Step 3: Installation Complete -->
                        <div class="text-center">
                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                            <h5 class="text-success mb-3">Instalasi Berhasil!</h5>
                            <p class="text-muted mb-4">Sistem reservasi hotel telah berhasil diinstal dan siap digunakan.</p>
                            
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle me-2"></i>Informasi Login Admin</h6>
                                <p class="mb-0">
                                    <strong>Username:</strong> admin<br>
                                    <strong>Password:</strong> password
                                </p>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="index.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-home me-2"></i>Buka Website
                                </a>
                                <a href="admin/dashboard.php" class="btn btn-outline-primary">
                                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard Admin
                                </a>
                            </div>
                            
                            <div class="mt-4">
                                <small class="text-muted">
                                    <i class="fas fa-shield-alt me-1"></i>
                                    Untuk keamanan, hapus file install.php setelah selesai
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
