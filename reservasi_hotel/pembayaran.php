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

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $success = 'Pembayaran berhasil diproses! Status pembayaran telah diperbarui.';
}

// Proses cancel reservasi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'cancel') {
    $reservasi_id = $_POST['reservasi_id'] ?? '';
    
    if (empty($reservasi_id)) {
        $error = 'ID reservasi tidak valid!';
    } else {
        try {
            // Cek apakah reservasi milik user dan bisa dibatalkan
            $check_query = "SELECT status, tanggal_checkin FROM reservasi WHERE id = :reservasi_id AND user_id = :user_id";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(":reservasi_id", $reservasi_id);
            $check_stmt->bindParam(":user_id", $_SESSION['user_id']);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() == 0) {
                $error = 'Reservasi tidak ditemukan!';
            } else {
                $reservasi_data = $check_stmt->fetch(PDO::FETCH_ASSOC);
                
                // Cek apakah reservasi bisa dibatalkan
                if ($reservasi_data['status'] == 'dibatalkan') {
                    $error = 'Reservasi sudah dibatalkan!';
                } elseif ($reservasi_data['status'] == 'selesai') {
                    $error = 'Reservasi sudah selesai, tidak bisa dibatalkan!';
                } else {
                    // Mulai transaksi
                    $db->beginTransaction();
                    
                    try {
                        // Batalkan reservasi
                        $cancel_query = "UPDATE reservasi SET status = 'dibatalkan' WHERE id = :reservasi_id";
                        $cancel_stmt = $db->prepare($cancel_query);
                        $cancel_stmt->bindParam(":reservasi_id", $reservasi_id);
                        $cancel_stmt->execute();
                        
                        // Update status kamar menjadi tersedia kembali
                        $kamar_query = "UPDATE kamar k 
                                       INNER JOIN reservasi r ON k.id = r.kamar_id 
                                       SET k.status = 'tersedia' 
                                       WHERE r.id = :reservasi_id";
                        $kamar_stmt = $db->prepare($kamar_query);
                        $kamar_stmt->bindParam(":reservasi_id", $reservasi_id);
                        $kamar_stmt->execute();
                        
                        // Update status pembayaran menjadi gagal jika ada pembayaran yang sudah dikonfirmasi
                        $pembayaran_query = "UPDATE pembayaran 
                                            SET status_pembayaran = 'gagal' 
                                            WHERE reservasi_id = :reservasi_id 
                                            AND status_pembayaran IN ('lunas', 'pending')";
                        $pembayaran_stmt = $db->prepare($pembayaran_query);
                        $pembayaran_stmt->bindParam(":reservasi_id", $reservasi_id);
                        $pembayaran_stmt->execute();
                        
                        // Commit transaksi
                        $db->commit();
                        
                        // Redirect untuk memastikan data terbaru ditampilkan
                        header("Location: " . $_SERVER['PHP_SELF'] . "?cancel_success=1");
                        exit();
                    } catch (Exception $e) {
                        // Rollback jika ada error
                        $db->rollBack();
                        $error = 'Gagal membatalkan reservasi: ' . $e->getMessage();
                    }
                }
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

// Check for cancel success message
if (isset($_GET['cancel_success']) && $_GET['cancel_success'] == '1') {
    $success = 'Reservasi berhasil dibatalkan! Status kamar telah dikembalikan menjadi tersedia. Status reservasi telah diperbarui di sistem.';
}

// Proses form pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (!isset($_POST['action']) || $_POST['action'] != 'cancel')) {
    $reservasi_id = $_POST['reservasi_id'] ?? '';
    $jumlah_bayar = $_POST['jumlah_bayar'] ?? '';
    $metode_pembayaran = $_POST['metode_pembayaran'] ?? '';
    $nomor_kartu = $_POST['nomor_kartu'] ?? '';
    $nama_pemilik = $_POST['nama_pemilik'] ?? '';
    $bank_tujuan = $_POST['bank_tujuan'] ?? '';
    $bukti_pembayaran = null;
    
    // Validasi dasar
    if (empty($reservasi_id) || empty($jumlah_bayar) || empty($metode_pembayaran)) {
        $error = 'Semua field wajib diisi!';
    } elseif ($jumlah_bayar <= 0) {
        $error = 'Jumlah pembayaran harus lebih dari 0!';
    } else {
        // Validasi tambahan berdasarkan metode pembayaran
        if ($metode_pembayaran == 'transfer_bank') {
            if (empty($bank_tujuan)) {
                $error = 'Untuk transfer bank, bank tujuan wajib diisi!';
            }
            // Proses upload bukti transfer
            if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] == 0) {
                $allowed_ext = ['jpg','jpeg','png'];
                $file_ext = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
                
                if (in_array($file_ext, $allowed_ext)) {
                    $upload_dir = "uploads/bukti_transfer/";
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    $new_filename = "bukti_" . time() . "_" . rand(1000,9999) . "." . $file_ext;
                    $target_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $target_path)) {
                        $bukti_pembayaran = $new_filename;
                    } else {
                        $error = "Gagal mengupload bukti transfer!";
                    }
                } else {
                    $error = "Format file tidak valid! Hanya JPG/PNG yang diperbolehkan.";
                }
            } else {
                $error = "Bukti transfer wajib diupload!";
            }
        } elseif ($metode_pembayaran == 'kartu_kredit') {
            if (empty($nomor_kartu) || empty($nama_pemilik)) {
                $error = 'Untuk kartu kredit, nomor kartu dan nama pemilik wajib diisi!';
            }
        }
        
        if (empty($error)) {
            try {
                // Cek apakah reservasi sudah ada pembayaran
                $check_query = "SELECT id FROM pembayaran WHERE reservasi_id = :reservasi_id AND status_pembayaran != 'gagal'";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->bindParam(":reservasi_id", $reservasi_id);
                $check_stmt->execute();
                
                if ($check_stmt->rowCount() > 0) {
                    $error = 'Reservasi ini sudah memiliki pembayaran!';
                } else {
                    // Cek status reservasi
                    $reservasi_query = "SELECT status, total_harga FROM reservasi WHERE id = :reservasi_id AND user_id = :user_id";
                    $reservasi_stmt = $db->prepare($reservasi_query);
                    $reservasi_stmt->bindParam(":reservasi_id", $reservasi_id);
                    $reservasi_stmt->bindParam(":user_id", $_SESSION['user_id']);
                    $reservasi_stmt->execute();
                    
                    if ($reservasi_stmt->rowCount() == 0) {
                        $error = 'Reservasi tidak ditemukan atau tidak valid!';
                    } else {
                        $reservasi_data = $reservasi_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($reservasi_data['status'] != 'dikonfirmasi') {
                            $error = 'Reservasi harus dikonfirmasi terlebih dahulu sebelum melakukan pembayaran!';
                        } elseif ($jumlah_bayar < $reservasi_data['total_harga']) {
                            $error = 'Jumlah pembayaran tidak boleh kurang dari total harga reservasi!';
                        } else {
                            // Siapkan bukti pembayaran berdasarkan metode
                            $bukti_final = '';
                            if ($metode_pembayaran == 'transfer_bank') {
                                $bukti_final = $bukti_pembayaran ? $bukti_pembayaran : '';
                            } elseif ($metode_pembayaran == 'kartu_kredit') {
                                $bukti_final = "Kartu: " . substr($nomor_kartu, -4) . ", Pemilik: $nama_pemilik";
                            } else {
                                $bukti_final = "Pembayaran Tunai";
                            }
                            
                            // Insert pembayaran
                            $query = "INSERT INTO pembayaran (reservasi_id, jumlah_bayar, metode_pembayaran, bukti_pembayaran) 
                                      VALUES (:reservasi_id, :jumlah_bayar, :metode_pembayaran, :bukti_pembayaran)";
                            
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(":reservasi_id", $reservasi_id);
                            $stmt->bindParam(":jumlah_bayar", $jumlah_bayar);
                            $stmt->bindParam(":metode_pembayaran", $metode_pembayaran);
                            $stmt->bindParam(":bukti_pembayaran", $bukti_final);
                            
                            if ($stmt->execute()) {
                                $payment_id = $db->lastInsertId();
                                
                                if ($metode_pembayaran == 'tunai') {
                                    $success = 'Pembayaran tunai berhasil diproses! Status akan diverifikasi oleh admin.';
                                } else {
                                    $update_query = "UPDATE pembayaran SET status_pembayaran = 'lunas', tanggal_pembayaran = NOW() WHERE id = :payment_id";
                                    $update_stmt = $db->prepare($update_query);
                                    $update_stmt->bindParam(":payment_id", $payment_id);
                                    $update_stmt->execute();
                                    
                                    $reservasi_update = "UPDATE reservasi SET status = 'dikonfirmasi' WHERE id = :reservasi_id";
                                    $reservasi_stmt = $db->prepare($reservasi_update);
                                    $reservasi_stmt->bindParam(":reservasi_id", $reservasi_id);
                                    $reservasi_stmt->execute();
                                    
                                    $success = 'Pembayaran berhasil diproses! Status pembayaran: LUNAS. Reservasi Anda telah dikonfirmasi.';
                                }
                                
                                $_POST = array();
                                
                                header("Location: " . $_SERVER['PHP_SELF'] . "?success=1");
                                exit();
                            } else {
                                $error = 'Gagal memproses pembayaran! Silakan coba lagi.';
                            }
                        }
                    }
                }
            } catch (Exception $e) {
                $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }
}

