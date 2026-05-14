<?php
// tambah_laporan.php
session_start();
require 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id          = $_SESSION['user_id'];
    $lokasi           = trim($_POST['lokasi'] ?? '');
    $waktu_laporan    = $_POST['waktu_laporan'] ?? '';
    $jumlah_kendaraan = $_POST['jumlah_kendaraan'] ?? '';
    $deskripsi        = trim($_POST['deskripsi'] ?? '');

    // Validasi input
    if (empty($lokasi) || empty($waktu_laporan) || $jumlah_kendaraan === '' || empty($deskripsi)) {
        $error = 'Semua field wajib diisi.';
    } elseif (!is_numeric($jumlah_kendaraan) || intval($jumlah_kendaraan) < 1) {
        $error = 'Jumlah kendaraan harus berupa angka positif.';
    } elseif (!isset($_FILES['foto_bukti']) || $_FILES['foto_bukti']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'Foto bukti wajib diunggah.';
    } else {
        $jumlah_kendaraan = intval($jumlah_kendaraan);

        // Logika status pelanggaran berdasarkan jumlah kendaraan
        if ($jumlah_kendaraan >= 1 && $jumlah_kendaraan <= 5) {
            $status_pelanggaran = 'ringan';
        } elseif ($jumlah_kendaraan >= 6 && $jumlah_kendaraan <= 15) {
            $status_pelanggaran = 'sedang';
        } else {
            $status_pelanggaran = 'berat';
        }

        // Proses upload foto
        $foto_bukti  = '';
        $file        = $_FILES['foto_bukti'];
        $allowed_ext = ['jpg', 'jpeg', 'png'];
        $ext         = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Gagal mengunggah foto.';
        } elseif (!in_array($ext, $allowed_ext)) {
            $error = 'Format file tidak valid. Gunakan JPG, JPEG, atau PNG.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $error = 'Ukuran file maksimal 5 MB.';
        } else {
            // Nama file unik supaya tidak bentrok
            $nama_file = 'parkir_' . time() . '_' . uniqid() . '.' . $ext;
            $tujuan    = 'uploads/' . $nama_file;

            if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                $foto_bukti = $nama_file;
            } else {
                $error = 'Gagal menyimpan file ke server.';
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare(
                "INSERT INTO laporan (user_id, lokasi, waktu_laporan, jumlah_kendaraan, status_pelanggaran, deskripsi, foto_bukti)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param('ississs', $user_id, $lokasi, $waktu_laporan, $jumlah_kendaraan, $status_pelanggaran, $deskripsi, $foto_bukti);

            if ($stmt->execute()) {
                header('Location: laporan.php?pesan=' . urlencode('Laporan berhasil ditambahkan!') . '&tipe=success');
                exit;
            } else {
                $error = 'Gagal menyimpan laporan ke database.';
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Laporan &mdash; SmartParking Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php require 'navbar.php'; ?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Laporan Parkir Liar
                </div>
                <div class="card-body">

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="tambah_laporan.php" enctype="multipart/form-data" novalidate>

                        <div class="mb-3">
                            <label class="form-label" for="lokasi">Lokasi Kejadian <span class="text-danger">*</span></label>
                            <input type="text" id="lokasi" name="lokasi" class="form-control"
                                   placeholder="Contoh: Pasar Baleendah, RSUD Soreang, SMP 1 Banjaran"
                                   value="<?= htmlspecialchars($_POST['lokasi'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="waktu_laporan">Waktu Laporan <span class="text-danger">*</span></label>
                            <input type="datetime-local" id="waktu_laporan" name="waktu_laporan" class="form-control"
                                   value="<?= htmlspecialchars($_POST['waktu_laporan'] ?? '') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="jumlah_kendaraan">
                                Jumlah Kendaraan Parkir Liar <span class="text-danger">*</span>
                            </label>
                            <input type="number" id="jumlah_kendaraan" name="jumlah_kendaraan" class="form-control"
                                   placeholder="Masukkan jumlah kendaraan" min="1"
                                   value="<?= htmlspecialchars($_POST['jumlah_kendaraan'] ?? '') ?>" required>
                            <div class="form-text">
                                <i class="bi bi-info-circle me-1"></i>
                                1–5: Ringan &bull; 6–15: Sedang &bull; &gt;15: Berat (otomatis dihitung)
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status Pelanggaran</label>
                            <div class="d-flex gap-2">
                                <span class="badge bg-success px-3 py-2">Ringan (1–5 kendaraan)</span>
                                <span class="badge bg-warning text-dark px-3 py-2">Sedang (6–15 kendaraan)</span>
                                <span class="badge bg-danger px-3 py-2">Berat (&gt;15 kendaraan)</span>
                            </div>
                            <div class="form-text">Status ditentukan otomatis berdasarkan jumlah kendaraan.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="deskripsi">Deskripsi Kondisi <span class="text-danger">*</span></label>
                            <textarea id="deskripsi" name="deskripsi" class="form-control" rows="4"
                                      placeholder="Jelaskan kondisi parkir liar di lapangan..."
                                      required><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="foto_bukti">Foto Bukti <span class="text-danger">*</span></label>
                            <input type="file" id="foto_bukti" name="foto_bukti" class="form-control"
                                   accept=".jpg,.jpeg,.png" required>
                            <div class="form-text">Format: JPG, JPEG, PNG. Maks 5 MB.</div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>Simpan Laporan
                            </button>
                            <a href="laporan.php" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle me-1"></i>Batal
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require 'footer.php'; ?>
