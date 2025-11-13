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

// Proses CRUD
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $nomor_kamar = $_POST['nomor_kamar'] ?? '';
                $tipe_kamar = $_POST['tipe_kamar'] ?? '';
                $harga_per_malam = $_POST['harga_per_malam'] ?? '';
                $kapasitas = $_POST['kapasitas'] ?? '';
                $deskripsi = $_POST['deskripsi'] ?? '';
                $gambar_kamar = null;
                
                if (empty($nomor_kamar) || empty($tipe_kamar) || empty($harga_per_malam) || empty($kapasitas)) {
                    $error = 'Semua field wajib diisi!';
                } else {
                    // Cek apakah kolom gambar_kamar ada
                    try {
                        $check_column = $db->query("SHOW COLUMNS FROM kamar LIKE 'gambar_kamar'");
                        $column_exists = $check_column->rowCount() > 0;
                    } catch (Exception $e) {
                        $column_exists = false;
                    }
                    
                    // Proses upload gambar hanya jika kolom ada
                    if ($column_exists && isset($_FILES['gambar_kamar']) && $_FILES['gambar_kamar']['error'] == 0) {
                        $allowed_ext = ['jpg','jpeg','png','gif','webp'];
                        $file_ext = strtolower(pathinfo($_FILES['gambar_kamar']['name'], PATHINFO_EXTENSION));
                        
                        if (in_array($file_ext, $allowed_ext)) {
                            $upload_dir = "../uploads/kamar/";
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0777, true);
                            }
                            $new_filename = "kamar_" . time() . "_" . rand(1000,9999) . "." . $file_ext;
                            $target_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['gambar_kamar']['tmp_name'], $target_path)) {
                                $gambar_kamar = $new_filename;
                            } else {
                                $error = "Gagal mengupload gambar kamar!";
                            }
                        } else {
                            $error = "Format file tidak valid! Hanya JPG/PNG/GIF/WEBP yang diperbolehkan.";
                        }
                    }
                    
                    if (empty($error)) {
                        try {
                            // Buat query insert berdasarkan apakah kolom gambar_kamar ada
                            if ($column_exists) {
                                $query = "INSERT INTO kamar (nomor_kamar, tipe_kamar, harga_per_malam, kapasitas, deskripsi, gambar_kamar) 
                                          VALUES (:nomor_kamar, :tipe_kamar, :harga_per_malam, :kapasitas, :deskripsi, :gambar_kamar)";
                                
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(":nomor_kamar", $nomor_kamar);
                                $stmt->bindParam(":tipe_kamar", $tipe_kamar);
                                $stmt->bindParam(":harga_per_malam", $harga_per_malam);
                                $stmt->bindParam(":kapasitas", $kapasitas);
                                $stmt->bindParam(":deskripsi", $deskripsi);
                                $stmt->bindParam(":gambar_kamar", $gambar_kamar);
                            } else {
                                // Jika kolom tidak ada, insert tanpa gambar_kamar
                                $query = "INSERT INTO kamar (nomor_kamar, tipe_kamar, harga_per_malam, kapasitas, deskripsi) 
                                          VALUES (:nomor_kamar, :tipe_kamar, :harga_per_malam, :kapasitas, :deskripsi)";
                                
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(":nomor_kamar", $nomor_kamar);
                                $stmt->bindParam(":tipe_kamar", $tipe_kamar);
                                $stmt->bindParam(":harga_per_malam", $harga_per_malam);
                                $stmt->bindParam(":kapasitas", $kapasitas);
                                $stmt->bindParam(":deskripsi", $deskripsi);
                            }
                            
                            if ($stmt->execute()) {
                                $success = 'Kamar berhasil ditambahkan!';
                            } else {
                                $error = 'Gagal menambahkan kamar!';
                            }
                        } catch (Exception $e) {
                            $error = 'Terjadi kesalahan: ' . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'update':
                $id = $_POST['id'] ?? '';
                $nomor_kamar = $_POST['nomor_kamar'] ?? '';
                $tipe_kamar = $_POST['tipe_kamar'] ?? '';
                $harga_per_malam = $_POST['harga_per_malam'] ?? '';
                $kapasitas = $_POST['kapasitas'] ?? '';
                $deskripsi = $_POST['deskripsi'] ?? '';
                $status = $_POST['status'] ?? '';
                
                if (empty($id) || empty($nomor_kamar) || empty($tipe_kamar) || empty($harga_per_malam) || empty($kapasitas)) {
                    $error = 'Semua field wajib diisi!';
                } else {
                    // Cek apakah kolom gambar_kamar ada
                    try {
                        $check_column = $db->query("SHOW COLUMNS FROM kamar LIKE 'gambar_kamar'");
                        $column_exists = $check_column->rowCount() > 0;
                    } catch (Exception $e) {
                        $column_exists = false;
                    }
                    
                    // Ambil gambar lama jika kolom ada
                    $gambar_kamar = null;
                    if ($column_exists) {
                        try {
                            $query_old = "SELECT gambar_kamar FROM kamar WHERE id = :id";
                            $stmt_old = $db->prepare($query_old);
                            $stmt_old->bindParam(":id", $id);
                            $stmt_old->execute();
                            $old_data = $stmt_old->fetch(PDO::FETCH_ASSOC);
                            $gambar_kamar = $old_data['gambar_kamar'] ?? null;
                        } catch (Exception $e) {
                            // Jika error, set null
                            $gambar_kamar = null;
                        }
                    }
                    
                    // Proses upload gambar baru jika ada dan kolom ada
                    if ($column_exists && isset($_FILES['gambar_kamar']) && $_FILES['gambar_kamar']['error'] == 0) {
                        $allowed_ext = ['jpg','jpeg','png','gif','webp'];
                        $file_ext = strtolower(pathinfo($_FILES['gambar_kamar']['name'], PATHINFO_EXTENSION));
                        
                        if (in_array($file_ext, $allowed_ext)) {
                            $upload_dir = "../uploads/kamar/";
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0777, true);
                            }
                            
                            // Hapus gambar lama jika ada
                            if ($gambar_kamar && file_exists($upload_dir . $gambar_kamar)) {
                                unlink($upload_dir . $gambar_kamar);
                            }
                            
                            $new_filename = "kamar_" . time() . "_" . rand(1000,9999) . "." . $file_ext;
                            $target_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['gambar_kamar']['tmp_name'], $target_path)) {
                                $gambar_kamar = $new_filename;
                            } else {
                                $error = "Gagal mengupload gambar kamar!";
                            }
                        } else {
                            $error = "Format file tidak valid! Hanya JPG/PNG/GIF/WEBP yang diperbolehkan.";
                        }
                    }
                    
                    if (empty($error)) {
                        try {
                            // Buat query update berdasarkan apakah kolom gambar_kamar ada
                            if ($column_exists) {
                                $query = "UPDATE kamar SET nomor_kamar = :nomor_kamar, tipe_kamar = :tipe_kamar, 
                                          harga_per_malam = :harga_per_malam, kapasitas = :kapasitas, 
                                          deskripsi = :deskripsi, status = :status, gambar_kamar = :gambar_kamar 
                                          WHERE id = :id";
                                
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(":id", $id);
                                $stmt->bindParam(":nomor_kamar", $nomor_kamar);
                                $stmt->bindParam(":tipe_kamar", $tipe_kamar);
                                $stmt->bindParam(":harga_per_malam", $harga_per_malam);
                                $stmt->bindParam(":kapasitas", $kapasitas);
                                $stmt->bindParam(":deskripsi", $deskripsi);
                                $stmt->bindParam(":status", $status);
                                $stmt->bindParam(":gambar_kamar", $gambar_kamar);
                            } else {
                                // Jika kolom tidak ada, update tanpa gambar_kamar
                                $query = "UPDATE kamar SET nomor_kamar = :nomor_kamar, tipe_kamar = :tipe_kamar, 
                                          harga_per_malam = :harga_per_malam, kapasitas = :kapasitas, 
                                          deskripsi = :deskripsi, status = :status 
                                          WHERE id = :id";
                                
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(":id", $id);
                                $stmt->bindParam(":nomor_kamar", $nomor_kamar);
                                $stmt->bindParam(":tipe_kamar", $tipe_kamar);
                                $stmt->bindParam(":harga_per_malam", $harga_per_malam);
                                $stmt->bindParam(":kapasitas", $kapasitas);
                                $stmt->bindParam(":deskripsi", $deskripsi);
                                $stmt->bindParam(":status", $status);
                            }
                            
                            if ($stmt->execute()) {
                                $success = 'Kamar berhasil diupdate!';
                            } else {
                                $error = 'Gagal mengupdate kamar!';
                            }
                        } catch (Exception $e) {
                            $error = 'Terjadi kesalahan: ' . $e->getMessage();
                        }
                    }
                }
                break;
                
            case 'delete':
                $id = $_POST['id'] ?? '';
                if (!empty($id)) {
                    try {
                        // Cek apakah kolom gambar_kamar ada
                        try {
                            $check_column = $db->query("SHOW COLUMNS FROM kamar LIKE 'gambar_kamar'");
                            $column_exists = $check_column->rowCount() > 0;
                        } catch (Exception $e) {
                            $column_exists = false;
                        }
                        
                        // Ambil gambar sebelum hapus jika kolom ada
                        if ($column_exists) {
                            try {
                                $query_img = "SELECT gambar_kamar FROM kamar WHERE id = :id";
                                $stmt_img = $db->prepare($query_img);
                                $stmt_img->bindParam(":id", $id);
                                $stmt_img->execute();
                                $img_data = $stmt_img->fetch(PDO::FETCH_ASSOC);
                                
                                // Hapus file gambar jika ada
                                if ($img_data && $img_data['gambar_kamar']) {
                                    $img_path = "../uploads/kamar/" . $img_data['gambar_kamar'];
                                    if (file_exists($img_path)) {
                                        unlink($img_path);
                                    }
                                }
                            } catch (Exception $e) {
                                // Continue even if image deletion fails
                            }
                        }
                        
                        $query = "DELETE FROM kamar WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(":id", $id);
                        
                        if ($stmt->execute()) {
                            $success = 'Kamar berhasil dihapus!';
                        } else {
                            $error = 'Gagal menghapus kamar!';
                        }
                    } catch (Exception $e) {
                        $error = 'Terjadi kesalahan: ' . $e->getMessage();
                    }
                }
                break;
        }
    }
}

