<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>


<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
?>

<?php include 'includes/header.php'; ?>

<!-- Welcome Message Section -->
<?php if(isset($_SESSION['welcome_message'])): ?>
    <div class="container mt-3">
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle fa-2x text-success me-3"></i>
                <div>
                    <h5 class="alert-heading mb-1"><?php echo $_SESSION['welcome_message']; ?></h5>
                    <p class="mb-0">
                        <strong>Role:</strong> 
                        <span class="badge <?php echo ($_SESSION['role'] == 'admin') ? 'bg-danger' : 'bg-primary'; ?> ms-2">
                            <?php echo ($_SESSION['role'] == 'admin') ? 'ADMINISTRATOR' : 'PELANGGAN'; ?>
                        </span>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                            - Akses penuh ke semua fitur admin
                        <?php else: ?>
                            - Akses ke fitur reservasi dan pembayaran
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
    <?php unset($_SESSION['welcome_message']); // Clear the message after displaying ?>
<?php endif; ?>

<!-- Hero Section -->
<section class="hero-section text-center">
    <div class="container">
        <h1 class="display-4 fw-bold mb-4">Selamat Datang Di Hotel Reservasi</h1>
        <p class="lead mb-4">Nikmati pengalaman menginap yang nyaman dan pelayanan terbaik dengan sistem reservasi online yang mudah dan aman.</p>
        <?php if(!$auth->isLoggedIn()): ?>
            <div class="d-flex justify-content-center gap-3">
                <a href="register.php" class="btn btn-light btn-lg px-4">Daftar Sekarang</a>
                <a href="login.php" class="btn btn-outline-light btn-lg px-4">Login</a>
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-center gap-3">
                <a href="kamar.php" class="btn btn-light btn-lg px-4">Lihat Kamar</a>
                <a href="reservasi.php" class="btn btn-outline-light btn-lg px-4">Buat Reservasi</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Fitur Section -->
<section class="py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-12">
                <h2 class="fw-bold">Mengapa Memilih Kami?</h2>
                <p class="text-muted">Fitur unggulan yang membuat pengalaman menginap Anda lebih menyenangkan</p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm card-hover">
                    <div class="card-body text-center p-4">
                        <div class="bg-primary bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-calendar-check fa-2x"></i>
                        </div>
                        <h5 class="card-title">Reservasi Online</h5>
                        <p class="card-text text-muted">Reservasi kamar dengan mudah melalui sistem online 24/7 tanpa perlu datang ke hotel.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm card-hover">
                    <div class="card-body text-center p-4">
                        <div class="bg-success bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-credit-card fa-2x"></i>
                        </div>
                        <h5 class="card-title">Pembayaran Aman</h5>
                        <p class="card-text text-muted">Sistem pembayaran yang aman dan terpercaya dengan berbagai metode pembayaran.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm card-hover">
                    <div class="card-body text-center p-4">
                        <div class="bg-info bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-headset fa-2x"></i>
                        </div>
                        <h5 class="card-title">Customer Service 24/7</h5>
                        <p class="card-text text-muted">Layanan pelanggan yang siap membantu Anda kapan saja dengan respon cepat.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Kamar Preview Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-12">
                <h2 class="fw-bold">Jenis Kamar Tersedia</h2>
                <p class="text-muted">Pilihan kamar yang nyaman untuk berbagai kebutuhan Anda</p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm card-hover">
                    <div class="card-body text-center p-4">
                        <div class="bg-warning bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-bed fa-2x"></i>
                        </div>
                        <h5 class="card-title">Standard Room</h5>
                        <p class="card-text text-muted">Kamar nyaman dengan fasilitas lengkap untuk 2 orang.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-0 shadow-sm card-hover">
                    <div class="card-body text-center p-4">
                        <div class="bg-info bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-star fa-2x"></i>
                        </div>
                        <h5 class="card-title">Deluxe Room</h5>
                        <p class="card-text text-muted">Kamar mewah dengan pemandangan kota yang indah.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-0 shadow-sm card-hover">
                    <div class="card-body text-center p-4">
                        <div class="bg-danger bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-crown fa-2x"></i>
                        </div>
                        <h5 class="card-title">Suite Room</h5>
                        <p class="card-text text-muted">Kamar suite mewah dengan ruang tamu terpisah.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <a href="kamar.php" class="btn btn-primary btn-lg">Lihat Semua Kamar</a>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
