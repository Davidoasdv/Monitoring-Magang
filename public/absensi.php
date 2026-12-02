<?php
require_once '../backend/config.php';
if (!isLoggedIn() || $_SESSION['user_role'] != 'mahasiswa') {
    redirect('login.php');
}

require_once '_navbar.php';

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Handle absensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'checkin') {
        $stmt = $pdo->prepare("INSERT INTO absensi (user_id, tanggal, jam_masuk, status) VALUES (?, ?, NOW(), 'hadir')");
        $stmt->execute([$user_id, $today]);
        $_SESSION['success'] = "Check-in berhasil!";
    } elseif ($_POST['action'] === 'checkout') {
        $stmt = $pdo->prepare("UPDATE absensi SET jam_pulang = NOW() WHERE user_id = ? AND tanggal = ?");
        $stmt->execute([$user_id, $today]);
        $_SESSION['success'] = "Check-out berhasil!";
    } elseif ($_POST['action'] === 'izin') {
        $stmt = $pdo->prepare("INSERT INTO absensi (user_id, tanggal, status, keterangan) VALUES (?, ?, 'izin', ?)");
        $stmt->execute([$user_id, $today, $_POST['keterangan']]);
        $_SESSION['success'] = "Izin berhasil diajukan!";
    }
}

// Get today's attendance
$today_attendance = $pdo->prepare("SELECT * FROM absensi WHERE user_id = ? AND tanggal = ?");
$today_attendance->execute([$user_id, $today]);
$today_attendance = $today_attendance->fetch();

// Get all attendance history
$attendance_history = $pdo->prepare("SELECT * FROM absensi WHERE user_id = ? ORDER BY tanggal DESC LIMIT 30");
$attendance_history->execute([$user_id]);
$attendance_history = $attendance_history->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <h1 style="margin-bottom: 30px; color: white;">Sistem Absensi</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Absensi Hari Ini (<?php echo date('d/m/Y'); ?>)</h3>
            </div>
            <div class="card-body">
                <?php if (!$today_attendance): ?>
                    <div style="text-align: center; padding: 30px;">
                        <p style="margin-bottom: 20px;">Belum ada absensi hari ini</p>
                        <form method="POST" style="display: inline-block; margin: 0 10px;">
                            <input type="hidden" name="action" value="checkin">
                            <button type="submit" class="btn btn-primary btn-lg">Check-in</button>
                        </form>
                        <button type="button" class="btn btn-warning btn-lg" onclick="showIzinForm()">Izin</button>
                    </div>
                    
                    <div id="izinForm" style="display: none; margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                        <form method="POST">
                            <input type="hidden" name="action" value="izin">
                            <div class="form-group">
                                <label>Keterangan Izin</label>
                                <textarea name="keterangan" class="form-control" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-warning">Ajukan Izin</button>
                            <button type="button" class="btn btn-secondary" onclick="hideIzinForm()">Batal</button>
                        </form>
                    </div>
                    
                <?php elseif ($today_attendance && !$today_attendance['jam_pulang'] && $today_attendance['status'] == 'hadir'): ?>
                    <div style="text-align: center; padding: 30px;">
                        <p style="margin-bottom: 20px;">Anda sudah check-in pada <?php echo date('H:i', strtotime($today_attendance['jam_masuk'])); ?></p>
                        <form method="POST">
                            <input type="hidden" name="action" value="checkout">
                            <button type="submit" class="btn btn-success btn-lg">Check-out</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 30px;">
                        <p>Absensi hari ini sudah selesai</p>
                        <?php if ($today_attendance['status'] == 'hadir'): ?>
                            <p>Check-in: <?php echo date('H:i', strtotime($today_attendance['jam_masuk'])); ?></p>
                            <p>Check-out: <?php echo date('H:i', strtotime($today_attendance['jam_pulang'])); ?></p>
                        <?php else: ?>
                            <p>Status: <?php echo ucfirst($today_attendance['status']); ?></p>
                            <p>Keterangan: <?php echo htmlspecialchars($today_attendance['keterangan']); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Riwayat Absensi (30 Hari Terakhir)</h3>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jam Masuk</th>
                            <th>Jam Pulang</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendance_history as $attendance): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($attendance['tanggal'])); ?></td>
                            <td><?php echo $attendance['jam_masuk'] ? date('H:i', strtotime($attendance['jam_masuk'])) : '-'; ?></td>
                            <td><?php echo $attendance['jam_pulang'] ? date('H:i', strtotime($attendance['jam_pulang'])) : '-'; ?></td>
                            <td>
                                <span style="padding: 5px 10px; border-radius: 15px; font-size: 12px; 
                                    background: <?php 
                                        switch($attendance['status']) {
                                            case 'hadir': echo '#28a745'; break;
                                            case 'izin': echo '#ffc107'; break;
                                            case 'sakit': echo '#17a2b8'; break;
                                            default: echo '#dc3545';
                                        }
                                    ?>; color: white;">
                                    <?php echo ucfirst($attendance['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($attendance['keterangan'] ?? '-'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function showIzinForm() {
            document.getElementById('izinForm').style.display = 'block';
        }
        
        function hideIzinForm() {
            document.getElementById('izinForm').style.display = 'none';
        }
    </script>
</body>
</html>