// Cek apakah kolom gambar_kamar ada
try {
    $check_column = $db->query("SHOW COLUMNS FROM kamar LIKE 'gambar_kamar'");
    $column_gambar_exists = $check_column->rowCount() > 0;
} catch (Exception $e) {
    $column_gambar_exists = false;
}

// Ambil data kamar
$query = "SELECT * FROM kamar ORDER BY tipe_kamar, nomor_kamar";
$stmt = $db->prepare($query);
$stmt->execute();
$kamar_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kamar - Admin Panel</title>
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
                        <a class="nav-link active" href="kamar.php">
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
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="fw-bold">Kelola Kamar</h2>
                            <p class="text-muted">Manajemen Data Kamar Hotel</p>
                        </div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addKamarModal">
                            <i class="fas fa-plus me-2"></i>Tambah Kamar
                        </button>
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
                    
                    <!-- Tabel Kamar -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>No. Kamar</th>
                                            <th>Tipe</th>
                                            <th>Harga/Malam</th>
                                            <th>Kapasitas</th>
                                            <th>Status</th>
                                            <?php if ($column_gambar_exists): ?><th>Gambar</th><?php endif; ?>
                                            <th>Deskripsi</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($kamar_list as $kamar): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($kamar['nomor_kamar']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($kamar['tipe_kamar']); ?></td>
                                                <td>Rp <?php echo number_format($kamar['harga_per_malam'], 0, ',', '.'); ?></td>
                                                <td><?php echo $kamar['kapasitas']; ?> orang</td>
                                                <td>
                                                    <?php if ($kamar['status'] == 'tersedia'): ?>
                                                        <span class="badge bg-success">Tersedia</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Tidak Tersedia</span>
                                                    <?php endif; ?>
                                                </td>
                                                <?php if ($column_gambar_exists): ?>
                                                <td>
                                                    <?php if (!empty($kamar['gambar_kamar']) && file_exists('../uploads/kamar/' . $kamar['gambar_kamar'])): ?>
                                                        <img src="../uploads/kamar/<?php echo htmlspecialchars($kamar['gambar_kamar']); ?>" 
                                                             alt="Kamar <?php echo htmlspecialchars($kamar['nomor_kamar']); ?>"
                                                             class="img-thumbnail" 
                                                             style="width: 60px; height: 60px; object-fit: cover;">
                                                    <?php else: ?>
                                                        <span class="text-muted"><i class="fas fa-image"></i> Tidak ada</span>
                                                    <?php endif; ?>
                                                </td>
                                                <?php endif; ?>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars(substr($kamar['deskripsi'], 0, 50)); ?>
                                                        <?php if (strlen($kamar['deskripsi']) > 50): ?>...<?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary me-1" 
                                                            onclick="editKamar(<?php echo htmlspecialchars(json_encode($kamar)); ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="deleteKamar(<?php echo $kamar['id']; ?>, '<?php echo htmlspecialchars($kamar['nomor_kamar']); ?>')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <?php if (empty($kamar_list)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-bed fa-2x text-muted mb-3"></i>
                                    <p class="text-muted">Belum ada data kamar</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Kamar -->
    <div class="modal fade" id="addKamarModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Kamar Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create">
                        
                        <div class="mb-3">
                            <label for="nomor_kamar" class="form-label">Nomor Kamar <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nomor_kamar" name="nomor_kamar" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="tipe_kamar" class="form-label">Tipe Kamar <span class="text-danger">*</span></label>
                            <select class="form-select" id="tipe_kamar" name="tipe_kamar" required>
                                <option value="">-- Pilih Tipe --</option>
                                <option value="Standard">Standard</option>
                                <option value="Deluxe">Deluxe</option>
                                <option value="Suite">Suite</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="harga_per_malam" class="form-label">Harga per Malam <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="harga_per_malam" name="harga_per_malam" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="kapasitas" class="form-label">Kapasitas <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="kapasitas" name="kapasitas" min="1" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"></textarea>
                        </div>
                        
                        <?php if ($column_gambar_exists): ?>
                        <div class="mb-3">
                            <label for="gambar_kamar" class="form-label">Gambar Kamar</label>
                            <input type="file" class="form-control" id="gambar_kamar" name="gambar_kamar" accept="image/*">
                            <small class="text-muted">Format: JPG, PNG, GIF, WEBP (Maksimal 5MB)</small>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kamar -->
    <div class="modal fade" id="editKamarModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Kamar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" id="edit_id" name="id">
                        
                        <div class="mb-3">
                            <label for="edit_nomor_kamar" class="form-label">Nomor Kamar <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_nomor_kamar" name="nomor_kamar" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_tipe_kamar" class="form-label">Tipe Kamar <span class="text-danger">*</span></label>
                            <select class="form-select" id="edit_tipe_kamar" name="tipe_kamar" required>
                                <option value="Standard">Standard</option>
                                <option value="Deluxe">Deluxe</option>
                                <option value="Suite">Suite</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_harga_per_malam" class="form-label">Harga per Malam <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="edit_harga_per_malam" name="harga_per_malam" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_kapasitas" class="form-label">Kapasitas <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="edit_kapasitas" name="kapasitas" min="1" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_status" class="form-label">Status</label>
                            <select class="form-select" id="edit_status" name="status">
                                <option value="tersedia">Tersedia</option>
                                <option value="tidak_tersedia">Tidak Tersedia</option>
                            </select>
                        </div>
                        
                        <?php if ($column_gambar_exists): ?>
                        <div class="mb-3">
                            <label for="edit_gambar_kamar" class="form-label">Gambar Kamar</label>
                            <div id="current_image_preview" class="mb-2"></div>
                            <input type="file" class="form-control" id="edit_gambar_kamar" name="gambar_kamar" accept="image/*">
                            <small class="text-muted">Kosongkan jika tidak ingin mengubah gambar. Format: JPG, PNG, GIF, WEBP (Maksimal 5MB)</small>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editKamar(kamar) {
            document.getElementById('edit_id').value = kamar.id;
            document.getElementById('edit_nomor_kamar').value = kamar.nomor_kamar;
            document.getElementById('edit_tipe_kamar').value = kamar.tipe_kamar;
            document.getElementById('edit_harga_per_malam').value = kamar.harga_per_malam;
            document.getElementById('edit_kapasitas').value = kamar.kapasitas;
            document.getElementById('edit_deskripsi').value = kamar.deskripsi;
            document.getElementById('edit_status').value = kamar.status;
            
            // Tampilkan gambar saat ini jika ada
            const previewDiv = document.getElementById('current_image_preview');
            if (previewDiv) {
                if (kamar.gambar_kamar) {
                    previewDiv.innerHTML = '<label class="form-label">Gambar Saat Ini:</label><br>' +
                        '<img src="../uploads/kamar/' + kamar.gambar_kamar + '" class="img-thumbnail" style="max-width: 200px; max-height: 150px;">';
                } else {
                    previewDiv.innerHTML = '<small class="text-muted">Tidak ada gambar</small>';
                }
            }
            
            new bootstrap.Modal(document.getElementById('editKamarModal')).show();
        }
        
        function deleteKamar(id, nomorKamar) {
            if (confirm('Apakah Anda yakin ingin menghapus kamar ' + nomorKamar + '?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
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
