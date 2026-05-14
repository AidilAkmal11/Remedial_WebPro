<?php
// laporan.php - Daftar laporan parkir liar
session_start();
require 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Ambil semua laporan milik user yang login, terbaru di atas
$query = "SELECT * FROM laporan WHERE user_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Laporan &mdash; SmartParking Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Data Laporan Parkir Liar</h4>
            <p class="text-muted mb-0">Semua laporan yang Anda buat</p>
        </div>
        <a href="tambah_laporan.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Tambah Laporan
        </a>
    </div>

    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert alert-<?= $_GET['tipe'] ?? 'info' ?> alert-dismissible fade show">
            <?= htmlspecialchars($_GET['pesan']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body p-0">
            <?php if ($result->num_rows === 0): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1"></i>
                    <p class="mt-2 mb-0">Belum ada laporan.</p>
                    <a href="tambah_laporan.php" class="btn btn-primary mt-3">
                        <i class="bi bi-plus-circle me-1"></i>Buat Laporan Pertama
                    </a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Lokasi</th>
                            <th>Waktu Laporan</th>
                            <th>Jumlah Kendaraan</th>
                            <th>Status</th>
                            <th>Deskripsi</th>
                            <th>Foto Bukti</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['lokasi']) ?></strong>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($row['waktu_laporan'])) ?></td>
                            <td class="text-center"><?= $row['jumlah_kendaraan'] ?></td>
                            <td>
                                <?php
                                $map = ['ringan' => ['success','Ringan'], 'sedang' => ['warning','Sedang'], 'berat' => ['danger','Berat']];
                                [$color, $label] = $map[$row['status_pelanggaran']] ?? ['secondary','—'];
                                $textColor = $color === 'warning' ? 'dark' : 'white';
                                ?>
                                <span class="badge bg-<?= $color ?> text-<?= $textColor ?>"><?= $label ?></span>
                            </td>
                            <td style="max-width:200px;">
                                <span class="text-truncate d-block" title="<?= htmlspecialchars($row['deskripsi']) ?>">
                                    <?= htmlspecialchars(mb_substr($row['deskripsi'], 0, 60)) ?><?= mb_strlen($row['deskripsi']) > 60 ? '...' : '' ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ($row['foto_bukti']): ?>
                                    <a href="uploads/<?= htmlspecialchars($row['foto_bukti']) ?>" target="_blank">
                                        <img src="uploads/<?= htmlspecialchars($row['foto_bukti']) ?>"
                                             class="foto-preview" alt="Foto Bukti"
                                             title="Klik untuk memperbesar">
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="edit_laporan.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <a href="hapus_laporan.php?id=<?= $row['id'] ?>"
                                       class="btn btn-sm btn-outline-danger" title="Hapus"
                                       onclick="return confirm('Yakin ingin menghapus laporan ini?\nData dan foto akan terhapus permanen.')">
                                        <i class="bi bi-trash3"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require 'footer.php'; ?>