// Ambil daftar reservasi user
$query = "SELECT r.*, k.nomor_kamar, k.tipe_kamar, k.harga_per_malam, p.status_pembayaran, p.jumlah_bayar as sudah_bayar
          FROM reservasi r 
          JOIN kamar k ON r.kamar_id = k.id 
          LEFT JOIN pembayaran p ON r.id = p.reservasi_id
          WHERE r.user_id = :user_id 
          ORDER BY r.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(":user_id", $_SESSION['user_id']);
$stmt->execute();
$reservasi_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <!-- Bagian Judul & Pesan Error -->
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-5 fw-bold">Pembayaran</h1>
            <p class="lead text-muted">Kelola Pembayaran Untuk Reservasi Anda</p>
        </div>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Gagal!</strong> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <strong>Berhasil!</strong> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Tabel Reservasi -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="card-title mb-4"><i class="fas fa-credit-card me-2"></i>Daftar Reservasi</h5>
                    <?php if (empty($reservasi_list)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Belum ada reservasi</h5>
                            <a href="reservasi.php" class="btn btn-primary">
                                <i class="fas fa-calendar-plus me-2"></i>Buat Reservasi
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Kamar</th>
                                        <th>Check-in</th>
                                        <th>Check-out</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Pembayaran</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reservasi_list as $reservasi): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($reservasi['tipe_kamar']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($reservasi['tanggal_checkin'])); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($reservasi['tanggal_checkout'])); ?></td>
                                            <td>Rp <?php echo number_format($reservasi['total_harga'], 0, ',', '.'); ?></td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                $status_text = '';
                                                switch($reservasi['status']) {
                                                    case 'pending': $status_class = 'bg-warning'; $status_text = 'Menunggu'; break;
                                                    case 'dikonfirmasi': $status_class = 'bg-info'; $status_text = 'Dikonfirmasi'; break;
                                                    case 'selesai': $status_class = 'bg-success'; $status_text = 'Selesai'; break;
                                                    case 'dibatalkan': $status_class = 'bg-danger'; $status_text = 'Dibatalkan'; break;
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                            </td>
                                            <td>
                                                <?php if ($reservasi['status_pembayaran']): ?>
                                                    <span class="badge <?php echo $reservasi['status_pembayaran']=='lunas'?'bg-success':'bg-warning'; ?>">
                                                        <?php echo ucfirst($reservasi['status_pembayaran']); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Belum Bayar</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <?php if (!$reservasi['status_pembayaran'] && $reservasi['status'] == 'dikonfirmasi'): ?>
                                                        <button class="btn btn-sm btn-primary" 
                                                                onclick="showPaymentModal(<?php echo $reservasi['id']; ?>, <?php echo $reservasi['total_harga']; ?>)">
                                                            <i class="fas fa-credit-card me-1"></i>Bayar
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (in_array($reservasi['status'], ['pending', 'dikonfirmasi']) && $reservasi['status_pembayaran'] != 'lunas'): ?>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                onclick="showCancelModal(<?php echo $reservasi['id']; ?>, '<?php echo htmlspecialchars($reservasi['tipe_kamar']); ?>', '<?php echo date('d/m/Y', strtotime($reservasi['tanggal_checkin'])); ?>')">
                                                            <i class="fas fa-times me-1"></i>Batal
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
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
    </div>
</div>

<!-- Modal Pembayaran -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Form Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="paymentForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" id="modal_reservasi_id" name="reservasi_id">
                    <div class="mb-3">
                        <label>Jumlah Pembayaran</label>
                        <input type="number" class="form-control" id="jumlah_bayar" name="jumlah_bayar" required readonly>
                    </div>
                    <div class="mb-3">
                        <label>Metode Pembayaran</label>
                        <select class="form-select" id="metode_pembayaran" name="metode_pembayaran" required onchange="togglePaymentFields()">
                            <option value="">-- Pilih --</option>
                            <option value="tunai">Tunai</option>
                            <option value="transfer_bank">Transfer Bank</option>
                            <option value="kartu_kredit">Kartu Kredit</option>
                        </select>
                    </div>
                    <div id="transfer_bank_fields" style="display:none;">
                        
                        <!-- Informasi Rekening Bank -->
                        <div class="card border-primary mb-3">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="fas fa-university me-2"></i>Rekening Bank Hotel</h6>
                            </div>
                            <div class="card-body">
                                <div id="rekening-info">
                                    <p class="text-muted mb-2">Pilih bank tujuan untuk melihat informasi rekening</p>
                                </div>
                                <div id="rekening-bca" style="display:none;">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-white rounded p-2 shadow-sm me-3" style="border: 2px solid #0d6efd;">
                                            <span class="text-primary fw-bold" style="font-size: 18px;">BCA</span>
                                        </div>
                                        <div>
                                            <strong class="fs-6">Bank Central Asia (BCA)</strong>
                                        </div>
                                    </div>
                                    <div class="ms-2">
                                        <div class="bg-light p-3 rounded mb-2 position-relative">
                                            <p class="mb-2"><strong>Nomor Rekening:</strong></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <p class="text-primary fw-bold fs-5 mb-0" id="rekening-bca-number" style="letter-spacing: 2px; font-family: monospace;">1234 5678 90</p>
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyToClipboard(event, '1234567890', 'BCA')">
                                                    <i class="fas fa-copy me-1"></i>Salin
                                                </button>
                                            </div>
                                        </div>
                                        <p class="mb-1"><i class="fas fa-user me-2 text-muted"></i><strong>Nama Penerima:</strong> Hotel Reservasi</p>
                                        <p class="mb-0"><i class="fas fa-map-marker-alt me-2 text-muted"></i><strong>Cabang:</strong> Jakarta Pusat</p>
                                    </div>
                                </div>
                                <div id="rekening-mandiri" style="display:none;">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-white rounded p-2 shadow-sm me-3" style="border: 2px solid #ff6b35;">
                                            <span class="fw-bold" style="font-size: 18px; color: #ff6b35;">MANDIRI</span>
                                        </div>
                                        <div>
                                            <strong class="fs-6">Bank Mandiri</strong>
                                        </div>
                                    </div>
                                    <div class="ms-2">
                                        <div class="bg-light p-3 rounded mb-2 position-relative">
                                            <p class="mb-2"><strong>Nomor Rekening:</strong></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <p class="text-primary fw-bold fs-5 mb-0" id="rekening-mandiri-number" style="letter-spacing: 2px; font-family: monospace;">9876 5432 10</p>
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyToClipboard(event, '9876543210', 'Mandiri')">
                                                    <i class="fas fa-copy me-1"></i>Salin
                                                </button>
                                            </div>
                                        </div>
                                        <p class="mb-1"><i class="fas fa-user me-2 text-muted"></i><strong>Nama Penerima:</strong> Hotel Reservasi</p>
                                        <p class="mb-0"><i class="fas fa-map-marker-alt me-2 text-muted"></i><strong>Cabang:</strong> Jakarta Pusat</p>
                                    </div>
                                </div>
                                <div id="rekening-bni" style="display:none;">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-white rounded p-2 shadow-sm me-3" style="border: 2px solid #ffc107;">
                                            <span class="fw-bold" style="font-size: 18px; color: #ffc107;">BNI</span>
                                        </div>
                                        <div>
                                            <strong class="fs-6">Bank Negara Indonesia (BNI)</strong>
                                        </div>
                                    </div>
                                    <div class="ms-2">
                                        <div class="bg-light p-3 rounded mb-2 position-relative">
                                            <p class="mb-2"><strong>Nomor Rekening:</strong></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <p class="text-primary fw-bold fs-5 mb-0" id="rekening-bni-number" style="letter-spacing: 2px; font-family: monospace;">5555 6666 77</p>
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyToClipboard(event, '5555666677', 'BNI')">
                                                    <i class="fas fa-copy me-1"></i>Salin
                                                </button>
                                            </div>
                                        </div>
                                        <p class="mb-1"><i class="fas fa-user me-2 text-muted"></i><strong>Nama Penerima:</strong> Hotel Reservasi</p>
                                        <p class="mb-0"><i class="fas fa-map-marker-alt me-2 text-muted"></i><strong>Cabang:</strong> Jakarta Pusat</p>
                                    </div>
                                </div>
                                <div id="rekening-bri" style="display:none;">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="bg-white rounded p-2 shadow-sm me-3" style="border: 2px solid #dc3545;">
                                            <span class="fw-bold" style="font-size: 18px; color: #dc3545;">BRI</span>
                                        </div>
                                        <div>
                                            <strong class="fs-6">Bank Rakyat Indonesia (BRI)</strong>
                                        </div>
                                    </div>
                                    <div class="ms-2">
                                        <div class="bg-light p-3 rounded mb-2 position-relative">
                                            <p class="mb-2"><strong>Nomor Rekening:</strong></p>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <p class="text-primary fw-bold fs-5 mb-0" id="rekening-bri-number" style="letter-spacing: 2px; font-family: monospace;">1122 3344 55</p>
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="copyToClipboard(event, '1122334455', 'BRI')">
                                                    <i class="fas fa-copy me-1"></i>Salin
                                                </button>
                                            </div>
                                        </div>
                                        <p class="mb-1"><i class="fas fa-user me-2 text-muted"></i><strong>Nama Penerima:</strong> Hotel Reservasi</p>
                                        <p class="mb-0"><i class="fas fa-map-marker-alt me-2 text-muted"></i><strong>Cabang:</strong> Jakarta Pusat</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Bank Tujuan <span class="text-danger">*</span></label>
                            <select class="form-select" name="bank_tujuan" id="bank_tujuan" onchange="showRekeningInfo()">
                                <option value="">-- Pilih Bank --</option>
                                <option value="BCA">Bank Central Asia (BCA)</option>
                                <option value="Mandiri">Bank Mandiri</option>
                                <option value="BNI">Bank Negara Indonesia (BNI)</option>
                                <option value="BRI">Bank Rakyat Indonesia (BRI)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bukti Transfer (Upload Foto) <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" name="bukti_pembayaran" id="bukti_pembayaran" accept="image/*">
                            <small class="text-muted">Format: JPG, PNG (Maksimal 5MB). Pastikan bukti transfer jelas terbaca.</small>
                        </div>
                    </div>
                    <div id="credit_card_fields" style="display:none;">
                        <div class="mb-3">
                            <label>Nomor Kartu</label>
                            <input type="text" class="form-control" name="nomor_kartu" id="nomor_kartu">
                        </div>
                        <div class="mb-3">
                            <label>Nama Pemilik</label>
                            <input type="text" class="form-control" name="nama_pemilik" id="nama_pemilik">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary">Bayar Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Cancel -->
<div class="modal fade" id="cancelModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Batalkan Reservasi</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="cancel_reservasi_id" name="reservasi_id">
                    <input type="hidden" name="action" value="cancel">
                    <p>Apakah Anda yakin ingin membatalkan reservasi kamar <strong id="cancel_kamar"></strong> pada tanggal <strong id="cancel_tanggal"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Tindakan ini tidak dapat dibatalkan.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-danger">Batalkan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showPaymentModal(reservasiId, totalHarga) {
    // Reset form
    document.getElementById('modal_reservasi_id').value = reservasiId;
    document.getElementById('jumlah_bayar').value = totalHarga;
    document.getElementById('metode_pembayaran').value = '';
    
    // Reset semua field tambahan
    document.getElementById('bank_tujuan').value = '';
    document.getElementById('bukti_pembayaran').value = '';
    document.getElementById('nomor_kartu').value = '';
    document.getElementById('nama_pemilik').value = '';
    
    // Reset required attributes
    togglePaymentFields();
    
    // Tampilkan modal
    var modal = new bootstrap.Modal(document.getElementById('paymentModal'));
    modal.show();
}

function togglePaymentFields() {
    var metode = document.getElementById('metode_pembayaran').value;
    var transferFields = document.getElementById('transfer_bank_fields');
    var creditFields = document.getElementById('credit_card_fields');
    var bankTujuan = document.getElementById('bank_tujuan');
    var buktiPembayaran = document.getElementById('bukti_pembayaran');
    var nomorKartu = document.getElementById('nomor_kartu');
    var namaPemilik = document.getElementById('nama_pemilik');
    
    // Tampilkan/sembunyikan field sesuai metode
    if (metode == 'transfer_bank') {
        transferFields.style.display = 'block';
        creditFields.style.display = 'none';
        // Set required untuk transfer bank
        bankTujuan.setAttribute('required', 'required');
        buktiPembayaran.setAttribute('required', 'required');
        // Hapus required dari kartu kredit
        nomorKartu.removeAttribute('required');
        namaPemilik.removeAttribute('required');
    } else if (metode == 'kartu_kredit') {
        transferFields.style.display = 'none';
        creditFields.style.display = 'block';
        // Set required untuk kartu kredit
        nomorKartu.setAttribute('required', 'required');
        namaPemilik.setAttribute('required', 'required');
        // Hapus required dari transfer bank
        bankTujuan.removeAttribute('required');
        buktiPembayaran.removeAttribute('required');
    } else {
        // Tunai atau metode lain
        transferFields.style.display = 'none';
        creditFields.style.display = 'none';
        // Hapus semua required dari field tambahan
        bankTujuan.removeAttribute('required');
        buktiPembayaran.removeAttribute('required');
        nomorKartu.removeAttribute('required');
        namaPemilik.removeAttribute('required');
    }
    
    // Reset rekening info ketika metode berubah
    if (metode != 'transfer_bank') {
        bankTujuan.value = '';
        showRekeningInfo();
    }
    
    // Reset field kartu kredit jika tidak dipilih
    if (metode != 'kartu_kredit') {
        nomorKartu.value = '';
        namaPemilik.value = '';
    }
}

function showRekeningInfo() {
    var bank = document.getElementById('bank_tujuan').value;
    var rekeningInfo = document.getElementById('rekening-info');
    var rekeningBca = document.getElementById('rekening-bca');
    var rekeningMandiri = document.getElementById('rekening-mandiri');
    var rekeningBni = document.getElementById('rekening-bni');
    var rekeningBri = document.getElementById('rekening-bri');
    
    // Sembunyikan semua rekening
    rekeningInfo.style.display = 'block';
    rekeningBca.style.display = 'none';
    rekeningMandiri.style.display = 'none';
    rekeningBni.style.display = 'none';
    rekeningBri.style.display = 'none';
    
    // Tampilkan rekening sesuai pilihan
    if (bank == 'BCA') {
        rekeningInfo.style.display = 'none';
        rekeningBca.style.display = 'block';
    } else if (bank == 'Mandiri') {
        rekeningInfo.style.display = 'none';
        rekeningMandiri.style.display = 'block';
    } else if (bank == 'BNI') {
        rekeningInfo.style.display = 'none';
        rekeningBni.style.display = 'block';
    } else if (bank == 'BRI') {
        rekeningInfo.style.display = 'none';
        rekeningBri.style.display = 'block';
    }
}

function showCancelModal(reservasiId, kamar, tanggal) {
    document.getElementById('cancel_reservasi_id').value = reservasiId;
    document.getElementById('cancel_kamar').innerText = kamar;
    document.getElementById('cancel_tanggal').innerText = tanggal;
    var modal = new bootstrap.Modal(document.getElementById('cancelModal'));
    modal.show();
}

function copyToClipboard(evt, text, bankName) {
    // Hapus spasi dari nomor rekening untuk copy
    const rekeningNumber = text.replace(/\s/g, '');
    
    // Ambil button dari event
    const btn = evt.target.closest('button');
    const originalText = btn.innerHTML;
    
    // Copy ke clipboard
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(rekeningNumber).then(function() {
            // Tampilkan notifikasi
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Disalin!';
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-success');
            
            // Kembalikan ke state awal setelah 2 detik
            setTimeout(function() {
                btn.innerHTML = originalText;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-outline-primary');
            }, 2000);
        }).catch(function(err) {
            console.error('Failed to copy:', err);
            fallbackCopy(btn, rekeningNumber, originalText);
        });
    } else {
        // Fallback untuk browser yang tidak support clipboard API
        fallbackCopy(btn, rekeningNumber, originalText);
    }
}

function fallbackCopy(btn, rekeningNumber, originalText) {
    const textArea = document.createElement('textarea');
    textArea.value = rekeningNumber;
    textArea.style.position = 'fixed';
    textArea.style.left = '-999999px';
    textArea.style.top = '-999999px';
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    try {
        const successful = document.execCommand('copy');
        if (successful) {
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Disalin!';
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-success');
            setTimeout(function() {
                btn.innerHTML = originalText;
                btn.classList.remove('btn-success');
                btn.classList.add('btn-outline-primary');
            }, 2000);
        } else {
            alert('Gagal menyalin nomor rekening. Silakan salin manual: ' + rekeningNumber);
        }
    } catch (err) {
        alert('Gagal menyalin nomor rekening. Silakan salin manual: ' + rekeningNumber);
    }
    document.body.removeChild(textArea);
}
</script>

<?php include 'includes/footer.php'; ?>
