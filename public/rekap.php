<?php
require_once '../backend/config.php';
if (!isLoggedIn() || $_SESSION['user_role'] != 'admin') {
    redirect('login.php');
}

require_once '_navbar.php';

// Filter parameters
$divisi_filter = $_GET['divisi'] ?? '';
$tahun_filter = $_GET['tahun'] ?? date('Y');
$bulan_filter = $_GET['bulan'] ?? '';

// Get divisi list for filter
$divisi_list = $pdo->query("SELECT nama_divisi FROM divisi")->fetchAll(PDO::FETCH_COLUMN);

// Build query based on filters
$where_conditions = [];
$params = [];

if ($divisi_filter) {
    $where_conditions[] = "u.divisi = ?";
    $params[] = $divisi_filter;
}

if ($bulan_filter) {
    $where_conditions[] = "MONTH(a.tanggal) = ?";
    $params[] = $bulan_filter;
    $where_conditions[] = "YEAR(a.tanggal) = ?";
    $params[] = $tahun_filter;
} else {
    $where_conditions[] = "YEAR(a.tanggal) = ?";
    $params[] = $tahun_filter;
}

$where_clause = $where_conditions ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Get rekap data
try {
    $stmt = $pdo->prepare("
        SELECT 
            u.divisi,
            u.nama as mahasiswa_nama,
            u.nim,
            COUNT(a.id) as total_absensi,
            SUM(CASE WHEN a.status = 'hadir' THEN 1 ELSE 0 END) as total_hadir,
            SUM(CASE WHEN a.status = 'izin' THEN 1 ELSE 0 END) as total_izin,
            SUM(CASE WHEN a.status = 'sakit' THEN 1 ELSE 0 END) as total_sakit,
            SUM(CASE WHEN a.status = 'alpha' THEN 1 ELSE 0 END) as total_alpha,
            (SELECT COUNT(*) FROM laporan l WHERE l.user_id = u.id) as total_laporan,
            (SELECT COUNT(*) FROM laporan l WHERE l.user_id = u.id AND l.status = 'diterima') as laporan_diterima
        FROM users u
        LEFT JOIN absensi a ON u.id = a.user_id
        WHERE u.role = 'mahasiswa'
        " . ($divisi_filter ? " AND u.divisi = ?" : "") . "
        GROUP BY u.id, u.divisi, u.nama, u.nim
        ORDER BY u.divisi, u.nama
    ");
    
    $stmt_params = $divisi_filter ? [$divisi_filter] : [];
    $stmt->execute($stmt_params);
    $rekap_data = $stmt->fetchAll();
    
} catch (Exception $e) {
    $rekap_data = [];
    $_SESSION['error'] = "Error mengambil data rekap: " . $e->getMessage();
}

// Get statistics
$total_mahasiswa = count($rekap_data);
$total_hadir_all = array_sum(array_column($rekap_data, 'total_hadir'));
$total_izin_all = array_sum(array_column($rekap_data, 'total_izin'));
$total_laporan_all = array_sum(array_column($rekap_data, 'total_laporan'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Data - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <h1 style="margin-bottom: 30px; color: white;">Rekap Data Magang</h1>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <!-- Filter Section -->
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Filter Data</h3>
            </div>
            <div class="card-body">
                <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
                    <div class="form-group">
                        <label>Divisi</label>
                        <select name="divisi" class="form-control">
                            <option value="">Semua Divisi</option>
                            <?php foreach ($divisi_list as $divisi): ?>
                                <option value="<?php echo $divisi; ?>" <?php echo $divisi_filter == $divisi ? 'selected' : ''; ?>>
                                    <?php echo $divisi; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Tahun</label>
                        <select name="tahun" class="form-control">
                            <?php for ($year = date('Y'); $year >= 2020; $year--): ?>
                                <option value="<?php echo $year; ?>" <?php echo $tahun_filter == $year ? 'selected' : ''; ?>>
                                    <?php echo $year; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Bulan (Opsional)</label>
                        <select name="bulan" class="form-control">
                            <option value="">Semua Bulan</option>
                            <?php 
                            $bulan_list = [
                                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                                '04' => 'April', '05' => 'Mei', '06' => 'Juni',
                                '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
                                '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
                            ];
                            foreach ($bulan_list as $num => $name): ?>
                                <option value="<?php echo $num; ?>" <?php echo $bulan_filter == $num ? 'selected' : ''; ?>>
                                    <?php echo $name; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" class="btn btn-primary">Terapkan Filter</button>
                        <a href="rekap.php" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_mahasiswa; ?></div>
                <div class="stat-label">Total Mahasiswa</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_hadir_all; ?></div>
                <div class="stat-label">Total Kehadiran</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_izin_all; ?></div>
                <div class="stat-label">Total Izin</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_laporan_all; ?></div>
                <div class="stat-label">Total Laporan</div>
            </div>
        </div>
        
        <!-- Rekap Table -->
        <div class="card">
            <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; color: white;">Rekap Data Mahasiswa</h3>
            <a href="export_pdf.php?type=rekap&divisi=<?php echo urlencode($divisi_filter); ?>&tahun=<?php echo urlencode($tahun_filter); ?>&bulan=<?php echo urlencode($bulan_filter); ?>" 
               class="btn btn-success">
                📄 Export PDF
            </a>
            </div>
            <div class="card-body">
                <?php if (!empty($rekap_data)): ?>
                    <div style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Divisi</th>
                                    <th>Nama Mahasiswa</th>
                                    <th>NIM</th>
                                    <th>Total Hadir</th>
                                    <th>Total Izin</th>
                                    <th>Total Sakit</th>
                                    <th>Total Alpha</th>
                                    <th>Total Laporan</th>
                                    <th>Laporan Diterima</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rekap_data as $data): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($data['divisi']); ?></td>
                                    <td><?php echo htmlspecialchars($data['mahasiswa_nama']); ?></td>
                                    <td><?php echo htmlspecialchars($data['nim']); ?></td>
                                    <td>
                                        <span style="color: #28a745; font-weight: bold;"><?php echo $data['total_hadir']; ?></span>
                                    </td>
                                    <td>
                                        <span style="color: #ffc107;"><?php echo $data['total_izin']; ?></span>
                                    </td>
                                    <td>
                                        <span style="color: #17a2b8;"><?php echo $data['total_sakit']; ?></span>
                                    </td>
                                    <td>
                                        <span style="color: #dc3545;"><?php echo $data['total_alpha']; ?></span>
                                    </td>
                                    <td><?php echo $data['total_laporan']; ?></td>
                                    <td>
                                        <span style="color: #28a745;"><?php echo $data['laporan_diterima']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total_absensi = $data['total_hadir'] + $data['total_izin'] + $data['total_sakit'] + $data['total_alpha'];
                                        $persentase = $total_absensi > 0 ? round(($data['total_hadir'] / $total_absensi) * 100, 1) : 0;
                                        ?>
                                        <span style="font-weight: bold; color: <?php echo $persentase >= 80 ? '#28a745' : ($persentase >= 60 ? '#ffc107' : '#dc3545'); ?>">
                                            <?php echo $persentase; ?>%
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">Tidak ada data untuk filter yang dipilih</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Chart Overview -->
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Grafik Overview</h3>
            </div>
            <div class="card-body">
                <canvas id="overviewChart" width="400" height="200"></canvas>
            </div>
        </div>
        
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            // Overview Chart
            const ctx = document.getElementById('overviewChart').getContext('2d');
            const overviewChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Hadir', 'Izin', 'Sakit', 'Alpha'],
                    datasets: [{
                        label: 'Total',
                        data: [
                            <?php echo $total_hadir_all; ?>,
                            <?php echo $total_izin_all; ?>,
                            <?php echo array_sum(array_column($rekap_data, 'total_sakit')); ?>,
                            <?php echo array_sum(array_column($rekap_data, 'total_alpha')); ?>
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
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        </script>
    </div>
</body>
</html>