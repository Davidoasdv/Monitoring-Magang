<?php
require_once '../backend/config.php';
if (!isLoggedIn() || $_SESSION['user_role'] != 'mahasiswa') {
    redirect('login.php');
}

require_once('../fpdf/fpdf.php');

$user_id = $_SESSION['user_id'];

// Get user data
$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();

// Get attendance data
$attendance_stmt = $pdo->prepare("SELECT * FROM absensi WHERE user_id = ? ORDER BY tanggal");
$attendance_stmt->execute([$user_id]);
$attendance_data = $attendance_stmt->fetchAll();

// Create PDF
class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial','B',16);
        $this->Cell(0,10,'LAPORAN ABSENSI MAGANG',0,1,'C');
        $this->SetFont('Arial','',12);
        $this->Cell(0,10,'KKP Disdik - Sistem Monitoring Magang',0,1,'C');
        $this->Ln(10);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Halaman '.$this->PageNo().'/{nb}',0,0,'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

// User information
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,'Data Mahasiswa',0,1);
$pdf->SetFont('Arial','',11);
$pdf->Cell(50,7,'Nama',0,0);
$pdf->Cell(5,7,':',0,0);
$pdf->Cell(0,7,$user['nama'],0,1);
$pdf->Cell(50,7,'NIM',0,0);
$pdf->Cell(5,7,':',0,0);
$pdf->Cell(0,7,$user['nim'],0,1);
$pdf->Cell(50,7,'Jurusan',0,0);
$pdf->Cell(5,7,':',0,0);
$pdf->Cell(0,7,$user['jurusan'],0,1);
$pdf->Cell(50,7,'Divisi',0,0);
$pdf->Cell(5,7,':',0,0);
$pdf->Cell(0,7,$user['divisi'],0,1);
$pdf->Ln(10);

// Attendance table
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,'Rekap Absensi',0,1);

// Table header
$pdf->SetFillColor(255,107,53);
$pdf->SetTextColor(255);
$pdf->SetDrawColor(128,0,0);
$pdf->SetLineWidth(.3);
$pdf->SetFont('Arial','B',10);

$pdf->Cell(25,7,'Tanggal',1,0,'C',true);
$pdf->Cell(25,7,'Jam Masuk',1,0,'C',true);
$pdf->Cell(25,7,'Jam Pulang',1,0,'C',true);
$pdf->Cell(25,7,'Status',1,0,'C',true);
$pdf->Cell(90,7,'Keterangan',1,1,'C',true);

// Table data
$pdf->SetFillColor(224,235,255);
$pdf->SetTextColor(0);
$pdf->SetFont('Arial','',9);

$fill = false;
$total_hadir = 0;
$total_izin = 0;
$total_sakit = 0;
$total_alpha = 0;

foreach($attendance_data as $row) {
    $pdf->Cell(25,6,date('d/m/Y',strtotime($row['tanggal'])),'LR',0,'C',$fill);
    $pdf->Cell(25,6,$row['jam_masuk'] ? date('H:i',strtotime($row['jam_masuk'])) : '-','LR',0,'C',$fill);
    $pdf->Cell(25,6,$row['jam_pulang'] ? date('H:i',strtotime($row['jam_pulang'])) : '-','LR',0,'C',$fill);
    $pdf->Cell(25,6,ucfirst($row['status']),'LR',0,'C',$fill);
    $pdf->Cell(90,6,$row['keterangan'] ?: '-','LR',1,'L',$fill);
    $fill = !$fill;
    
    // Count status
    switch($row['status']) {
        case 'hadir': $total_hadir++; break;
        case 'izin': $total_izin++; break;
        case 'sakit': $total_sakit++; break;
        case 'alpha': $total_alpha++; break;
    }
}

$pdf->Cell(200,0,'','T');

// Summary
$pdf->Ln(10);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(0,10,'Rekapitulasi Kehadiran',0,1);

$pdf->SetFont('Arial','',11);
$pdf->Cell(50,7,'Total Hadir:',0,0);
$pdf->Cell(0,7,$total_hadir . ' hari',0,1);
$pdf->Cell(50,7,'Total Izin:',0,0);
$pdf->Cell(0,7,$total_izin . ' hari',0,1);
$pdf->Cell(50,7,'Total Sakit:',0,0);
$pdf->Cell(0,7,$total_sakit . ' hari',0,1);
$pdf->Cell(50,7,'Total Alpha:',0,0);
$pdf->Cell(0,7,$total_alpha . ' hari',0,1);

$total_hari = $total_hadir + $total_izin + $total_sakit + $total_alpha;
$persentase = $total_hari > 0 ? ($total_hadir / $total_hari) * 100 : 0;

$pdf->Cell(50,7,'Persentase Hadir:',0,0);
$pdf->Cell(0,7,number_format($persentase, 2) . '%',0,1);

// Output PDF
$filename = 'laporan_absensi_' . $user['nama'] . '_' . date('Y-m-d') . '.pdf';
$pdf->Output('I', $filename);
?>