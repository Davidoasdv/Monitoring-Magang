<?php
session_start();
if (!isset($_SESSION['user'])) header('Location: login.php');
require_once __DIR__ . '/../backend/config.php';
$user = $_SESSION['user'];
if ($user['role'] !== 'mahasiswa') { $_SESSION['error']='Hanya mahasiswa.'; header('Location: dashboard.php'); exit; }

$res = $conn->query("SELECT * FROM absensi WHERE user_id=" . intval($user['id']) ." ORDER BY waktu DESC");
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Riwayat Absensi — Monitoring Magang</title>
<link href="../assets/css/style.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include '_navbar.php'; ?>
<div class="container py-4">
  <div class="card p-3">
    <h4>Riwayat Absensi</h4>
    <a href="../backend/export_absen_pdf.php?type=absensi&user_id=<?= intval($user['id']) ?>" class="btn btn-orange mb-3">Generate PDF Laporan Absensi</a>
    <div class="table-responsive">
      <table class="table table-striped">
        <thead><tr><th>No</th><th>Tanggal</th><th>Jam</th><th>Lokasi (lat,lng)</th></tr></thead>
        <tbody>
          <?php $i=1; while($r = $res->fetch_assoc()): ?>
            <tr>
              <td><?= $i++ ?></td>
              <td><?= date('Y-m-d', strtotime($r['waktu'])) ?></td>
              <td><?= date('H:i:s', strtotime($r['waktu'])) ?></td>
              <td><?= ($r['lat']?:'-') . ', ' . ($r['lng']?:'-') ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <a href="dashboard.php" class="btn btn-link">Kembali</a>
  </div>
</div>
</body>
</html>
