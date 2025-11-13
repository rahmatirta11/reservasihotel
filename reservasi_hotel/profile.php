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

// Ambil data user
$user = $auth->getCurrentUser();

// Pastikan user data valid
if (!$user || !isset($user['id'])) {
    header("Location: login.php");
    exit();
}

// Proses update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_lengkap = $_POST['nama_lengkap'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $no_telp = $_POST['no_telp'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($nama_lengkap) || empty($email) || empty($username)) {
        $error = 'Nama lengkap, username dan email wajib diisi!';
    } else {
        try {
            // Cek apakah username sudah digunakan oleh user lain
            $check_query = "SELECT id FROM users WHERE username = :username AND id != :id";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(":username", $username);
            $check_stmt->bindParam(":id", $user['id']);
            $check_stmt->execute();
            
            if ($check_stmt->rowCount() > 0) {
                $error = 'Username sudah digunakan oleh user lain!';
            } else {
                // Update data profile
                $query = "UPDATE users SET nama_lengkap = :nama_lengkap, username = :username, email = :email, 
                          no_telp = :no_telp, alamat = :alamat WHERE id = :id";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(":nama_lengkap", $nama_lengkap);
                $stmt->bindParam(":username", $username);
                $stmt->bindParam(":email", $email);
                $stmt->bindParam(":no_telp", $no_telp);
                $stmt->bindParam(":alamat", $alamat);
                $stmt->bindParam(":id", $user['id']);
                
                if ($stmt->execute()) {
                // Update password jika diisi
                if (!empty($current_password) && !empty($new_password)) {
                    if ($new_password !== $confirm_password) {
                        $error = 'Konfirmasi password tidak cocok!';
                    } elseif (strlen($new_password) < 6) {
                        $error = 'Password minimal 6 karakter!';
                    } else {
                        // Verifikasi password lama
                        $query = "SELECT password FROM users WHERE id = :id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(":id", $user['id']);
                        $stmt->execute();
                        $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($current_password === $current_user['password']) {
                            // Store new password as plain text (no hashing)
                            $query = "UPDATE users SET password = :password WHERE id = :id";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(":password", $new_password);
                            $stmt->bindParam(":id", $user['id']);
                            
                            if ($stmt->execute()) {
                                $success = 'Profile dan password berhasil diupdate!';
                            } else {
                                $error = 'Gagal mengupdate password!';
                            }
                        } else {
                            $error = 'Password lama tidak sesuai!';
                        }
                    }
                } else {
                    $success = 'Profile berhasil diupdate!';
                }
                
                    // Update session
                    $_SESSION['nama_lengkap'] = $nama_lengkap;
                    $_SESSION['username'] = $username;
                    $user['nama_lengkap'] = $nama_lengkap;
                    $user['username'] = $username;
                    $user['email'] = $email;
                    $user['no_telp'] = $no_telp;
                    $user['alamat'] = $alamat;
                } else {
                    $error = 'Gagal mengupdate profile!';
                }
            }
        } catch (Exception $e) {
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    }
}

// Ambil data user lengkap dari database
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(":id", $user['id']);
$stmt->execute();
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Pastikan $user_data valid, jika tidak gunakan data dari session
if (!$user_data) {
    $user_data = $user;
    $user_data['created_at'] = date('Y-m-d H:i:s');
    $user_data['updated_at'] = date('Y-m-d H:i:s');
}
?>

<?php include 'includes/header.php'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <h1 class="display-5 fw-bold">Profile Saya</h1>
                    <p class="lead text-muted">Kelola Informasi Pribadi Dan Akun Anda</p>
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
                <div class="col-lg-4 mb-4">
                    <!-- Profile Card -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body text-center p-4">
                            <div class="bg-primary bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 100px; height: 100px;">
                                <i class="fas fa-user fa-3x"></i>
                            </div>
                            <h5 class="card-title fw-bold"><?php echo htmlspecialchars($user_data['nama_lengkap'] ?? 'A/N'); ?></h5>
                            <p class="text-muted mb-2">@<?php echo htmlspecialchars($user_data['username'] ?? 'A/N'); ?></p>
                            <?php if (isset($user_data['role']) && $user_data['role'] == 'admin'): ?>
                            <span class="badge bg-danger">
                                <?php echo ucfirst($user_data['role']); ?>
                            </span>
                            <?php endif; ?>
                            
                            <hr class="my-3">
                            
                            <div class="text-start">
                                <div class="mb-2">
                                    <small class="text-muted">Member sejak</small><br>
                                    <strong><?php echo isset($user_data['created_at']) ? date('d F Y', strtotime($user_data['created_at'])) : 'A/N'; ?></strong>
                                </div>
                                
                                <div class="mb-2">
                                    <small class="text-muted">Terakhir update</small><br>
                                    <strong><?php echo isset($user_data['updated_at']) ? date('d F Y H:i', strtotime($user_data['updated_at'])) : 'A/N'; ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-8">
                    <!-- Profile Form -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="text-center mb-4">
                                <div class="position-relative d-inline-block">
                                    <i class="fas fa-user-circle fa-4x text-primary mb-3"></i>
                                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                                        <div class="position-absolute top-0 start-100 translate-middle">
                                            <span class="badge bg-danger fs-6">
                                                ADMIN
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <h3 class="fw-bold"><?php echo htmlspecialchars($user['nama_lengkap']); ?></h3>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($user_data['email'] ?? 'A/N'); ?>
                                </p>
                            </div>
                            
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" 
                                                   value="<?php echo htmlspecialchars($user_data['nama_lengkap'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="username" class="form-label">Username</label>
                                            <input type="text" class="form-control" id="username" name="username"
                                                   value="<?php echo htmlspecialchars($user_data['username'] ?? ''); ?>" required>
                                            <small class="text-muted"></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="no_telp" class="form-label">No. Telepon</label>
                                            <input type="tel" class="form-control" id="no_telp" name="no_telp" 
                                                   value="<?php echo htmlspecialchars($user_data['no_telp'] ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="alamat" class="form-label">Alamat</label>
                                    <textarea class="form-control" id="alamat" name="alamat" rows="3"><?php echo htmlspecialchars($user_data['alamat'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Update Profile
                                    </button>
                                </div>
                            </form>
                            
                            <hr class="my-4">
                            
                            <!-- Change Password Form -->
                            <div class="card border-0 bg-light">
                                <div class="card-body p-4">
                                    <h6 class="fw-bold mb-4">
                                        <i class="fas fa-lock me-2"></i>Ubah Password
                                    </h6>
                                    
                                    <form method="POST" action="">
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="current_password" class="form-label fw-semibold">
                                                        <i class="fas fa-key me-1"></i>Password Lama
                                                    </label>
                                                    <input type="password" class="form-control" id="current_password" name="current_password" 
                                                           placeholder="">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="new_password" class="form-label fw-semibold">
                                                        <i class="fas fa-lock me-1"></i>Password Baru
                                                    </label>
                                                    <input type="password" class="form-control" id="new_password" name="new_password" 
                                                           placeholder="">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="mb-3">
                                                    <label for="confirm_password" class="form-label fw-semibold">
                                                        <i class="fas fa-check-double me-1"></i>Konfirmasi Password
                                                    </label>
                                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                                           placeholder="">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center mt-4">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                Kosongkan field password jika tidak ingin mengubah password
                                            </small>
                                            <button type="submit" class="btn btn-outline-primary">
                                                <i class="fas fa-key me-2"></i>Ubah Password
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
