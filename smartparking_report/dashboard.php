<?php
// dashboard.php
session_start();
require 'koneksi.php';

// Proteksi halaman - wajib login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Hitung statistik laporan milik user ini
$total  = $conn->query("SELECT COUNT(*) as jml FROM laporan WHERE user_id = $user_id")->fetch_assoc()['jml'];
$ringan = $conn->query("SELECT COUNT(*) as jml FROM laporan WHERE user_id = $user_id AND status_pelanggaran = 'ringan'")->fetch_assoc()['jml'];
$sedang = $conn->query("SELECT COUNT(*) as jml FROM laporan WHERE user_id = $user_id AND status_pelanggaran = 'sedang'")->fetch_assoc()['jml'];
$berat  = $conn->query("SELECT COUNT(*) as jml FROM laporan WHERE user_id = $user_id AND status_pelanggaran = 'berat'")->fetch_assoc()['jml'];

// 5 laporan terbaru
$terbaru = $conn->query("SELECT * FROM laporan WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard &mdash; SmartParking Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="container py-4">
    <!-- Greeting -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?>! 👋</h4>
            <p class="text-muted mb-0">Ringkasan laporan parkir liar Anda hari ini</p>
        </div>
        <a href="tambah_laporan.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>Tambah Laporan
        </a>
    </div>

    <!-- Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card total p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Total Laporan</div>
                        <div class="stat-number text-primary"><?= $total ?></div>
                    </div>
                    <i class="bi bi-clipboard-data fs-1 text-primary opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card ringan p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Pelanggaran Ringan</div>
                        <div class="stat-number text-success"><?= $ringan ?></div>
                    </div>
                    <i class="bi bi-shield-check fs-1 text-success opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card sedang p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Pelanggaran Sedang</div>
                        <div class="stat-number text-warning"><?= $sedang ?></div>
                    </div>
                    <i class="bi bi-shield-exclamation fs-1 text-warning opacity-25"></i>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card stat-card berat p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small fw-semibold text-uppercase">Pelanggaran Berat</div>
                        <div class="stat-number text-danger"><?= $berat ?></div>
                    </div>
                    <i class="bi bi-shield-x fs-1 text-danger opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Laporan Terbaru -->
    <div class="card">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <span><i class="bi bi-clock-history me-2"></i>Laporan Terbaru</span>
            <a href="laporan.php" class="btn btn-sm btn-light">Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            <?php if ($terbaru->num_rows === 0): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1"></i>
                    <p class="mt-2">Belum ada laporan. <a href="tambah_laporan.php">Tambah sekarang</a></p>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Lokasi</th>
                            <th>Waktu</th>
                            <th>Kendaraan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; while ($row = $terbaru->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row['lokasi']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['waktu_laporan'])) ?></td>
                            <td><?= $row['jumlah_kendaraan'] ?> kendaraan</td>
                            <td>
                                <?php
                                $badge = ['ringan' => 'success', 'sedang' => 'warning', 'berat' => 'danger'];
                                $b = $badge[$row['status_pelanggaran']] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $b ?> text-<?= $b === 'warning' ? 'dark' : 'white' ?> text-capitalize">
                                    <?= ucfirst($row['status_pelanggaran']) ?>
                                </span>
                            </td>
                            <td>
                                <a href="edit_laporan.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="hapus_laporan.php?id=<?= $row['id'] ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Yakin ingin menghapus laporan ini?')">
                                    <i class="bi bi-trash"></i>
                                </a>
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
