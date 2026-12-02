<?php
require_once '../backend/config.php';
if (!isLoggedIn() || $_SESSION['user_role'] != 'admin') {
    redirect('login.php');
}

require_once '_navbar.php';

// Filter parameters
$role_filter = $_GET['role'] ?? '';
$divisi_filter = $_GET['divisi'] ?? '';
$status_filter = $_GET['status'] ?? '';
$show_unassigned = $_GET['show_unassigned'] ?? '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_user') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$_POST['user_id']]);
        $_SESSION['success'] = "User berhasil dihapus!";
    } elseif ($_POST['action'] === 'update_user') {
        $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ?, role = ?, divisi = ?, status_magang = ? WHERE id = ?");
        $stmt->execute([
            $_POST['nama'],
            $_POST['email'],
            $_POST['role'],
            $_POST['divisi'],
            $_POST['status_magang'],
            $_POST['user_id']
        ]);
        $_SESSION['success'] = "User berhasil diupdate!";
    }
    
    // Redirect to clear POST data
    header("Location: admin_panel.php?" . http_build_query($_GET));
    exit;
}

// Build query based on filters
$where_conditions = [];
$params = [];

if ($role_filter) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

if ($divisi_filter) {
    $where_conditions[] = "divisi = ?";
    $params[] = $divisi_filter;
}

if ($status_filter) {
    $where_conditions[] = "status_magang = ?";
    $params[] = $status_filter;
}

// Filter untuk mahasiswa tanpa divisi
if ($show_unassigned) {
    $where_conditions[] = "role = 'mahasiswa' AND (divisi IS NULL OR divisi = '')";
}

$where_clause = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get filtered users
$query = "SELECT * FROM users $where_clause ORDER BY role, nama";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get filter options
$divisi_list = $pdo->query("SELECT nama_divisi FROM divisi")->fetchAll(PDO::FETCH_COLUMN);
$role_list = $pdo->query("SELECT DISTINCT role FROM users")->fetchAll(PDO::FETCH_COLUMN);

