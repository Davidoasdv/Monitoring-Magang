<?php
require __DIR__ . '/../fpdf/fpdf.php';
require_once __DIR__ . '/config.php';
session_start();

$type = $_GET['type'] ?? 'absensi';
$request_user_id = intval($_GET['user_id'] ?? 0);

if (!isset($_SESSION['user'])) { die('Unauthorized'); }
$session_user = $_SESSION['user'];
$role = $session_user['role'];
$session_uid = intval($session_user['id']);

$target_uid = $request_user_id ?: $session_uid;
if ($role !== 'admin' && $target_uid !== $session_uid) { die('Forbidden'); }
if ($type !== 'absensi') { die('Type tidak didukung'); }

$stmt = $conn->prepare("SELECT id, nama, divisi, tgl_mulai, tgl_selesai FROM users WHERE id = ?");
$stmt->bind_param('i', $target_uid); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc();
if (!$user) die('User tidak ditemukan');

$stmt = $conn->prepare("SELECT waktu, lat, lng FROM absensi WHERE user_id = ? ORDER BY waktu ASC");
$stmt->bind_param('i', $target_uid); $stmt->execute(); $res = $stmt->get_result();

$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,8,'Laporan Absensi Peserta Magang',0,1,'C');
$pdf->Ln(4);
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,6,'Nama: '.$user['nama'],0,1);
$pdf->Cell(0,6,'Divisi: '.$user['divisi'],0,1);
$pdf->Cell(0,6,'Periode: '.($user['tgl_mulai'] ?? '-') . ' s/d ' . ($user['tgl_selesai'] ?? '-'),0,1);
$pdf->Ln(6);

$pdf->SetFont('Arial','B',10);
$pdf->Cell(10,8,'No',1,0,'C');
$pdf->Cell(50,8,'Tanggal',1,0,'C');
$pdf->Cell(40,8,'Jam',1,0,'C');
$pdf->Cell(70,8,'Lokasi (lat, lng)',1,0,'C');
$pdf->Ln();

$pdf->SetFont('Arial','',10);
$no = 1;
while($row = $res->fetch_assoc()){
    $tanggal = date('Y-m-d', strtotime($row['waktu']));
    $jam = date('H:i:s', strtotime($row['waktu']));
    $loc = ($row['lat'] ? $row['lat'] : '-') . ', ' . ($row['lng'] ? $row['lng'] : '-');
    $pdf->Cell(10,7,$no,1,0,'C');
    $pdf->Cell(50,7,$tanggal,1,0,'C');
    $pdf->Cell(40,7,$jam,1,0,'C');
    $pdf->Cell(70,7,$loc,1,0,'C');
    $pdf->Ln();
    $no++;
}

$pdf->Ln(8);
$pdf->Cell(0,6,'Di-generate: '.date('Y-m-d H:i:s'),0,1,'R');
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="laporan_absensi_'.$user['id'].'.pdf"');
$pdf->Output();
exit;
