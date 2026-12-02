<?php
session_start();
require_once("../backend/config.php");

// Cek login & role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

include '_navbar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun - Disdik Magang</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container mt-4">
    <h2 class="text-center mb-4 text-primary">Kelola Akun Pembimbing & Mahasiswa</h2>

    <!-- Form Tambah Akun -->
    <div class="card mb-4 shadow-sm p-3">
        <h5 class="mb-3 text-orange">Tambah Akun Baru</h5>
        <form action="../backend/actions.php" method="POST">
            <div class="form-row">
                <div class="col-md-3 mb-2">
                    <input type="text" name="nama" class="form-control" placeholder="Nama Lengkap" required>
                </div>
                <div class="col-md-3 mb-2">
                    <input type="email" name="email" class="form-control" placeholder="Email" required>
                </div>
                <div class="col-md-2 mb-2">
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                </div>
                <div class="col-md-2 mb-2">
                    <select name="role" class="form-control" required>
                        <option value="pembimbing">Pembimbing</option>
                        <option value="mahasiswa">Mahasiswa</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <button type="submit" name="add_akun" class="btn btn-primary w-100">Tambah</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Daftar Akun -->
    <div class="card shadow-sm p-3">
        <h5 class="mb-3 text-orange">Daftar Akun</h5>
        <div class="table-responsive">
            <table class="table table-striped table-bordered align-middle">
                <thead class="table-primary text-center">
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $result = $conn->query("SELECT * FROM users ORDER BY role, nama ASC");
                $no = 1;
                while ($row = $result->fetch_assoc()) {
                    echo "<tr class='text-center'>
                            <td>{$no}</td>
                            <td>{$row['nama']}</td>
                            <td>{$row['email']}</td>
                            <td><span class='badge ".($row['role']=='admin'?'bg-danger':($row['role']=='pembimbing'?'bg-primary':'bg-success'))." text-white'>{$row['role']}</span></td>
                            <td>
                                <a href='../backend/actions.php?hapus_akun={$row['id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Yakin hapus akun ini?\")'>Hapus</a>
                            </td>
                          </tr>";
                    $no++;
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