// Count mahasiswa tanpa divisi
$unassigned_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa' AND (divisi IS NULL OR divisi = '')")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <h1 style="margin-bottom: 30px; color: white;">Admin Panel - Manajemen User</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <!-- Peringatan Mahasiswa tanpa Divisi -->
        <?php if ($unassigned_count > 0 && !$show_unassigned): ?>
            <div class="alert alert-warning" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    ⚠️ Ada <strong><?php echo $unassigned_count; ?> mahasiswa</strong> yang belum di-assign ke divisi!
                </div>
                <a href="admin_panel.php?show_unassigned=1" class="btn btn-warning btn-sm">Lihat Semua</a>
            </div>
        <?php endif; ?>
        
        <!-- Filter Section -->
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Filter User</h3>
            </div>
            <div class="card-body">
                <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" class="form-control">
                            <option value="">Semua Role</option>
                            <?php foreach ($role_list as $role): ?>
                                <option value="<?php echo $role; ?>" <?php echo $role_filter == $role ? 'selected' : ''; ?>>
                                    <?php echo ucfirst($role); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Divisi</label>
                        <select name="divisi" class="form-control">
                            <option value="">Semua Divisi</option>
                            <option value="unassigned" <?php echo $divisi_filter == 'unassigned' ? 'selected' : ''; ?>>Belum di-Assign</option>
                            <?php foreach ($divisi_list as $divisi): ?>
                                <option value="<?php echo $divisi; ?>" <?php echo $divisi_filter == $divisi ? 'selected' : ''; ?>>
                                    <?php echo $divisi; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Status Magang</label>
                        <select name="status" class="form-control">
                            <option value="">Semua Status</option>
                            <option value="aktif" <?php echo $status_filter == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="selesai" <?php echo $status_filter == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                        <a href="admin_panel.php" class="btn btn-secondary">Reset</a>
                        <?php if ($unassigned_count > 0): ?>
                            <a href="admin_panel.php?show_unassigned=1" class="btn btn-warning">Tampilkan Belum di-Assign</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($users); ?></div>
                <div class="stat-label">Total User</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php echo count(array_filter($users, function($user) { return $user['role'] === 'mahasiswa'; })); ?>
                </div>
                <div class="stat-label">Mahasiswa</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php echo count(array_filter($users, function($user) { return $user['role'] === 'pembimbing'; })); ?>
                </div>
                <div class="stat-label">Pembimbing</div>
            </div>
            <div class="stat-card" style="<?php echo $unassigned_count > 0 ? 'border: 2px solid #ffc107; background: #fffbf0;' : ''; ?>">
                <div class="stat-number" style="color: <?php echo $unassigned_count > 0 ? '#e74c3c' : '#2ecc71'; ?>">
                    <?php echo $unassigned_count; ?>
                </div>
                <div class="stat-label">Belum di-Assign</div>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; color: white;">
                    <?php if ($show_unassigned): ?>
                        Mahasiswa Belum di-Assign ke Divisi (<?php echo count($users); ?>)
                    <?php else: ?>
                        Daftar User (<?php echo count($users); ?> user)
                    <?php endif; ?>
                </h3>
                <div>
                    <a href="export_csv.php?type=users&role=<?php echo $role_filter; ?>&divisi=<?php echo $divisi_filter; ?>&status=<?php echo $status_filter; ?>" 
                       class="btn btn-success">Export Excel</a>
                </div>
            </div>
            <div class="card-body">
                <?php if (!empty($users)): ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Divisi</th>
                                    <th>Status</th>
                                    <th>Tanggal Daftar</th>
                                    <th style="width: 150px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): 
                                    $is_unassigned = $user['role'] === 'mahasiswa' && (empty($user['divisi']) || $user['divisi'] === NULL);
                                ?>
                                <tr style="<?php echo $is_unassigned ? 'background: #fffbf0; border-left: 4px solid #ffc107;' : ''; ?>">
                                    <td>
                                        <input type="text" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" 
                                               class="form-control <?php echo $is_unassigned ? 'input-warning' : ''; ?>" 
                                               form="form-<?php echo $user['id']; ?>" required>
                                        <?php if ($is_unassigned): ?>
                                            <small style="color: #e74c3c; font-weight: bold;">⚠️ Belum di-assign</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" 
                                               class="form-control" form="form-<?php echo $user['id']; ?>" required>
                                    </td>
                                    <td>
                                        <select name="role" class="form-control" form="form-<?php echo $user['id']; ?>">
                                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            <option value="pembimbing" <?php echo $user['role'] == 'pembimbing' ? 'selected' : ''; ?>>Pembimbing</option>
                                            <option value="mahasiswa" <?php echo $user['role'] == 'mahasiswa' ? 'selected' : ''; ?>>Mahasiswa</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="divisi" class="form-control <?php echo $is_unassigned ? 'input-warning' : ''; ?>" 
                                                form="form-<?php echo $user['id']; ?>">
                                            <option value="">Pilih Divisi</option>
                                            <?php foreach ($divisi_list as $divisi): ?>
                                                <option value="<?php echo htmlspecialchars($divisi); ?>" 
                                                        <?php echo $user['divisi'] == $divisi ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($divisi); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($is_unassigned): ?>
                                            <small style="color: #e74c3c;">Pilih divisi untuk mahasiswa ini</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <select name="status_magang" class="form-control" form="form-<?php echo $user['id']; ?>">
                                            <option value="aktif" <?php echo $user['status_magang'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                            <option value="selesai" <?php echo $user['status_magang'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                        </select>
                                    </td>
                                    <td>
                                        <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <form id="form-<?php echo $user['id']; ?>" method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="action" value="update_user" 
                                                        class="btn btn-success btn-sm">
                                                    <?php echo $is_unassigned ? 'Assign' : 'Update'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="action" value="delete_user" class="btn btn-danger btn-sm" 
                                                        onclick="return confirm('Yakin hapus user <?php echo htmlspecialchars($user['nama']); ?>?')">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 20px;">
                        <?php if ($show_unassigned): ?>
                            🎉 Selamat! Semua mahasiswa sudah di-assign ke divisi.
                        <?php else: ?>
                            Tidak ada user yang ditemukan dengan filter yang dipilih
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>