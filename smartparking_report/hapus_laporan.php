<?php
// hapus_laporan.php
session_start();
require 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// GET: ambil id dari URL
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: laporan.php');
    exit;
}

// Ambil data laporan (pastikan milik user sendiri)
$stmt = $conn->prepare("SELECT foto_bukti FROM laporan WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: laporan.php?pesan=' . urlencode('Laporan tidak ditemukan.') . '&tipe=danger');
    exit;
}

$laporan = $result->fetch_assoc();
$stmt->close();

// Hapus file foto dari server
if ($laporan['foto_bukti'] && file_exists('uploads/' . $laporan['foto_bukti'])) {
    unlink('uploads/' . $laporan['foto_bukti']);
}

// Hapus data dari database
$del = $conn->prepare("DELETE FROM laporan WHERE id = ? AND user_id = ?");
$del->bind_param('ii', $id, $user_id);

if ($del->execute()) {
    header('Location: laporan.php?pesan=' . urlencode('Laporan berhasil dihapus.') . '&tipe=success');
} else {
    header('Location: laporan.php?pesan=' . urlencode('Gagal menghapus laporan.') . '&tipe=danger');
}
$del->close();
exit;
?>
