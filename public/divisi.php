<?php
require_once '../backend/config.php';
if (!isLoggedIn() || $_SESSION['user_role'] != 'admin') {
    redirect('login.php');
}

require_once '_navbar.php';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_divisi') {
        $nama_divisi = trim($_POST['nama_divisi']);
        $kuota = (int)$_POST['kuota'];
        
        $stmt = $pdo->prepare("INSERT INTO divisi (nama_divisi, kuota) VALUES (?, ?)");
        $stmt->execute([$nama_divisi, $kuota]);
        $_SESSION['success'] = "Divisi berhasil ditambahkan!";
        
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_divisi') {
        $stmt = $pdo->prepare("DELETE FROM divisi WHERE id = ?");
        $stmt->execute([$_POST['divisi_id']]);
        $_SESSION['success'] = "Divisi berhasil dihapus!";
        
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update_kuota') {
        $divisi_id = $_POST['divisi_id'];
        $kuota_baru = (int)$_POST['kuota'];
        
        // Cek apakah kuota baru valid (tidak kurang dari mahasiswa yang sudah ada)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total_mahasiswa 
            FROM users 
            WHERE divisi = (SELECT nama_divisi FROM divisi WHERE id = ?) 
            AND role = 'mahasiswa'
        ");
        $stmt->execute([$divisi_id]);
        $total_mahasiswa = $stmt->fetch()['total_mahasiswa'];
        
        if ($kuota_baru >= $total_mahasiswa) {
            $stmt = $pdo->prepare("UPDATE divisi SET kuota = ? WHERE id = ?");
            $stmt->execute([$kuota_baru, $divisi_id]);
            $_SESSION['success'] = "Kuota divisi berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Kuota tidak boleh kurang dari jumlah mahasiswa yang sudah terdaftar ($total_mahasiswa mahasiswa)!";
        }
    }
}

