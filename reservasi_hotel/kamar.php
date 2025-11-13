<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Ambil data kamar
$query = "SELECT * FROM kamar ORDER BY tipe_kamar, nomor_kamar";
$stmt = $db->prepare($query);
$stmt->execute();
$kamar_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-5 fw-bold">Daftar Kamar Tersedia</h1>
            <p class="lead text-muted">Pilih kamar yang sesuai dengan kebutuhan dan budget Anda</p>
        </div>
    </div>
    
    <style>
        .kamar-card {
            border: 2px solid #e9ecef !important;
            border-radius: 12px;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .kamar-card:hover {
            border-color: #667eea !important;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.15) !important;
            transform: translateY(-5px);
        }
        .kamar-card .card-img-top {
            border-radius: 10px 10px 0 0;
        }
        .kamar-card .card-body {
            border-top: 1px solid #f0f0f0;
        }
    </style>
    
    <div class="row g-4">
        <?php foreach ($kamar_list as $kamar): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 kamar-card shadow-sm">
                    <?php if (!empty($kamar['gambar_kamar']) && file_exists('uploads/kamar/' . $kamar['gambar_kamar'])): ?>
                        <img src="uploads/kamar/<?php echo htmlspecialchars($kamar['gambar_kamar']); ?>" 
                             class="card-img-top" 
                             alt="Kamar <?php echo htmlspecialchars($kamar['nomor_kamar']); ?>"
                             style="height: 250px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-primary bg-gradient text-white d-flex align-items-center justify-content-center" style="height: 250px;">
                            <i class="fas fa-bed fa-4x"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body p-4">
                        <div class="text-center mb-3">
                            <h5 class="card-title fw-bold"><?php echo htmlspecialchars($kamar['tipe_kamar']); ?></h5>
                            <h6 class="text-primary">Kamar <?php echo htmlspecialchars($kamar['nomor_kamar']); ?></h6>
                        </div>
                        
                        <div class="mb-3">
                            <p class="card-text text-muted"><?php echo htmlspecialchars($kamar['deskripsi']); ?></p>
                        </div>
                        
                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <small class="text-muted">Kapasitas</small>
                                <div class="fw-bold"><?php echo $kamar['kapasitas']; ?> Orang</div>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Status</small>
                                <div>
                                    <?php if ($kamar['status'] == 'tersedia'): ?>
                                        <span class="badge bg-success">Tersedia</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Tidak Tersedia</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center mb-3">
                            <h4 class="text-primary fw-bold">Rp <?php echo number_format($kamar['harga_per_malam'], 0, ',', '.'); ?></h4>
                            <small class="text-muted">per malam</small>
                        </div>
                        
                        <?php if ($kamar['status'] == 'tersedia' && $auth->isLoggedIn()): ?>
                            <div class="d-grid">
                                <a href="reservasi.php?kamar_id=<?php echo $kamar['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-calendar-plus me-2"></i>Reservasi Sekarang
                                </a>
                            </div>
                        <?php elseif ($kamar['status'] == 'tersedia' && !$auth->isLoggedIn()): ?>
                            <div class="d-grid">
                                <a href="login.php" class="btn btn-outline-primary">
                                    <i class="fas fa-sign-in-alt me-2"></i>Reservasi Sekarang
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="d-grid">
                                <button class="btn btn-secondary" disabled>
                                    <i class="fas fa-times me-2"></i>Tidak Tersedia
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (empty($kamar_list)): ?>
        <div class="text-center py-5">
            <i class="fas fa-bed fa-3x text-muted mb-3"></i>
            <h5 class="text-muted">Belum ada kamar yang tersedia</h5>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
