<?php
require_once '../backend/config.php';
if (!isLoggedIn()) {
    redirect('login.php');
}

require_once '_navbar.php';

// Data untuk dashboard
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Inisialisasi variabel dengan nilai default
$total_users = $total_mahasiswa = $total_pembimbing = $total_divisi = 0;
$total_bimbingan = $laporan_menunggu = 0;
$total_hadir = $total_izin = $laporan_status = 0;
$divisi_pembimbing = '';

try {
    if ($user_role == 'admin') {
        // Stats untuk admin
        $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $total_mahasiswa = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'mahasiswa'")->fetchColumn();
        $total_pembimbing = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pembimbing'")->fetchColumn();
        $total_divisi = $pdo->query("SELECT COUNT(*) FROM divisi")->fetchColumn();
        
    } elseif ($user_role == 'pembimbing') {
        // Stats untuk pembimbing
        // Dapatkan divisi pembimbing terlebih dahulu
        $stmt_divisi = $pdo->prepare("SELECT divisi FROM users WHERE id = ?");
        $stmt_divisi->execute([$user_id]);
        $pembimbing_data = $stmt_divisi->fetch();
        
        if ($pembimbing_data && !empty($pembimbing_data['divisi'])) {
            $divisi_pembimbing = $pembimbing_data['divisi'];
            
            // Hitung total mahasiswa bimbingan
            $stmt_bimbingan = $pdo->prepare("SELECT COUNT(*) FROM users WHERE divisi = ? AND role = 'mahasiswa'");
            $stmt_bimbingan->execute([$divisi_pembimbing]);
            $total_bimbingan = $stmt_bimbingan->fetchColumn();
            
            // Hitung laporan menunggu
            $stmt_laporan = $pdo->prepare("SELECT COUNT(*) FROM laporan WHERE status = 'dikirim' AND user_id IN (SELECT id FROM users WHERE divisi = ?)");
            $stmt_laporan->execute([$divisi_pembimbing]);
            $laporan_menunggu = $stmt_laporan->fetchColumn();
            
        } else {
            throw new Exception("Pembimbing tidak memiliki divisi yang ditentukan");
        }
        
    } elseif ($user_role == 'mahasiswa') {
        // Stats untuk mahasiswa
        $stmt_hadir = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE user_id = ? AND status = 'hadir'");
        $stmt_hadir->execute([$user_id]);
        $total_hadir = $stmt_hadir->fetchColumn();
        
        $stmt_izin = $pdo->prepare("SELECT COUNT(*) FROM absensi WHERE user_id = ? AND status = 'izin'");
        $stmt_izin->execute([$user_id]);
        $total_izin = $stmt_izin->fetchColumn();
        
        $stmt_laporan = $pdo->prepare("SELECT status FROM laporan WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt_laporan->execute([$user_id]);
        $laporan_data = $stmt_laporan->fetch();
        $laporan_status = $laporan_data ? $laporan_data['status'] : 'Belum Upload';
    }
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $_SESSION['error'] = "Terjadi kesalahan dalam mengambil data dashboard: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="dashboard">
        <h1 style="margin-bottom: 30px; color: white;">Dashboard <?php echo ucfirst($user_role); ?></h1>
        
        <!-- Tampilkan error jika ada -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($user_role == 'admin'): ?>
            <!-- Dashboard Admin -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total Pengguna</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_mahasiswa; ?></div>
                    <div class="stat-label">Mahasiswa</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_pembimbing; ?></div>
                    <div class="stat-label">Pembimbing</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_divisi; ?></div>
                    <div class="stat-label">Divisi</div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Aktivitas Terbaru</h3>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $activities = $pdo->query("SELECT a.*, u.nama FROM activity_log a JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT 10")->fetchAll();
                    } catch (Exception $e) {
                        $activities = [];
                        echo "<div class='alert alert-error'>Error mengambil aktivitas: " . $e->getMessage() . "</div>";
                    }
                    ?>
                    
                    <?php if (!empty($activities)): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Aktivitas</th>
                                <th>IP Address</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activities as $activity): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($activity['nama']); ?></td>
                                <td><?php echo htmlspecialchars($activity['activity']); ?></td>
                                <td><?php echo htmlspecialchars($activity['ip_address']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">Tidak ada aktivitas terbaru</p>
                    <?php endif; ?>
                </div>
            </div>
            
        <?php elseif ($user_role == 'pembimbing'): ?>
            <!-- Dashboard Pembimbing -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_bimbingan; ?></div>
                    <div class="stat-label">Mahasiswa Bimbingan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $laporan_menunggu; ?></div>
                    <div class="stat-label">Laporan Menunggu</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $divisi_pembimbing ?: '-'; ?></div>
                    <div class="stat-label">Divisi</div>
                </div>
            </div>
            
            <!-- Informasi Pembimbing -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Informasi Pembimbing</h3>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: auto 1fr; gap: 10px; align-items: center;">
                        <strong>Nama:</strong>
                        <span><?php echo htmlspecialchars($_SESSION['user_nama']); ?></span>
                        
                        <strong>Email:</strong>
                        <span><?php echo htmlspecialchars($_SESSION['user_email']); ?></span>
                        
                        <strong>Divisi:</strong>
                        <span><?php echo $divisi_pembimbing ?: 'Belum ditentukan'; ?></span>
                        
                        <strong>Total Mahasiswa:</strong>
                        <span><?php echo $total_bimbingan; ?> orang</span>
                    </div>
                </div>
            </div>
            
            <!-- Daftar Mahasiswa Bimbingan -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Daftar Mahasiswa Bimbingan</h3>
                </div>
                <div class="card-body">
                    <?php if ($divisi_pembimbing): ?>
                        <?php
                        try {
                            $stmt_mahasiswa = $pdo->prepare("
                                SELECT u.id, u.nama, u.nim, u.jurusan, u.status_magang,
                                       (SELECT COUNT(*) FROM absensi a WHERE a.user_id = u.id AND a.status = 'hadir') as total_hadir,
                                       (SELECT COUNT(*) FROM laporan l WHERE l.user_id = u.id AND l.status = 'dikirim') as laporan_menunggu
                                FROM users u 
                                WHERE u.divisi = ? AND u.role = 'mahasiswa'
                                ORDER BY u.nama
                            ");
                            $stmt_mahasiswa->execute([$divisi_pembimbing]);
                            $mahasiswa_list = $stmt_mahasiswa->fetchAll();
                        } catch (Exception $e) {
                            $mahasiswa_list = [];
                            echo "<div class='alert alert-error'>Error mengambil data mahasiswa: " . $e->getMessage() . "</div>";
                        }
                        ?>
                        
                        <?php if (!empty($mahasiswa_list)): ?>
                        <div style="overflow-x: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>NIM</th>
                                        <th>Jurusan</th>
                                        <th>Status</th>
                                        <th>Total Hadir</th>
                                        <th>Laporan Menunggu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mahasiswa_list as $mhs): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($mhs['nama']); ?></td>
                                        <td><?php echo htmlspecialchars($mhs['nim']); ?></td>
                                        <td><?php echo htmlspecialchars($mhs['jurusan']); ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $mhs['status_magang'] == 'aktif' ? 'status-active' : 'status-inactive'; ?>">
                                                <?php echo ucfirst($mhs['status_magang']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $mhs['total_hadir']; ?> hari</td>
                                        <td>
                                            <?php if ($mhs['laporan_menunggu'] > 0): ?>
                                                <span style="color: #dc3545; font-weight: bold;">
                                                    <?php echo $mhs['laporan_menunggu']; ?> laporan
                                                </span>
                                            <?php else: ?>
                                                <span style="color: #28a745;">Tidak ada</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                            <p style="text-align: center; color: #666;">Belum ada mahasiswa di divisi ini</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: #666;">Pembimbing belum memiliki divisi</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Grafik Kehadiran REAL dari Database -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Grafik Kehadiran Mahasiswa Bimbingan (4 Minggu Terakhir)</h3>
                </div>
                <div class="card-body">
                    <canvas id="attendanceChart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <!-- Chart Distribusi Status -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Distribusi Status Kehadiran (30 Hari Terakhir)</h3>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <script>
            // Load data REAL dari database untuk pembimbing
            fetch('../backend/chart_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        console.error('Error:', data.error);
                        // Fallback ke dummy data jika error
                        createFallbackCharts();
                        return;
                    }
                    
                    // Chart 1: Kehadiran Mingguan
                    const ctx1 = document.getElementById('attendanceChart').getContext('2d');
                    const attendanceChart = new Chart(ctx1, {
                        type: 'bar',
                        data: {
                            labels: data.weekly_attendance.labels,
                            datasets: [{
                                label: 'Total Kehadiran',
                                data: data.weekly_attendance.data,
                                backgroundColor: 'rgba(255, 107, 53, 0.8)',
                                borderColor: 'rgba(255, 107, 53, 1)',
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Jumlah Kehadiran'
                                    }
                                },
                                x: {
                                    title: {
                                        display: true,
                                        text: 'Periode Mingguan'
                                    }
                                }
                            }
                        }
                    });
                    
                    // Chart 2: Distribusi Status
                    const ctx2 = document.getElementById('statusChart').getContext('2d');
                    const statusChart = new Chart(ctx2, {
                        type: 'doughnut',
                        data: {
                            labels: ['Hadir', 'Izin', 'Sakit', 'Alpha'],
                            datasets: [{
                                data: [
                                    data.status_distribution.hadir,
                                    data.status_distribution.izin,
                                    data.status_distribution.sakit,
                                    data.status_distribution.alpha
                                ],
                                backgroundColor: [
                                    'rgba(40, 167, 69, 0.8)',
                                    'rgba(255, 193, 7, 0.8)',
                                    'rgba(23, 162, 184, 0.8)',
                                    'rgba(220, 53, 69, 0.8)'
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                },
                                title: {
                                    display: true,
                                    text: 'Distribusi Status Kehadiran'
                                }
                            }
                        }
                    });
                    
                })
                .catch(error => {
                    console.error('Error loading chart data:', error);
                    createFallbackCharts();
                });
                
            // Fallback ke dummy data jika fetch gagal
            function createFallbackCharts() {
                // Chart 1 Fallback
                const ctx1 = document.getElementById('attendanceChart').getContext('2d');
                new Chart(ctx1, {
                    type: 'bar',
                    data: {
                        labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
                        datasets: [{
                            label: 'Kehadiran',
                            data: [12, 19, 15, 17],
                            backgroundColor: 'rgba(255, 107, 53, 0.8)'
                        }]
                    }
                });
                
                // Chart 2 Fallback
                const ctx2 = document.getElementById('statusChart').getContext('2d');
                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['Hadir', 'Izin', 'Sakit', 'Alpha'],
                        datasets: [{
                            data: [45, 5, 3, 2],
                            backgroundColor: [
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(23, 162, 184, 0.8)',
                                'rgba(220, 53, 69, 0.8)'
                            ]
                        }]
                    }
                });
            }
            </script>
            
        <?php elseif ($user_role == 'mahasiswa'): ?>
            <!-- Dashboard Mahasiswa -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_hadir; ?></div>
                    <div class="stat-label">Total Hadir</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_izin; ?></div>
                    <div class="stat-label">Total Izin</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="font-size: 24px;">
                        <?php 
                        if ($laporan_status == 'Belum Upload') {
                            echo 'Belum Upload';
                        } else {
                            echo ucfirst($laporan_status);
                        }
                        ?>
                    </div>
                    <div class="stat-label">Status Laporan</div>
                </div>
            </div>
            
            <!-- Informasi Mahasiswa -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Informasi Mahasiswa</h3>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: auto 1fr; gap: 10px; align-items: center;">
                        <strong>Nama:</strong>
                        <span><?php echo htmlspecialchars($_SESSION['user_nama']); ?></span>
                        
                        <strong>NIM:</strong>
                        <span>
                            <?php 
                            try {
                                $stmt_nim = $pdo->prepare("SELECT nim FROM users WHERE id = ?");
                                $stmt_nim->execute([$user_id]);
                                $user_data = $stmt_nim->fetch();
                                echo htmlspecialchars($user_data['nim'] ?? '-');
                            } catch (Exception $e) {
                                echo '-';
                            }
                            ?>
                        </span>
                        
                        <strong>Divisi:</strong>
                        <span><?php echo htmlspecialchars($_SESSION['user_divisi'] ?? '-'); ?></span>
                        
                        <strong>Persentase Kehadiran:</strong>
                        <span>
                            <?php 
                            $total_absensi = $total_hadir + $total_izin;
                            $persentase = $total_absensi > 0 ? round(($total_hadir / $total_absensi) * 100, 1) : 0;
                            echo $persentase . '%';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Grafik Kehadiran REAL dari Database -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Riwayat Kehadiran (30 Hari Terakhir)</h3>
                </div>
                <div class="card-body">
                    <canvas id="dailyChart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Distribusi Kehadiran</h3>
                </div>
                <div class="card-body">
                    <canvas id="statusChart" width="400" height="200"></canvas>
                </div>
            </div>
            
            <!-- Aksi Cepat -->
            <div class="card">
                <div class="card-header">
                    <h3 style="margin: 0; color: white;">Aksi Cepat</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <a href="absensi.php" class="btn btn-primary" style="width: auto;">Absensi Hari Ini</a>
                        <a href="upload_laporan.php" class="btn btn-success" style="width: auto;">Upload Laporan</a>
                        <a href="export_csv.php" class="btn btn-info" style="width: auto;">Export Laporan PDF</a>
                    </div>
                </div>
            </div>
            
            <script>
            // Load data REAL untuk mahasiswa
            fetch('../backend/chart_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        console.error('Error:', data.error);
                        createFallbackCharts();
                        return;
                    }
                    
                    // Chart 1: Kehadiran Harian
                    const ctx1 = document.getElementById('dailyChart').getContext('2d');
                    const dailyChart = new Chart(ctx1, {
                        type: 'line',
                        data: {
                            labels: data.daily_attendance.labels,
                            datasets: [{
                                label: 'Kehadiran',
                                data: data.daily_attendance.data,
                                backgroundColor: 'rgba(255, 107, 53, 0.2)',
                                borderColor: 'rgba(255, 107, 53, 1)',
                                borderWidth: 2,
                                tension: 0.4,
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 1,
                                    ticks: {
                                        stepSize: 1
                                    },
                                    title: {
                                        display: true,
                                        text: 'Kehadiran (1=Hadir, 0=Absen)'
                                    }
                                }
                            }
                        }
                    });
                    
                    // Chart 2: Distribusi Status
                    const ctx2 = document.getElementById('statusChart').getContext('2d');
                    const statusChart = new Chart(ctx2, {
                        type: 'pie',
                        data: {
                            labels: ['Hadir', 'Izin', 'Sakit', 'Alpha'],
                            datasets: [{
                                data: [
                                    data.status_distribution.hadir,
                                    data.status_distribution.izin,
                                    data.status_distribution.sakit,
                                    data.status_distribution.alpha
                                ],
                                backgroundColor: [
                                    'rgba(40, 167, 69, 0.8)',
                                    'rgba(255, 193, 7, 0.8)',
                                    'rgba(23, 162, 184, 0.8)',
                                    'rgba(220, 53, 69, 0.8)'
                                ]
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                }
                            }
                        }
                    });
                    
                })
                .catch(error => {
                    console.error('Error loading chart data:', error);
                    createFallbackCharts();
                });
                
            function createFallbackCharts() {
                // Fallback implementation
                const ctx2 = document.getElementById('statusChart').getContext('2d');
                new Chart(ctx2, {
                    type: 'pie',
                    data: {
                        labels: ['Hadir', 'Izin', 'Sakit', 'Alpha'],
                        datasets: [{
                            data: [<?php echo $total_hadir; ?>, <?php echo $total_izin; ?>, 2, 1],
                            backgroundColor: [
                                'rgba(40, 167, 69, 0.8)',
                                'rgba(255, 193, 7, 0.8)',
                                'rgba(23, 162, 184, 0.8)',
                                'rgba(220, 53, 69, 0.8)'
                            ]
                        }]
                    }
                });
            }
            </script>
        <?php endif; ?>
    </div>
</body>
</html>