// Get all divisi dengan info lengkap
$divisi = $pdo->query("
    SELECT d.*, 
           COUNT(u.id) as total_mahasiswa,
           (d.kuota - COUNT(u.id)) as sisa_kuota
    FROM divisi d 
    LEFT JOIN users u ON d.nama_divisi = u.divisi AND u.role = 'mahasiswa' 
    GROUP BY d.id 
    ORDER BY d.nama_divisi
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Divisi - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .kuota-container {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 10px;
            align-items: center;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .kuota-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .kuota-info {
            font-size: 14px;
            color: #666;
        }
        .progress-bar {
            height: 6px;
            background: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 5px;
        }
        .progress-fill {
            height: 100%;
            background: #28a745;
            transition: width 0.3s;
        }
        .progress-warning {
            background: #ffc107;
        }
        .progress-danger {
            background: #dc3545;
        }
    </style>
</head>
<body>
    <div class="dashboard">
        <h1 style="margin-bottom: 30px; color: white;">Manajemen Divisi</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <!-- Form Tambah Divisi -->
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Tambah Divisi Baru</h3>
            </div>
            <div class="card-body">
                <form method="POST" style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: end;">
                    <input type="hidden" name="action" value="add_divisi">
                    <div class="form-group">
                        <label>Nama Divisi</label>
                        <input type="text" name="nama_divisi" class="form-control" required 
                               placeholder="Masukkan nama divisi">
                    </div>
                    <div class="form-group">
                        <label>Kuota Mahasiswa</label>
                        <input type="number" name="kuota" class="form-control" value="5" min="1" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Tambah Divisi</button>
                </form>
            </div>
        </div>
        
        <!-- Daftar Divisi -->
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Daftar Divisi</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($divisi)): ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Nama Divisi</th>
                                    <th>Kuota</th>
                                    <th>Mahasiswa</th>
                                    <th>Sisa Kuota</th>
                                    <th>Progress</th>
                                    <th style="width: 200px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($divisi as $d): 
                                    $persentase = $d['kuota'] > 0 ? round(($d['total_mahasiswa'] / $d['kuota']) * 100, 1) : 0;
                                    $progress_class = $persentase >= 90 ? 'progress-danger' : ($persentase >= 70 ? 'progress-warning' : '');
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($d['nama_divisi']); ?></strong>
                                    </td>
                                    <td>
                                        <form method="POST" class="kuota-form" style="display: inline-flex; gap: 5px;">
                                            <input type="hidden" name="action" value="update_kuota">
                                            <input type="hidden" name="divisi_id" value="<?php echo $d['id']; ?>">
                                            <input type="number" name="kuota" class="form-control" 
                                                   value="<?php echo $d['kuota']; ?>" 
                                                   min="<?php echo $d['total_mahasiswa']; ?>" 
                                                   style="width: 80px; padding: 5px; font-size: 14px;" 
                                                   required 
                                                   onchange="updateProgress(this, <?php echo $d['total_mahasiswa']; ?>)">
                                            <button type="submit" class="btn btn-success btn-sm">Update</button>
                                        </form>
                                    </td>
                                    <td><?php echo $d['total_mahasiswa']; ?></td>
                                    <td>
                                        <span style="color: <?php echo $d['sisa_kuota'] <= 0 ? '#dc3545' : '#28a745'; ?>; font-weight: bold;">
                                            <?php echo $d['sisa_kuota']; ?>
                                        </span>
                                    </td>
                                    <td style="width: 150px;">
                                        <div class="kuota-info">
                                            <?php echo $persentase; ?>%
                                            <div class="progress-bar">
                                                <div class="progress-fill <?php echo $progress_class; ?>" 
                                                     style="width: <?php echo $persentase; ?>%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="divisi_id" value="<?php echo $d['id']; ?>">
                                            <input type="hidden" name="action" value="delete_divisi">
                                            <button type="submit" class="btn btn-danger btn-sm" 
                                                    onclick="return confirm('Yakin hapus divisi <?php echo htmlspecialchars($d['nama_divisi']); ?>?')"
                                                    <?php echo $d['total_mahasiswa'] > 0 ? 'disabled title="Tidak bisa hapus divisi yang sudah memiliki mahasiswa"' : ''; ?>>
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">Belum ada divisi terdaftar</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Statistik Kuota -->
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Statistik Kuota</h3>
            </div>
            <div class="card-body">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($divisi); ?></div>
                        <div class="stat-label">Total Divisi</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?php echo array_sum(array_column($divisi, 'total_mahasiswa')); ?>
                        </div>
                        <div class="stat-label">Total Mahasiswa</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?php echo array_sum(array_column($divisi, 'kuota')); ?>
                        </div>
                        <div class="stat-label">Total Kuota</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?php echo array_sum(array_column($divisi, 'sisa_kuota')); ?>
                        </div>
                        <div class="stat-label">Sisa Kuota</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Validasi form update kuota
        document.querySelectorAll('.kuota-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const kuotaInput = this.querySelector('input[name="kuota"]');
                const minKuota = parseInt(kuotaInput.getAttribute('min'));
                const newKuota = parseInt(kuotaInput.value);
                
                if (newKuota < minKuota) {
                    e.preventDefault();
                    alert(`Kuota tidak boleh kurang dari ${minKuota} (jumlah mahasiswa saat ini)`);
                    kuotaInput.focus();
                    return false;
                }
                
                return true;
            });
        });

        // Update progress bar secara real-time
        function updateProgress(input, totalMahasiswa) {
            const newKuota = parseInt(input.value);
            const persentase = newKuota > 0 ? Math.round((totalMahasiswa / newKuota) * 100) : 0;
            
            const row = input.closest('tr');
            const progressFill = row.querySelector('.progress-fill');
            const progressText = row.querySelector('.kuota-info');
            const sisaKuotaCell = row.querySelector('td:nth-child(4) span');
            
            // Update progress bar
            progressFill.style.width = persentase + '%';
            
            // Update progress class
            progressFill.className = 'progress-fill';
            if (persentase >= 90) {
                progressFill.classList.add('progress-danger');
            } else if (persentase >= 70) {
                progressFill.classList.add('progress-warning');
            }
            
            // Update text
            progressText.innerHTML = `${persentase}% 
                <div class="progress-bar">
                    <div class="progress-fill ${persentase >= 90 ? 'progress-danger' : (persentase >= 70 ? 'progress-warning' : '')}" 
                         style="width: ${persentase}%"></div>
                </div>`;
            
            // Update sisa kuota
            const sisaKuota = newKuota - totalMahasiswa;
            sisaKuotaCell.textContent = sisaKuota;
            sisaKuotaCell.style.color = sisaKuota <= 0 ? '#dc3545' : '#28a745';
        }

        // Auto-validate on input
        document.querySelectorAll('input[name="kuota"]').forEach(input => {
            input.addEventListener('input', function() {
                const minKuota = parseInt(this.getAttribute('min'));
                const currentValue = parseInt(this.value);
                
                if (currentValue < minKuota) {
                    this.style.borderColor = '#dc3545';
                } else {
                    this.style.borderColor = '';
                }
            });
        });
    </script>
</body>
</html>