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

// Proses update status pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $pembayaran_id = $_POST['pembayaran_id'] ?? '';
    $new_status = $_POST['new_status'] ?? '';
    
    if (!empty($pembayaran_id) && !empty($new_status)) {
        try {
            $query = "UPDATE pembayaran SET status_pembayaran = :status, tanggal_pembayaran = NOW() WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":status", $new_status);
            $stmt->bindParam(":id", $pembayaran_id);
            
            if ($stmt->execute()) {
                // Update status reservasi jika pembayaran lunas
                if ($new_status == 'lunas') {
                    $query = "UPDATE reservasi r 
                              JOIN pembayaran p ON r.id = p.reservasi_id 
                              SET r.status = 'dikonfirmasi' 
                              WHERE p.id = :pembayaran_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(":pembayaran_id", $pembayaran_id);
                    $stmt->execute();
                }
                
                $success = 'Status pembayaran berhasil diupdate!';
            } else {
                $error = 'Gagal mengupdate status pembayaran!';
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

// Ambil data pembayaran
$query = "SELECT p.*, r.tanggal_checkin, r.tanggal_checkout, r.total_harga, r.status as status_reservasi,
          u.nama_lengkap, u.username, u.email,
          k.nomor_kamar, k.tipe_kamar
          FROM pembayaran p 
          JOIN reservasi r ON p.reservasi_id = r.id 
          JOIN users u ON r.user_id = u.id 
          JOIN kamar k ON r.kamar_id = k.id 
          ORDER BY p.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute();
$pembayaran_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembayaran - Admin Panel</title>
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
        .table th {
            font-weight: 600;
            font-size: 0.9rem;
            border-bottom: 2px solid #dee2e6;
        }
        .table td {
            font-size: 0.9rem;
            vertical-align: middle;
        }
        .badge {
            font-size: 0.75rem;
        }
        .btn-group-vertical .btn {
            font-size: 0.8rem;
            padding: 0.25rem 0.5rem;
        }
        .modal-body img {
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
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
        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.8rem;
            }
            .btn-group-vertical .btn {
                font-size: 0.7rem;
                padding: 0.2rem 0.4rem;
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
                        <a class="nav-link" href="reservasi.php">
                            <i class="fas fa-calendar-check"></i>Kelola Reservasi
                        </a>
                        <a class="nav-link active" href="pembayaran.php">
                            <i class="fas fa-credit-card"></i>Riwayat Pembayaran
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
                            <h2 class="fw-bold">Riwayat Pembayaran</h2>
                            <p class="text-muted">Riwayat Pembayaran Kamar Hotel</p>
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
                    
                    <!-- Tabel Pembayaran -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="5%" class="text-center">ID</th>
                                            <th width="15%">Pelanggan</th>
                                            <th width="12%">Kamar</th>
                                            <th width="8%" class="text-center">Check-in</th>
                                            <th width="8%" class="text-center">Check-out</th>
                                            <th width="10%" class="text-end">Harga</th>
                                            <th width="10%" class="text-end">Bayar</th>
                                            <th width="8%" class="text-center">Metode</th>
                                            <th width="12%" class="text-center">Bukti Pembayaran</th>
                                            <th width="8%" class="text-center">Status</th>
                                            <th width="10%" class="text-center">Tanggal</th>
                                            <th width="8%" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($pembayaran_list as $pembayaran): ?>
                                            <tr>
                                                <td class="text-center">
                                                    <span class="badge bg-secondary"><?php echo $no++; ?></span>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong class="text-dark"><?php echo htmlspecialchars($pembayaran['nama_lengkap']); ?></strong><br>
                                                        <small class="text-muted">@<?php echo htmlspecialchars($pembayaran['username']); ?></small><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($pembayaran['email']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong class="text-primary"><?php echo htmlspecialchars($pembayaran['tipe_kamar']); ?></strong><br>
                                                        <small class="text-muted">Kamar <?php echo htmlspecialchars($pembayaran['nomor_kamar']); ?></small>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <div>
                                                        <strong><?php echo date('d/m/Y', strtotime($pembayaran['tanggal_checkin'])); ?></strong>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <strong><?php echo date('d/m/Y', strtotime($pembayaran['tanggal_checkout'])); ?></strong>
                                                </td>
                                                <td class="text-end">
                                                    <strong class="text-primary"> <?php echo number_format($pembayaran['total_harga'], 0, ',', '.'); ?></strong>
                                                </td>
                                                <td class="text-end">
                                                    <strong class="text-success"> <?php echo number_format($pembayaran['jumlah_bayar'], 0, ',', '.'); ?></strong>
                                                </td>
                                                <td class="text-center">
                                                    <?php
                                                    $metode_class = '';
                                                    $metode_text = '';
                                                    switch($pembayaran['metode_pembayaran']) {
                                                        case 'tunai':
                                                            $metode_class = 'bg-success';
                                                            $metode_text = 'Tunai';
                                                            break;
                                                        case 'transfer_bank':
                                                            $metode_class = 'bg-primary';
                                                            $metode_text = 'Transfer Bank';
                                                            break;
                                                        case 'kartu_kredit':
                                                            $metode_class = 'bg-info';
                                                            $metode_text = 'Kartu Kredit';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $metode_class; ?>"><?php echo $metode_text; ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($pembayaran['metode_pembayaran'] == 'transfer_bank' && $pembayaran['bukti_pembayaran']): ?>
                                                        <div class="d-flex flex-column align-items-center">
                                                            <button class="btn btn-outline-primary btn-sm mb-1" 
                                                                    data-bs-toggle="modal" 
                                                                    data-bs-target="#buktiModal" 
                                                                    onclick="showBuktiPembayaran('<?php echo htmlspecialchars($pembayaran['bukti_pembayaran']); ?>', '<?php echo htmlspecialchars($pembayaran['nama_lengkap']); ?>')">
                                                                <i class="fas fa-image me-1"></i>Lihat Bukti
                                                            </button>
                                                            <small class="text-muted text-center">
                                                                <?php echo htmlspecialchars($pembayaran['bukti_pembayaran']); ?>
                                                            </small>
                                                        </div>
                                                    <?php elseif ($pembayaran['metode_pembayaran'] == 'kartu_kredit'): ?>
                                                        <div class="text-center">
                                                            <i class="fas fa-credit-card text-info fa-lg mb-1"></i>
                                                            <br><small class="text-muted">Kartu Kredit</small>
                                                        </div>
                                                    <?php elseif ($pembayaran['metode_pembayaran'] == 'tunai'): ?>
                                                        <div class="text-center">
                                                            <i class="fas fa-money-bill-wave text-success fa-lg mb-1"></i>
                                                            <br><small class="text-muted">Pembayaran Tunai</small>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="text-center">
                                                            <small class="text-muted">-</small>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php
                                                    $status_class = '';
                                                    $status_text = '';
                                                    switch($pembayaran['status_pembayaran']) {
                                                        case 'pending':
                                                            $status_class = 'bg-warning';
                                                            $status_text = 'Menunggu';
                                                            break;
                                                        case 'lunas':
                                                            $status_class = 'bg-success';
                                                            $status_text = 'Lunas';
                                                            break;
                                                        case 'gagal':
                                                            $status_class = 'bg-danger';
                                                            $status_text = 'Gagal';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <small class="text-muted">
                                                        <?php echo date('d/m/Y', strtotime($pembayaran['created_at'])); ?><br>
                                                        <?php echo date('H:i', strtotime($pembayaran['created_at'])); ?>
                                                    </small>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($pembayaran['status_pembayaran'] == 'pending'): ?>
                                                        <div class="btn-group-vertical btn-group-sm">
                                                            <button class="btn btn-outline-success mb-1" 
                                                                    onclick="updatePaymentStatus(<?php echo $pembayaran['id']; ?>, 'lunas')">
                                                                <i class="fas fa-check"></i> Verifikasi
                                                            </button>
                                                            <button class="btn btn-outline-danger" 
                                                                    onclick="updatePaymentStatus(<?php echo $pembayaran['id']; ?>, 'gagal')">
                                                                <i class="fas fa-times"></i> Tolak
                                                            </button>
                                                        </div>
                                                    <?php elseif ($pembayaran['status_pembayaran'] == 'lunas'): ?>
                                                        <span class="text-success">
                                                            <i class="fas fa-check-circle"></i> Terverifikasi
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <?php if (empty($pembayaran_list)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-credit-card fa-2x text-muted mb-3"></i>
                                    <h5 class="text-muted">Belum ada data pembayaran</h5>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Statistik -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-credit-card fa-2x text-primary mb-2"></i>
                                    <h4 class="fw-bold"><?php echo count($pembayaran_list); ?></h4>
                                    <p class="text-muted mb-0">Total Pembayaran</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-body text-center">
                                    <i class="fas fa-money-bill-wave fa-2x text-info mb-2"></i>
                                    <h4 class="fw-bold">
                                        Rp <?php 
                                        $total = 0;
                                        foreach ($pembayaran_list as $pembayaran) {
                                            if ($pembayaran['status_pembayaran'] == 'lunas') {
                                                $total += $pembayaran['jumlah_bayar'];
                                            }
                                        }
                                        echo number_format($total, 0, ',', '.');
                                        ?>
                                    </h4>
                                    <p class="text-muted mb-0">Total Pendapatan</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk melihat bukti pembayaran -->
    <div class="modal fade" id="buktiModal" tabindex="-1" aria-labelledby="buktiModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="buktiModalLabel">
                        <i class="fas fa-image me-2"></i>Bukti Pembayaran
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="buktiImageContainer">
                        <img id="buktiImage" src="" alt="Bukti Pembayaran" class="img-fluid rounded shadow" style="max-height: 500px;">
                    </div>
                    <div class="mt-3">
                        <p class="text-muted mb-0">
                            <strong>Pelanggan :</strong> <span id="pelangganName"></span>
                        </p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Tutup
                    </button>
                    <a id="downloadBukti" href="" class="btn btn-primary" download>
                        <i class="fas fa-download me-1"></i>Download
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updatePaymentStatus(pembayaranId, newStatus) {
            let statusText = '';
            switch(newStatus) {
                case 'lunas':
                    statusText = 'memverifikasi';
                    break;
                case 'gagal':
                    statusText = 'menolak';
                    break;
            }
            
            if (confirm('Apakah Anda yakin ingin ' + statusText + ' pembayaran ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="pembayaran_id" value="${pembayaranId}">
                    <input type="hidden" name="new_status" value="${newStatus}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function showBuktiPembayaran(buktiFile, pelangganName) {
            const imagePath = '../uploads/bukti_transfer/' + buktiFile;
            const imageElement = document.getElementById('buktiImage');
            const pelangganElement = document.getElementById('pelangganName');
            const downloadLink = document.getElementById('downloadBukti');
            
            // Set image source
            imageElement.src = imagePath;
            imageElement.alt = 'Bukti Pembayaran - ' + pelangganName;
            
            // Set customer name
            pelangganElement.textContent = pelangganName;
            
            // Set download link
            downloadLink.href = imagePath;
            downloadLink.download = buktiFile;
            
            // Handle image load error
            imageElement.onerror = function() {
                document.getElementById('buktiImageContainer').innerHTML = 
                    '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle me-2"></i>Gambar tidak dapat dimuat</div>';
            };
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
