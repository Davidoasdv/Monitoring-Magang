<?php
session_start();
require_once __DIR__ . '/config.php';
if (!isset($_SESSION['user'])) { http_response_code(403); die('Unauthorized'); }

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$uid = intval($_SESSION['user']['id']);
$role = $_SESSION['user']['role'];
$ip = $_SERVER['REMOTE_ADDR'];

/* ABSEN (1x/day) */
if ($action === 'absen') {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM absensi WHERE user_id = ? AND DATE(waktu) = CURDATE()");
    $stmt->bind_param('i', $uid); $stmt->execute(); $c = $stmt->get_result()->fetch_assoc()['c'] ?? 0;
    if ($c > 0) { $_SESSION['error']='Anda sudah absen hari ini.'; header('Location: ../public/dashboard.php'); exit; }
    $lat = $_POST['lat'] ?? null; $lng = $_POST['lng'] ?? null;
    $stmt = $conn->prepare("INSERT INTO absensi (user_id, lat, lng) VALUES (?,?,?)");
    $stmt->bind_param('iss', $uid, $lat, $lng); $stmt->execute();
    $conn->query("INSERT INTO activity_log (user_id, action, ip) VALUES ($uid, 'absen', '$ip')");
    $_SESSION['success']='Absen tercatat.'; header('Location: ../public/dashboard.php'); exit;
}

