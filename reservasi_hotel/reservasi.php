<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Cek login
if (!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';
$kamar_id = $_GET['kamar_id'] ?? null;

// Ambil data kamar yang dipilih
$kamar = null;
if ($kamar_id) {
    $query = "SELECT * FROM kamar WHERE id = :id AND status = 'tersedia'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(":id", $kamar_id);
    $stmt->execute();
    $kamar = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Ambil semua kamar tersedia
$query = "SELECT * FROM kamar WHERE status = 'tersedia' ORDER BY tipe_kamar, nomor_kamar";
$stmt = $db->prepare($query);
$stmt->execute();
$kamar_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Function to get facilities based on room type
function getFacilitiesByType($tipe_kamar) {
    $facilities = [
        'Standard' => [
            ['icon' => 'fas fa-wifi', 'name' => 'WiFi Gratis'],
            ['icon' => 'fas fa-tv', 'name' => 'TV LED'],
            ['icon' => 'fas fa-snowflake', 'name' => 'AC'],
            ['icon' => 'fas fa-shower', 'name' => 'Kamar Mandi Dalam'],
            ['icon' => 'fas fa-thermometer-half', 'name' => 'Air Panas'],
            ['icon' => 'fas fa-phone', 'name' => 'Telepon']
        ],
        'Deluxe' => [
            ['icon' => 'fas fa-wifi', 'name' => 'WiFi Gratis'],
            ['icon' => 'fas fa-tv', 'name' => 'TV LED 32"'],
            ['icon' => 'fas fa-snowflake', 'name' => 'AC'],
            ['icon' => 'fas fa-shower', 'name' => 'Kamar Mandi Dalam'],
            ['icon' => 'fas fa-thermometer-half', 'name' => 'Air Panas'],
            ['icon' => 'fas fa-phone', 'name' => 'Telepon'],
            ['icon' => 'fas fa-wine-bottle', 'name' => 'Minibar'],
            ['icon' => 'fas fa-door-open', 'name' => 'Balkon']
        ],
        'Suite' => [
            ['icon' => 'fas fa-wifi', 'name' => 'WiFi Gratis'],
            ['icon' => 'fas fa-tv', 'name' => 'TV LED 55"'],
            ['icon' => 'fas fa-snowflake', 'name' => 'AC'],
            ['icon' => 'fas fa-shower', 'name' => 'Kamar Mandi Dalam'],
            ['icon' => 'fas fa-thermometer-half', 'name' => 'Air Panas'],
            ['icon' => 'fas fa-phone', 'name' => 'Telepon'],
            ['icon' => 'fas fa-wine-bottle', 'name' => 'Minibar'],
            ['icon' => 'fas fa-door-open', 'name' => 'Balkon'],
            ['icon' => 'fas fa-couch', 'name' => 'Ruang Tamu'],
            ['icon' => 'fas fa-hot-tub', 'name' => 'Jacuzzi'],
            ['icon' => 'fas fa-concierge-bell', 'name' => 'Butler Service']
        ]
    ];
    
    return $facilities[$tipe_kamar] ?? $facilities['Standard'];
}

// Proses form reservasi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kamar_id = $_POST['kamar_id'] ?? '';
    $tanggal_checkin = $_POST['tanggal_checkin'] ?? '';
    $tanggal_checkout = $_POST['tanggal_checkout'] ?? '';
    $catatan = null;
    
    if (empty($kamar_id) || empty($tanggal_checkin) || empty($tanggal_checkout)) {
        $error = 'Semua field wajib diisi!';
    } else {
        // Validasi tanggal
        $checkin = new DateTime($tanggal_checkin);
        $checkout = new DateTime($tanggal_checkout);
        $today = new DateTime();
        
        if ($checkin < $today) {
            $error = 'Tanggal check-in tidak boleh kurang dari hari ini!';
        } elseif ($checkout <= $checkin) {
            $error = 'Tanggal check-out harus lebih dari tanggal check-in!';
        } else {
            // Hitung jumlah malam dan total harga
            $interval = $checkin->diff($checkout);
            $jumlah_malam = $interval->days;
            
            // Ambil harga kamar
            $query = "SELECT harga_per_malam FROM kamar WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(":id", $kamar_id);
            $stmt->execute();
            $harga_kamar = $stmt->fetch(PDO::FETCH_ASSOC);
            $total_harga = $harga_kamar['harga_per_malam'] * $jumlah_malam;
            
            try {
                // Insert reservasi
                $query = "INSERT INTO reservasi (user_id, kamar_id, tanggal_checkin, tanggal_checkout, jumlah_malam, total_harga, catatan) 
                          VALUES (:user_id, :kamar_id, :tanggal_checkin, :tanggal_checkout, :jumlah_malam, :total_harga, :catatan)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(":user_id", $_SESSION['user_id']);
                $stmt->bindParam(":kamar_id", $kamar_id);
                $stmt->bindParam(":tanggal_checkin", $tanggal_checkin);
                $stmt->bindParam(":tanggal_checkout", $tanggal_checkout);
                $stmt->bindParam(":jumlah_malam", $jumlah_malam);
                $stmt->bindParam(":total_harga", $total_harga);
                $stmt->bindParam(":catatan", $catatan);
                
                if ($stmt->execute()) {
                    $success = 'Reservasi berhasil dibuat! Silakan lakukan pembayaran.';
                    // Reset form
                    $kamar_id = null;
                    $tanggal_checkin = '';
                    $tanggal_checkout = '';
                    $catatan = null;
                } else {
                    $error = 'Gagal membuat reservasi!';
                }
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-5 fw-bold">Buat Reservasi</h1>
            <p class="lead text-muted">Pilih Kamar Dan Tentukan Tanggal Menginap Anda</p>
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
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="card-title mb-4">
                        <i class="fas fa-calendar-plus me-2"></i>Form Reservasi
                    </h5>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="kamar_id" class="form-label">Pilih Kamar <span class="text-danger">*</span></label>
                            <select class="form-select" id="kamar_id" name="kamar_id" required>
                                <option value="">-- Pilih Kamar --</option>
                                <?php foreach ($kamar_list as $k): ?>
                                    <option value="<?php echo $k['id']; ?>" 
                                            <?php echo ($kamar_id == $k['id']) ? 'selected' : ''; ?>>
                                        <?php echo $k['tipe_kamar']; ?> - Kamar <?php echo $k['nomor_kamar']; ?> 
                                        (Rp <?php echo number_format($k['harga_per_malam'], 0, ',', '.'); ?>/malam)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_checkin" class="form-label">Tanggal Check-in <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_checkin" name="tanggal_checkin" 
                                           value="<?php echo htmlspecialchars($_POST['tanggal_checkin'] ?? ''); ?>" 
                                           min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="tanggal_checkout" class="form-label">Tanggal Check-out <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="tanggal_checkout" name="tanggal_checkout" 
                                           value="<?php echo htmlspecialchars($_POST['tanggal_checkout'] ?? ''); ?>" 
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-calendar-check me-2"></i>Buat Reservasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="card-title mb-4">
                        <i class="fas fa-info-circle me-2"></i>Informasi
                    </h4>
                    
                    <div class="mb-3">
                        <h6 class="fw-bold">Syarat & Ketentuan:</h6>
                        <ul class="list-unstyled small text-muted">
                            <li><i class="fas fa-check text-success me-2"></i>Check-in: 14:00 WIB</li>
                            <li><i class="fas fa-check text-success me-2"></i>Check-out: 12:00 WIB</li>
                            <li><i class="fas fa-check text-success me-2"></i>Reservasi dilakukan 1 hari sebelum Check-in</li>
                            <li><i class="fas fa-check text-success me-2"></i>Minimal menginap 1 malam</li>
                            <li><i class="fas fa-check text-success me-2"></i>Pembayaran dilakukan setelah reservasi</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <h6 class="fw-bold">Fasilitas Kamar:</h6>
                        <div id="facilities-list">
                            <ul class="list-unstyled small text-muted">
                                <li><i class="fas fa-info-circle text-muted me-2"></i>Pilih kamar untuk melihat fasilitas</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="text-center">
                        <a href="kamar.php" class="btn btn-outline-primary">
                            <i class="fas fa-bed me-2"></i>Lihat Semua Kamar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Facilities data for different room types
const facilitiesData = {
    'Standard': [
        {icon: 'fas fa-wifi', name: 'WiFi Gratis'},
        {icon: 'fas fa-tv', name: 'TV LED'},
        {icon: 'fas fa-snowflake', name: 'AC'},
        {icon: 'fas fa-shower', name: 'Kamar Mandi Dalam'},
        {icon: 'fas fa-thermometer-half', name: 'Air Panas'},
        {icon: 'fas fa-phone', name: 'Telepon'}
    ],
    'Deluxe': [
        {icon: 'fas fa-wifi', name: 'WiFi Gratis'},
        {icon: 'fas fa-tv', name: 'TV LED 32"'},
        {icon: 'fas fa-snowflake', name: 'AC'},
        {icon: 'fas fa-shower', name: 'Kamar Mandi Dalam'},
        {icon: 'fas fa-thermometer-half', name: 'Air Panas'},
        {icon: 'fas fa-phone', name: 'Telepon'},
        {icon: 'fas fa-wine-bottle', name: 'Minibar'},
        {icon: 'fas fa-door-open', name: 'Balkon'}
    ],
    'Suite': [
        {icon: 'fas fa-wifi', name: 'WiFi Gratis'},
        {icon: 'fas fa-tv', name: 'TV LED 55"'},
        {icon: 'fas fa-snowflake', name: 'AC'},
        {icon: 'fas fa-shower', name: 'Kamar Mandi Dalam'},
        {icon: 'fas fa-thermometer-half', name: 'Air Panas'},
        {icon: 'fas fa-phone', name: 'Telepon'},
        {icon: 'fas fa-wine-bottle', name: 'Minibar'},
        {icon: 'fas fa-door-open', name: 'Balkon'},
        {icon: 'fas fa-couch', name: 'Ruang Tamu'},
        {icon: 'fas fa-hot-tub', name: 'Jacuzzi'},
        {icon: 'fas fa-concierge-bell', name: 'Butler Service'}
    ]
};

// Function to update facilities display
function updateFacilities(roomType) {
    const facilitiesList = document.getElementById('facilities-list');
    const facilities = facilitiesData[roomType] || facilitiesData['Standard'];
    
    let html = '<ul class="list-unstyled small text-muted">';
    facilities.forEach(facility => {
        html += `<li><i class="${facility.icon} text-primary me-2"></i>${facility.name}</li>`;
    });
    html += '</ul>';
    
    facilitiesList.innerHTML = html;
}

// Auto-set checkout date when checkin changes
document.getElementById('tanggal_checkin').addEventListener('change', function() {
    const checkin = new Date(this.value);
    const checkout = new Date(checkin);
    checkout.setDate(checkout.getDate() + 1);
    
    const checkoutInput = document.getElementById('tanggal_checkout');
    checkoutInput.value = checkout.toISOString().split('T')[0];
    checkoutInput.min = checkout.toISOString().split('T')[0];
});

// Update facilities when room selection changes
document.getElementById('kamar_id').addEventListener('change', function() {
    const selectedOption = this.options[this.selectedIndex];
    if (selectedOption.value) {
        // Extract room type from the option text
        const roomText = selectedOption.text;
        const roomType = roomText.split(' - ')[0]; // Get the part before " - Kamar"
        updateFacilities(roomType);
    } else {
        // Reset to default message
        document.getElementById('facilities-list').innerHTML = 
            '<ul class="list-unstyled small text-muted"><li><i class="fas fa-info-circle text-muted me-2"></i>Pilih kamar untuk melihat fasilitas</li></ul>';
    }
});

// Initialize facilities if a room is already selected
document.addEventListener('DOMContentLoaded', function() {
    const kamarSelect = document.getElementById('kamar_id');
    if (kamarSelect.value) {
        const selectedOption = kamarSelect.options[kamarSelect.selectedIndex];
        const roomText = selectedOption.text;
        const roomType = roomText.split(' - ')[0];
        updateFacilities(roomType);
    }
});
</script>

<?php include 'includes/footer.php'; ?>
