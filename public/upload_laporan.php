<?php
require_once "../backend/config.php";
if (!isLoggedIn() || $_SESSION["user_role"] != "mahasiswa") {
    redirect("login.php");
}

require_once "_navbar.php";

$user_id = $_SESSION["user_id"];

// Handle file upload
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["laporan_file"])) {
    $judul_laporan = $_POST["judul_laporan"];
    $file = $_FILES["laporan_file"];

    // Validasi file
    $allowed_types = ["pdf", "doc", "docx"];
    $file_extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

    if (!in_array($file_extension, $allowed_types)) {
        $_SESSION["error"] = "Hanya file PDF, DOC, dan DOCX yang diizinkan!";
    } elseif ($file["size"] > 5 * 1024 * 1024) {
        // 5MB
        $_SESSION["error"] = "Ukuran file maksimal 5MB!";
    } else {
        // Upload file
        $upload_dir = "../assets/uploads/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $filename =
            "laporan_" . $user_id . "_" . time() . "." . $file_extension;
        $file_path = $upload_dir . $filename;

        if (move_uploaded_file($file["tmp_name"], $file_path)) {
            $stmt = $pdo->prepare(
                "INSERT INTO laporan (user_id, judul_laporan, file_path, status) VALUES (?, ?, ?, 'dikirim')",
            );
            $stmt->execute([$user_id, $judul_laporan, $filename]);
            $_SESSION["success"] = "Laporan berhasil diupload!";
        } else {
            $_SESSION["error"] = "Gagal mengupload file!";
        }
    }
}

// Get laporan history
$laporan_history = $pdo->prepare(
    "SELECT * FROM laporan WHERE user_id = ? ORDER BY created_at DESC",
);
$laporan_history->execute([$user_id]);
$laporan_history = $laporan_history->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Laporan - KKP Disdik</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard">
        <h1 style="margin-bottom: 30px; color: white;">Upload Laporan Magang</h1>

        <?php if (isset($_SESSION["success"])): ?>
            <div class="alert alert-success"><?php
            echo $_SESSION["success"];
            unset($_SESSION["success"]);
            ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION["error"])): ?>
            <div class="alert alert-error"><?php
            echo $_SESSION["error"];
            unset($_SESSION["error"]);
            ?></div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 30px;">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Upload Laporan Baru</h3>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Judul Laporan</label>
                        <input type="text" name="judul_laporan" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>File Laporan (PDF/DOC/DOCX/JPG/JPEG/PNG, maks. 5MB)</label>
                        <input type="file"
                               name="laporan_file"
                               class="form-control"
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                               required>
                    </div>


                    <button type="submit" class="btn btn-primary">Upload Laporan</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0; color: white;">Riwayat Laporan</h3>
            </div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Feedback</th>
                            <th>Tanggal Upload</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($laporan_history as $laporan): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(
                                $laporan["judul_laporan"],
                            ); ?></td>
                            <td>
                                <a href="../assets/uploads/<?php echo $laporan[
                                    "file_path"
                                ]; ?>"
                                   target="_blank" class="btn btn-info btn-sm">Download</a>
                            </td>
                            <td>
                                <span style="padding: 5px 10px; border-radius: 15px; font-size: 12px;
                                    background: <?php switch (
                                        $laporan["status"]
                                    ) {
                                        case "diterima":
                                            echo "#28a745";
                                            break;
                                        case "revisi":
                                            echo "#ffc107";
                                            break;
                                        case "dikirim":
                                            echo "#17a2b8";
                                            break;
                                        default:
                                            echo "#6c757d";
                                    } ?>; color: white;">
                                    <?php echo ucfirst($laporan["status"]); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars(
                                $laporan["feedback"] ?? "-",
                            ); ?></td>
                            <td><?php echo date(
                                "d/m/Y H:i",
                                strtotime($laporan["created_at"]),
                            ); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
