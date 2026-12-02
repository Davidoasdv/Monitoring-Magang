<?php
session_start();
if (!isset($_SESSION['user'])) header('Location: login.php');
if (!in_array($_SESSION['user']['role'], ['pembimbing','admin'])) { $_SESSION['error']='Hanya pembimbing/admin.'; header('Location: dashboard.php'); exit; }
require_once __DIR__ . '/../backend/config.php';
$lap = $conn->query("SELECT l.*, u.nama, u.divisi FROM laporan l JOIN users u ON l.user_id=u.id ORDER BY l.uploaded_at DESC");
$msg = $_SESSION['success'] ?? null; unset($_SESSION['success']);
$err = $_SESSION['error'] ?? null; unset($_SESSION['error']);
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Verifikasi Laporan</title>
<link href="../assets/css/style.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<?php include '_navbar.php'; ?>
<div class="container py-4">
  <div class="card p-3">
    <h4>Verifikasi Laporan</h4>
    <?php if($err) echo "<div class='alert alert-danger'>$err</div>"; if($msg) echo "<div class='alert alert-success'>$msg</div>"; ?>
    <table class="table table-striped">
      <thead><tr><th>Mahasiswa</th><th>File</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php while($r = $lap->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($r['nama']) ?> <br><small><?= htmlspecialchars($r['divisi']) ?></small></td>
          <td><a href="uploads/laporan/<?= htmlspecialchars($r['file']) ?>" target="_blank"><?= htmlspecialchars($r['file']) ?></a></td>
          <td><?= $r['uploaded_at'] ?></td>
          <td><?= $r['status'] ?></td>
          <td>
            <form action="../backend/actions.php?action=set_laporan_status" method="post" style="display:inline-block">
              <input type="hidden" name="laporan_id" value="<?= $r['id'] ?>">
              <button name="status" value="disetujui" class="btn btn-sm btn-success">Setujui</button>
            </form>
            <form action="../backend/actions.php?action=set_laporan_status" method="post" style="display:inline-block">
              <input type="hidden" name="laporan_id" value="<?= $r['id'] ?>">
              <button name="status" value="ditolak" class="btn btn-sm btn-danger">Tolak</button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
