<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ensure admin access
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$error = '';
$success = '';

try {
    $startOfWeek = date('Y-m-d 00:00:00', strtotime('monday this week'));
    $startOfMonth = date('Y-m-01 00:00:00');
    $startOfYear = date('Y-01-01 00:00:00');

    $weeklyQuery = "SELECT COALESCE(SUM(jumlah_bayar), 0) AS total
                     FROM pembayaran
                     WHERE status_pembayaran = 'lunas' AND tanggal_pembayaran >= :start";
    $stmt = $db->prepare($weeklyQuery);
    $stmt->execute([':start' => $startOfWeek]);
    $weeklyTotal = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt->execute([':start' => $startOfMonth]);
    $monthlyTotal = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    $stmt->execute([':start' => $startOfYear]);
    $yearlyTotal = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Detail transaksi minggu ini
    $weeklyTransactionsQuery = "SELECT p.*, r.tanggal_checkin, r.tanggal_checkout, r.total_harga,
                                        u.nama_lengkap, u.username, u.email,
                                        k.nomor_kamar, k.tipe_kamar
                                 FROM pembayaran p
                                 JOIN reservasi r ON p.reservasi_id = r.id
                                 JOIN users u ON r.user_id = u.id
                                 JOIN kamar k ON r.kamar_id = k.id
                                 WHERE p.status_pembayaran = 'lunas' AND p.tanggal_pembayaran >= :start
                                 ORDER BY p.tanggal_pembayaran DESC";
    $stmt = $db->prepare($weeklyTransactionsQuery);
    $stmt->execute([':start' => $startOfWeek]);
    $weeklyTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Statistik per metode
    $methodQuery = "SELECT metode_pembayaran, COUNT(*) AS total_transaksi,
                            COALESCE(SUM(jumlah_bayar),0) AS total_pendapatan
                     FROM pembayaran
                     WHERE status_pembayaran = 'lunas' AND tanggal_pembayaran >= :start
                     GROUP BY metode_pembayaran";
    $stmt = $db->prepare($methodQuery);
    $stmt->execute([':start' => $startOfMonth]);
    $methodStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Pendapatan per minggu (last 4 weeks)
    $weeklySummaryQuery = "SELECT CONCAT('Minggu ', DATE_FORMAT(tanggal_pembayaran, '%u')) AS label,
                                   YEAR(tanggal_pembayaran) AS tahun,
                                   WEEK(tanggal_pembayaran, 1) AS minggu,
                                   COALESCE(SUM(jumlah_bayar),0) AS total
                            FROM pembayaran
                            WHERE status_pembayaran = 'lunas' AND tanggal_pembayaran >= DATE_SUB(NOW(), INTERVAL 4 WEEK)
                            GROUP BY tahun, minggu
                            ORDER BY tahun DESC, minggu DESC";
    $weeklySummary = $db->query($weeklySummaryQuery)->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error = 'Terjadi kesalahan saat mengambil data laporan: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - Admin Panel</title>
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
            color: #fff;
            background-color: rgba(255,255,255,0.1);
        }
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        .main-content {
            background-color: #f8f9fa;
        }
        .stat-card {
            border: none;
            border-radius: 16px;
            padding: 24px;
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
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
                        <a class="nav-link" href="pembayaran.php">
                            <i class="fas fa-credit-card"></i>Riwayat Pembayaran
                        </a>
                        <a class="nav-link active" href="laporan_keuangan.php">
                            <i class="fas fa-chart-line"></i>Laporan Keuangan
                        </a>
                        <hr class="text-white-50">
                        <a class="nav-link" href="../logout.php">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>

            <div class="col-md-9 col-lg-10 main-content">
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="fw-bold">Laporan Keuangan</h2>
                            <p class="text-muted mb-0">Pantau pendapatan hotel secara berkala</p>
                        </div>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="stat-card" style="background: linear-gradient(45deg, #36d1dc, #5b86e5);">
                                <h6 class="text-uppercase text-white-50">Pendapatan Minggu Ini</h6>
                                <h3 class="fw-bold mb-0">Rp <?php echo number_format($weeklyTotal, 0, ',', '.'); ?></h3>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card" style="background: linear-gradient(45deg, #ff9966, #ff5e62);">
                                <h6 class="text-uppercase text-white-50">Pendapatan Bulan Ini</h6>
                                <h3 class="fw-bold mb-0">Rp <?php echo number_format($monthlyTotal, 0, ',', '.'); ?></h3>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card" style="background: linear-gradient(45deg, #11998e, #38ef7d);">
                                <h6 class="text-uppercase text-white-50">Pendapatan Tahun Ini</h6>
                                <h3 class="fw-bold mb-0">Rp <?php echo number_format($yearlyTotal, 0, ',', '.'); ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-7">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white py-3">
                                    <h5 class="card-title mb-0"><i class="fas fa-money-bill-wave me-2"></i>Transaksi Minggu Ini</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($weeklyTransactions)): ?>
                                        <div class="text-center py-4 text-muted">
                                            <i class="fas fa-receipt fa-2x mb-2"></i>
                                            <p class="mb-0">Belum ada transaksi minggu ini.</p>
                                        </div>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Tanggal</th>
                                                        <th>Pelanggan</th>
                                                        <th>Kamar</th>
                                                        <th class="text-end">Jumlah</th>
                                                        <th>Metode</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($weeklyTransactions as $transaksi): ?>
                                                        <tr>
                                                            <td>
                                                                <strong><?php echo date('d/m/Y', strtotime($transaksi['tanggal_pembayaran'])); ?></strong><br>
                                                                <small class="text-muted"><?php echo date('H:i', strtotime($transaksi['tanggal_pembayaran'])); ?></small>
                                                            </td>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($transaksi['nama_lengkap']); ?></strong><br>
                                                                <small class="text-muted">@<?php echo htmlspecialchars($transaksi['username']); ?></small>
                                                            </td>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($transaksi['tipe_kamar']); ?></strong><br>
                                                                <small class="text-muted">Kamar <?php echo htmlspecialchars($transaksi['nomor_kamar']); ?></small>
                                                            </td>
                                                            <td class="text-end fw-bold text-primary">Rp <?php echo number_format($transaksi['jumlah_bayar'], 0, ',', '.'); ?></td>
                                                            <td>
                                                                <span class="badge bg-secondary text-uppercase"><?php echo str_replace('_', ' ', $transaksi['metode_pembayaran']); ?></span>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="card border-0 shadow-sm mb-4">
                                <div class="card-header bg-white py-3">
                                    <h5 class="card-title mb-0"><i class="fas fa-chart-pie me-2"></i>Performa Metode Pembayaran (Bulan Ini)</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($methodStats)): ?>
                                        <p class="text-muted mb-0">Belum ada transaksi lunas pada bulan ini.</p>
                                    <?php else: ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($methodStats as $metode): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong class="text-capitalize"><?php echo str_replace('_', ' ', $metode['metode_pembayaran']); ?></strong>
                                                        <div class="text-muted small">Transaksi: <?php echo $metode['total_transaksi']; ?></div>
                                                    </div>
                                                    <span class="badge bg-success">Rp <?php echo number_format($metode['total_pendapatan'], 0, ',', '.'); ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-white py-3">
                                    <h5 class="card-title mb-0"><i class="fas fa-calendar-week me-2"></i>Ringkasan 4 Minggu Terakhir</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($weeklySummary)): ?>
                                        <p class="text-muted mb-0">Belum ada transaksi pada periode ini.</p>
                                    <?php else: ?>
                                        <ul class="list-group list-group-flush">
                                            <?php foreach ($weeklySummary as $summary): ?>
                                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                                    <span><?php echo htmlspecialchars($summary['label']) . ' (v.' . $summary['tahun'] . ')'; ?></span>
                                                    <strong>Rp <?php echo number_format($summary['total'], 0, ',', '.'); ?></strong>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
