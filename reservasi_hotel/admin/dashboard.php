<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Cek login dan role admin
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../login.php");
    exit();
}

// Ambil statistik
$stats = [];

// Total kamar
$query = "SELECT COUNT(*) as total FROM kamar";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_kamar'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Kamar tersedia
$query = "SELECT COUNT(*) as total FROM kamar WHERE status = 'tersedia'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['kamar_tersedia'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total pelanggan
$query = "SELECT COUNT(*) as total FROM users WHERE role = 'pelanggan'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_pelanggan'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total reservasi
$query = "SELECT COUNT(*) as total FROM reservasi";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_reservasi'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Reservasi pending
$query = "SELECT COUNT(*) as total FROM reservasi WHERE status = 'pending'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['reservasi_pending'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total pendapatan
$query = "SELECT SUM(total_harga) as total FROM reservasi WHERE status = 'selesai'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_pendapatan'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Pembayaran pending
$query = "SELECT COUNT(*) as total FROM pembayaran WHERE status_pembayaran = 'pending'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['pembayaran_pending'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Reservasi hari ini
$query = "SELECT COUNT(*) as total FROM reservasi WHERE DATE(created_at) = CURDATE()";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['reservasi_hari_ini'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Reservasi terbaru
$query = "SELECT r.*, u.nama_lengkap, k.nomor_kamar, k.tipe_kamar 
          FROM reservasi r 
          JOIN users u ON r.user_id = u.id 
          JOIN kamar k ON r.kamar_id = k.id 
          ORDER BY r.created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$reservasi_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 4px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            background-color: #f8f9fa;
        }
        .alert-auto-hide {
            animation: fadeOut 0.5s ease-out forwards;
        }
        @keyframes fadeOut {
            from {
                opacity: 1;
                transform: translateY(0);
            }
            to {
                opacity: 0;
                transform: translateY(-10px);
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 px-0">
                <div class="sidebar p-3">
                    <div class="text-center mb-4">
                        <h4 class="text-white fw-bold">
                            <i class="fas fa-hotel me-2"></i>Admin Panel
                        </h4>
                    </div>
                    
                    <nav class="nav flex-column">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>Dashboard
                        </a>
                        <a class="nav-link" href="kamar.php">
                            <i class="fas fa-bed"></i>Kelola Kamar
                        </a>
                        <a class="nav-link" href="pelanggan.php">
                            <i class="fas fa-users"></i>Kelola Pelanggan
                        </a>
                        <a class="nav-link" href="reservasi.php">
                            <i class="fas fa-calendar-check"></i>Kelola Reservasi
                        </a>
                        <a class="nav-link" href="pembayaran.php">
                            <i class="fas fa-credit-card"></i>Kelola Pembayaran
                        </a>
                        <a class="nav-link" href="laporan_keuangan.php">
                            <i class="fas fa-chart-line"></i>Laporan Keuangan
                        </a>
                        <hr class="text-white-50">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <div class="p-4">
                    <!-- Header -->
                    <div class="mb-4">
                        <h2 class="fw-bold">Dashboard</h2>
                        <p class="text-muted">Selamat datang, <strong><?php echo $_SESSION['nama_lengkap']; ?></strong>!</p>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row g-4 mb-4">
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-bed fa-2x text-primary mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['total_kamar']; ?></h4>
                                    <p class="text-muted mb-0">Total Kamar</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['kamar_tersedia']; ?></h4>
                                    <p class="text-muted mb-0">Kamar Tersedia</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-users fa-2x text-info mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['total_pelanggan']; ?></h4>
                                    <p class="text-muted mb-0">Total Pelanggan</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-calendar-check fa-2x text-warning mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['total_reservasi']; ?></h4>
                                    <p class="text-muted mb-0">Total Reservasi</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['reservasi_pending']; ?></h4>
                                    <p class="text-muted mb-0">Reservasi Pending</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-credit-card fa-2x text-danger mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['pembayaran_pending']; ?></h4>
                                    <p class="text-muted mb-0">Pembayaran Pending</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-calendar-day fa-2x text-primary mb-2"></i>
                                    <h4 class="fw-bold"><?php echo $stats['reservasi_hari_ini']; ?></h4>
                                    <p class="text-muted mb-0">Reservasi Hari Ini</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6 col-lg-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                    <h4 class="fw-bold">Rp <?php echo number_format($stats['total_pendapatan'], 0, ',', '.'); ?></h4>
                                    <p class="text-muted mb-0">Total Pendapatan</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Recent Reservations -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-4">
                                <i class="fas fa-list me-2"></i>Reservasi Terbaru
                            </h5>
                            
                            <?php if (empty($reservasi_terbaru)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-2x text-muted mb-3"></i>
                                    <p class="text-muted">Belum ada reservasi</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Pelanggan</th>
                                                <th>Kamar</th>
                                                <th>Check-in</th>
                                                <th>Check-out</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Tanggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($reservasi_terbaru as $reservasi): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($reservasi['nama_lengkap']); ?></strong>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($reservasi['tipe_kamar']); ?> - 
                                                        <?php echo htmlspecialchars($reservasi['nomor_kamar']); ?>
                                                    </td>
                                                    <td><?php echo date('d/m/Y', strtotime($reservasi['tanggal_checkin'])); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($reservasi['tanggal_checkout'])); ?></td>
                                                    <td>
                                                        <strong class="text-primary">
                                                            Rp <?php echo number_format($reservasi['total_harga'], 0, ',', '.'); ?>
                                                        </strong>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $status_class = '';
                                                        $status_text = '';
                                                        switch($reservasi['status']) {
                                                            case 'pending':
                                                                $status_class = 'bg-warning';
                                                                $status_text = 'Menunggu';
                                                                break;
                                                            case 'dikonfirmasi':
                                                                $status_class = 'bg-info';
                                                                $status_text = 'Dikonfirmasi';
                                                                break;
                                                            case 'selesai':
                                                                $status_class = 'bg-success';
                                                                $status_text = 'Selesai';
                                                                break;
                                                            case 'dibatalkan':
                                                                $status_class = 'bg-danger';
                                                                $status_text = 'Dibatalkan';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                    </td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($reservasi['created_at'])); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.classList.add('alert-auto-hide');
                    setTimeout(function() {
                        if (alert.parentNode) {
                            alert.remove();
                        }
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>