/* UPLOAD LAPORAN */
if ($action === 'upload_laporan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['laporan']) || $_FILES['laporan']['error'] !== UPLOAD_ERR_OK) { $_SESSION['error']='File tidak valid'; header('Location: ../public/upload_laporan.php'); exit; }
    $f = $_FILES['laporan'];
    $allowed = ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','image/png','image/jpeg'];
    if (!in_array($f['type'], $allowed)) { $_SESSION['error']='Tipe file tidak diizinkan'; header('Location: ../public/upload_laporan.php'); exit; }
    if ($f['size'] > 12*1024*1024) { $_SESSION['error']='Maks 12MB'; header('Location: ../public/upload_laporan.php'); exit; }
    $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
    $newname = time().'_'.bin2hex(random_bytes(6)).'.'.$ext;
    $folder = __DIR__ . '/../public/uploads/laporan/';
    if (!is_dir($folder)) mkdir($folder, 0777, true);
    if (!move_uploaded_file($f['tmp_name'], $folder . $newname)) { $_SESSION['error']='Gagal menyimpan file'; header('Location: ../public/upload_laporan.php'); exit; }
    $note = trim($_POST['note'] ?? '');
    $minggu = intval($_POST['minggu_ke'] ?? 0) ?: null;
    $stmt = $conn->prepare("INSERT INTO laporan (user_id, minggu_ke, file, note) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiss', $uid, $minggu, $newname, $note); $stmt->execute();
    $conn->query("INSERT INTO activity_log (user_id, action, ip) VALUES ($uid, 'upload_laporan', '$ip')");
    $_SESSION['success']='Laporan diunggah'; header('Location: ../public/dashboard.php'); exit;
}

/* FEEDBACK (pembimbing) */
if ($action === 'feedback' && $role === 'pembimbing') {
    $target_user = intval($_POST['user_id'] ?? 0);
    $isi = trim($_POST['isi'] ?? '');
    $d = intval($_POST['disiplin'] ?? 0); $k = intval($_POST['kinerja'] ?? 0); $a = intval($_POST['attitude'] ?? 0);
    if (!$target_user || $isi === '') { $_SESSION['error']='Isi data feedback lengkap'; header('Location: ../public/feedback.php'); exit; }
    $stmt = $conn->prepare("INSERT INTO feedback (user_id, pembimbing_id, isi, nilai_disiplin, nilai_kinerja, nilai_attitude) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('iisiii', $target_user, $uid, $isi, $d, $k, $a); $stmt->execute();
    $conn->query("INSERT INTO activity_log (user_id, action, ip) VALUES ($uid, 'feedback_user_$target_user', '$ip')");
    $_SESSION['success']='Feedback tersimpan'; header('Location: ../public/feedback.php'); exit;
}

/* SET LAPORAN STATUS (pembimbing/admin) */
if (($action === 'set_laporan_status') && in_array($role, ['pembimbing','admin'])) {
    $lid = intval($_POST['laporan_id'] ?? 0);
    $status = ($_POST['status'] === 'disetujui') ? 'disetujui' : 'ditolak';
    $stmt = $conn->prepare("UPDATE laporan SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $lid); $stmt->execute();
    $conn->query("INSERT INTO activity_log (user_id, action, ip) VALUES ($uid, 'set_laporan_{$status}_$lid', '$ip')");
    $_SESSION['success']='Status laporan diperbarui'; header('Location: ../public/verifikasi.php'); exit;
}

/* ADMIN: add divisi */
if ($action === 'add_divisi' && $role === 'admin') {
    $nama = trim($_POST['nama_divisi'] ?? '');
    if ($nama) {
        $stmt = $conn->prepare("INSERT INTO divisi (nama_divisi) VALUES (?)");
        $stmt->bind_param('s',$nama);
        $stmt->execute();
    }
    header('Location: ../public/divisi.php'); exit;
}

/* ADMIN: delete divisi */
if ($action === 'del_divisi' && $role === 'admin') {
    $did = intval($_GET['id'] ?? 0);
    if ($did) {
        $dres = $conn->query("SELECT nama_divisi FROM divisi WHERE id=$did");
        if ($drow = $dres->fetch_assoc()) {
            $nama = $conn->real_escape_string($drow['nama_divisi']);
            $conn->query("UPDATE users SET divisi = NULL WHERE divisi = '$nama'");
        }
        $stmt = $conn->prepare("DELETE FROM divisi WHERE id = ?");
        $stmt->bind_param('i', $did);
        $stmt->execute();
    }
    header('Location: ../public/divisi.php'); exit;
}

/* ADMIN: set status mahasiswa (selesai/aktif) */
if ($action === 'set_status' && $role === 'admin') {
    $uid_target = intval($_POST['user_id'] ?? 0);
    $status = $_POST['status'] === 'selesai' ? 'selesai' : 'aktif';
    $stmt = $conn->prepare("UPDATE users SET status_magang=? WHERE id=?"); $stmt->bind_param('si',$status,$uid_target); $stmt->execute();
    $_SESSION['success']='Status pengguna diperbarui'; header('Location: ../public/admin_panel.php'); exit;
}

/* ADMIN: add_user via panel */
if ($action === 'add_user' && $role === 'admin') {
    $nama = trim($_POST['nama']); $email = trim($_POST['email']); $pass = $_POST['password'] ?: 'Password123';
    $hash = password_hash($pass, PASSWORD_DEFAULT); $r = $_POST['role'] ?? 'mahasiswa'; $div = $_POST['divisi'] ?? null;
    $stmt = $conn->prepare("INSERT INTO users (nama,email,password,divisi,role) VALUES (?,?,?,?,?)");
    $stmt->bind_param('sssss',$nama,$email,$hash,$div,$r); $stmt->execute();
    header('Location: ../public/admin_panel.php'); exit;
}

/* DELETE user (admin) */
if ($action === 'del_user' && $role === 'admin') {
    $delid = intval($_GET['id'] ?? 0);
    if ($delid) { $stmt = $conn->prepare("DELETE FROM users WHERE id = ?"); $stmt->bind_param('i',$delid); $stmt->execute(); }
    header('Location: ../public/admin_panel.php'); exit;
}

if (isset($_POST['add_akun'])) {
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $role = $_POST['role'];

    $stmt = $conn->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nama, $email, $password, $role);
    $stmt->execute();

    header("Location: ../public/kelola_akun.php?success=1");
    exit;
}

// Hapus Akun
if (isset($_GET['hapus_akun'])) {
    $id = $_GET['hapus_akun'];
    $conn->query("DELETE FROM users WHERE id='$id'");
    header("Location: ../public/kelola_akun.php?deleted=1");
    exit;
}

/* fallback */
header('Location: ../public/dashboard.php'); exit;
