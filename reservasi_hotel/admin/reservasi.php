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

$error = '';
$success = '';

// Proses update status reservasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $reservasi_id = $_POST['reservasi_id'] ?? '';
    $new_status = $_POST['new_status'] ?? '';
    
    if (!empty($reservasi_id) && !empty($new_status)) {
        try {
            // Mulai transaksi
            $db->beginTransaction();
            
            $query = "UPDATE reservasi SET status = :status WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":status", $new_status);
            $stmt->bindParam(":id", $reservasi_id);
            
            if ($stmt->execute()) {
                // Update status kamar jika reservasi dikonfirmasi atau dibatalkan
                if ($new_status == 'dikonfirmasi' || $new_status == 'dibatalkan') {
                    $kamar_status = ($new_status == 'dikonfirmasi') ? 'tidak_tersedia' : 'tersedia';
                    
                    $query = "UPDATE kamar k 
                              INNER JOIN reservasi r ON k.id = r.kamar_id 
                              SET k.status = :status 
                              WHERE r.id = :reservasi_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":status", $kamar_status);
                    $stmt->bindParam(":reservasi_id", $reservasi_id);
                    $stmt->execute();
                }
                
                // Update status pembayaran jika reservasi dibatalkan
                if ($new_status == 'dibatalkan') {
                    $pembayaran_query = "UPDATE pembayaran 
                                        SET status_pembayaran = 'gagal' 
                                        WHERE reservasi_id = :reservasi_id 
                                        AND status_pembayaran = 'lunas'";
                    $pembayaran_stmt = $db->prepare($pembayaran_query);
                    $pembayaran_stmt->bindParam(":reservasi_id", $reservasi_id);
                    $pembayaran_stmt->execute();
                }
                
                // Commit transaksi
                $db->commit();
                
                // Redirect untuk refresh data
                header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
                exit();
            } else {
                $db->rollBack();
                $error = 'Gagal mengupdate status reservasi!';
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

// Check for success message
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success = 'Status reservasi berhasil diupdate!';
}

// Ambil data reservasi dengan pembayaran terbaru
$query = "SELECT r.*, u.nama_lengkap, u.username, u.email, u.no_telp, 
          k.nomor_kamar, k.tipe_kamar, k.harga_per_malam,
          p.status_pembayaran, p.jumlah_bayar
          FROM reservasi r 
          JOIN users u ON r.user_id = u.id 
          JOIN kamar k ON r.kamar_id = k.id 
          LEFT JOIN (
              SELECT p1.reservasi_id, p1.status_pembayaran, p1.jumlah_bayar
              FROM pembayaran p1
              INNER JOIN (
                  SELECT reservasi_id, MAX(created_at) as max_created_at
                  FROM pembayaran
                  GROUP BY reservasi_id
              ) p2 ON p1.reservasi_id = p2.reservasi_id AND p1.created_at = p2.max_created_at
          ) p ON r.id = p.reservasi_id
          ORDER BY r.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$reservasi_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Reservasi - Admin Panel</title>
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
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i>Dashboard
                        </a>
                        <a class="nav-link" href="kamar.php">
                            <i class="fas fa-bed"></i>Kelola Kamar
                        </a>
                        <a class="nav-link" href="pelanggan.php">
                            <i class="fas fa-users"></i>Kelola Pelanggan
                        </a>
                        <a class="nav-link active" href="reservasi.php">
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
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="fw-bold">Kelola Reservasi</h2>
                            <p class="text-muted">Manajemen Reservasi Kamar Hotel</p>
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
                    
                    <!-- Tabel Reservasi -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Pelanggan</th>
                                            <th>Kamar</th>
                                            <th>Check-in</th>
                                            <th>Check-out</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Pembayaran</th>
                                            <th>Tanggal</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($reservasi_list as $reservasi): ?>
                                            <tr>
                                                <td><?php echo $no++; ?></td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($reservasi['nama_lengkap']); ?></strong><br>
                                                        <small class="text-muted">@<?php echo htmlspecialchars($reservasi['username']); ?></small><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($reservasi['email']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($reservasi['tipe_kamar']); ?></strong><br>
                                                        <small class="text-muted">Kamar <?php echo htmlspecialchars($reservasi['nomor_kamar']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo date('d/m/Y', strtotime($reservasi['tanggal_checkin'])); ?></strong><br>
                                                        <small class="text-muted"><?php echo $reservasi['jumlah_malam']; ?> malam</small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <strong><?php echo date('d/m/Y', strtotime($reservasi['tanggal_checkout'])); ?></strong>
                                                </td>
                                                <td>
                                                    <strong class="text-primary">Rp <?php echo number_format($reservasi['total_harga'], 0, ',', '.'); ?></strong>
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
                                                <td>
                                                    <?php if ($reservasi['status_pembayaran']): ?>
                                                        <?php
                                                        $payment_status_class = '';
                                                        $payment_status_text = '';
                                                        switch($reservasi['status_pembayaran']) {
                                                            case 'pending':
                                                                $payment_status_class = 'bg-warning';
                                                                $payment_status_text = 'Menunggu';
                                                                break;
                                                            case 'lunas':
                                                                $payment_status_class = 'bg-success';
                                                                $payment_status_text = 'Lunas';
                                                                break;
                                                            case 'gagal':
                                                                $payment_status_class = 'bg-danger';
                                                                $payment_status_text = 'Gagal';
                                                                break;
                                                        }
                                                        ?>
                                                        <span class="badge <?php echo $payment_status_class; ?>"><?php echo $payment_status_text; ?></span>
                                                        <?php if ($reservasi['jumlah_bayar']): ?>
                                                            <br><small class="text-muted">Rp <?php echo number_format($reservasi['jumlah_bayar'], 0, ',', '.'); ?></small>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Belum Bayar</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($reservasi['created_at'])); ?></td>
                                                <td>
                                                    <?php if ($reservasi['status'] == 'pending'): ?>
                                                        <div class="btn-group-vertical btn-group-sm">
                                                            <button class="btn btn-outline-success mb-1" 
                                                                    onclick="updateStatus(<?php echo $reservasi['id']; ?>, 'dikonfirmasi')">
                                                                <i class="fas fa-check"></i> Konfirmasi
                                                            </button>
                                                            <button class="btn btn-outline-danger" 
                                                                    onclick="updateStatus(<?php echo $reservasi['id']; ?>, 'dibatalkan')">
                                                                <i class="fas fa-times"></i> Tolak
                                                            </button>
                                                        </div>
                                                    <?php elseif ($reservasi['status'] == 'dikonfirmasi'): ?>
                                                        <button class="btn btn-outline-success btn-sm" 
                                                                onclick="updateStatus(<?php echo $reservasi['id']; ?>, 'selesai')">
                                                            <i class="fas fa-check-double"></i> Selesai
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <?php if (empty($reservasi_list)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-2x text-muted mb-3"></i>
                                    <h5 class="text-muted">Belum ada data reservasi</h5>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Statistik -->
                    <div class="row mt-4">
                        <div class="col-md-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-calendar-check fa-2x text-primary mb-2"></i>
                                    <h4 class="fw-bold"><?php echo count($reservasi_list); ?></h4>
                                    <p class="text-muted mb-0">Total Reservasi</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                    <h4 class="fw-bold">
                                        <?php 
                                        $count = 0;
                                        foreach ($reservasi_list as $reservasi) {
                                            if ($reservasi['status'] == 'pending') {
                                                $count++;
                                            }
                                        }
                                        echo $count;
                                        ?>
                                    </h4>
                                    <p class="text-muted mb-0">Menunggu Konfirmasi</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                                    <h4 class="fw-bold">
                                        <?php 
                                        $count = 0;
                                        foreach ($reservasi_list as $reservasi) {
                                            if ($reservasi['status'] == 'selesai') {
                                                $count++;
                                            }
                                        }
                                        echo $count;
                                        ?>
                                    </h4>
                                    <p class="text-muted mb-0">Selesai</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateStatus(reservasiId, newStatus) {
            let statusText = '';
            switch(newStatus) {
                case 'dikonfirmasi':
                    statusText = 'mengkonfirmasi';
                    break;
                case 'dibatalkan':
                    statusText = 'menolak';
                    break;
                case 'selesai':
                    statusText = 'menyelesaikan';
                    break;
            }
            
            if (confirm('Apakah Anda yakin ingin ' + statusText + ' reservasi ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="reservasi_id" value="${reservasiId}">
                    <input type="hidden" name="new_status" value="${newStatus}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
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
