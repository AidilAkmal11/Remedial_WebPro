<?php
// edit_laporan.php
session_start();
require 'koneksi.php';

// Proteksi halaman
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$error   = '';

// GET: ambil id dari URL
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: laporan.php');
    exit;
}

// Ambil data laporan (hanya milik user sendiri)
$stmt = $conn->prepare("SELECT * FROM laporan WHERE id = ? AND user_id = ?");
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: laporan.php?pesan=' . urlencode('Laporan tidak ditemukan.') . '&tipe=danger');
    exit;
}

$laporan = $result->fetch_assoc();
$stmt->close();

// POST: simpan perubahan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lokasi           = trim($_POST['lokasi'] ?? '');
    $waktu_laporan    = $_POST['waktu_laporan'] ?? '';
    $jumlah_kendaraan = $_POST['jumlah_kendaraan'] ?? '';
    $deskripsi        = trim($_POST['deskripsi'] ?? '');

    // Validasi
    if (empty($lokasi) || empty($waktu_laporan) || $jumlah_kendaraan === '' || empty($deskripsi)) {
        $error = 'Semua field wajib diisi.';
    } elseif (!is_numeric($jumlah_kendaraan) || intval($jumlah_kendaraan) < 1) {
        $error = 'Jumlah kendaraan harus berupa angka positif.';
    } else {
        $jumlah_kendaraan = intval($jumlah_kendaraan);

        // Logika status pelanggaran
        if ($jumlah_kendaraan >= 1 && $jumlah_kendaraan <= 5) {
            $status_pelanggaran = 'ringan';
        } elseif ($jumlah_kendaraan >= 6 && $jumlah_kendaraan <= 15) {
            $status_pelanggaran = 'sedang';
        } else {
            $status_pelanggaran = 'berat';
        }

        // Proses upload foto baru (jika ada)
        $foto_bukti = $laporan['foto_bukti']; // default: foto lama

        if (isset($_FILES['foto_bukti']) && $_FILES['foto_bukti']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file        = $_FILES['foto_bukti'];
            $allowed_ext = ['jpg', 'jpeg', 'png'];
            $ext         = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Gagal mengunggah foto baru.';
            } elseif (!in_array($ext, $allowed_ext)) {
                $error = 'Format file tidak valid. Gunakan JPG, JPEG, atau PNG.';
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                $error = 'Ukuran file maksimal 5 MB.';
            } else {
                $nama_file_baru = 'parkir_' . time() . '_' . uniqid() . '.' . $ext;
                $tujuan         = 'uploads/' . $nama_file_baru;

                if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                    // Hapus foto lama
                    if ($laporan['foto_bukti'] && file_exists('uploads/' . $laporan['foto_bukti'])) {
                        unlink('uploads/' . $laporan['foto_bukti']);
                    }
                    $foto_bukti = $nama_file_baru;
                } else {
                    $error = 'Gagal menyimpan file baru ke server.';
                }
            }
        }

        if (empty($error)) {
            $upd = $conn->prepare(
                "UPDATE laporan SET lokasi=?, waktu_laporan=?, jumlah_kendaraan=?, status_pelanggaran=?, deskripsi=?, foto_bukti=?
                 WHERE id=? AND user_id=?"
            );
            $upd->bind_param('ssississi', $lokasi, $waktu_laporan, $jumlah_kendaraan, $status_pelanggaran, $deskripsi, $foto_bukti, $id, $user_id);

            if ($upd->execute()) {
                header('Location: laporan.php?pesan=' . urlencode('Laporan berhasil diperbarui!') . '&tipe=success');
                exit;
            } else {
                $error = 'Gagal memperbarui laporan.';
            }
            $upd->close();
        }
    }

    // Refresh data laporan supaya form menampilkan nilai terbaru
    $stmt2 = $conn->prepare("SELECT * FROM laporan WHERE id = ? AND user_id = ?");
    $stmt2->bind_param('ii', $id, $user_id);
    $stmt2->execute();
    $laporan = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();
}

// Siapkan nilai datetime-local dari DB
$waktu_form = date('Y-m-d\TH:i', strtotime($laporan['waktu_laporan']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Laporan &mdash; SmartParking Report</title>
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
                <div class="card-header bg-warning text-dark">
                    <i class="bi bi-pencil-square me-2"></i>Edit Laporan Parkir Liar
                </div>
                <div class="card-body">

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-1"></i><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <!-- GET: id ada di URL sebagai parameter query string -->
                    <form method="POST" action="edit_laporan.php?id=<?= $id ?>" enctype="multipart/form-data" novalidate>

                        <div class="mb-3">
                            <label class="form-label" for="lokasi">Lokasi Kejadian <span class="text-danger">*</span></label>
                            <input type="text" id="lokasi" name="lokasi" class="form-control"
                                   placeholder="Contoh: Pasar Baleendah"
                                   value="<?= htmlspecialchars($laporan['lokasi']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="waktu_laporan">Waktu Laporan <span class="text-danger">*</span></label>
                            <input type="datetime-local" id="waktu_laporan" name="waktu_laporan" class="form-control"
                                   value="<?= $waktu_form ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="jumlah_kendaraan">Jumlah Kendaraan <span class="text-danger">*</span></label>
                            <input type="number" id="jumlah_kendaraan" name="jumlah_kendaraan" class="form-control"
                                   min="1" value="<?= $laporan['jumlah_kendaraan'] ?>" required>
                            <div class="form-text">Status pelanggaran otomatis dihitung ulang.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="deskripsi">Deskripsi Kondisi <span class="text-danger">*</span></label>
                            <textarea id="deskripsi" name="deskripsi" class="form-control" rows="4"
                                      required><?= htmlspecialchars($laporan['deskripsi']) ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="foto_bukti">Foto Bukti</label>

                            <?php if ($laporan['foto_bukti']): ?>
                            <div class="mb-2">
                                <p class="form-text mb-1">Foto saat ini:</p>
                                <a href="uploads/<?= htmlspecialchars($laporan['foto_bukti']) ?>" target="_blank">
                                    <img src="uploads/<?= htmlspecialchars($laporan['foto_bukti']) ?>"
                                         class="rounded border" style="max-height:120px;" alt="Foto bukti saat ini">
                                </a>
                            </div>
                            <?php endif; ?>

                            <input type="file" id="foto_bukti" name="foto_bukti" class="form-control"
                                   accept=".jpg,.jpeg,.png">
                            <div class="form-text">
                                Kosongkan jika tidak ingin mengganti foto. Format: JPG, JPEG, PNG. Maks 5 MB.
                            </div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning fw-semibold">
                                <i class="bi bi-save me-1"></i>Simpan Perubahan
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
