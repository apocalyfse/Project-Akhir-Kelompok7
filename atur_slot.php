<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['status'] != true) {
    header("Location: login.php?message=not_logged_in");
    exit();
}
if ($_SESSION['role'] != 'penjual') {
    header("Location: index.php");
    exit();
}
include 'backend/connect.php';

$id_penjual = (int)$_SESSION['id'];
siapkan_slot_default($connect, $id_penjual);
$query = mysqli_query($connect, "SELECT * FROM pengaturan_slot WHERE id_penjual=$id_penjual ORDER BY jam_ambil");
include 'navbar.php';
?>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="mb-1">Jam Pengambilan</h2>
            <p class="text-muted mb-0">Atur jam buka slot dan jumlah pesanan yang bisa diterima.</p>
        </div>
    </div>

    <?php if (isset($_GET['message']) && $_GET['message'] == 'saved') { ?>
        <div class="alert alert-success">Pengaturan jam pengambilan berhasil disimpan.</div>
    <?php } elseif (isset($_GET['message']) && $_GET['message'] == 'duplicate') { ?>
        <div class="alert alert-danger">Jam tersebut sudah terdaftar. Silakan gunakan jam lain.</div>
    <?php } elseif (isset($_GET['message']) && $_GET['message'] == 'invalid') { ?>
        <div class="alert alert-danger">Jam atau kuota tidak valid. Periksa kembali data yang dimasukkan.</div>
    <?php } ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <h5 class="mb-3">Daftar slot kedai</h5>
            <form method="POST" action="backend/process_slot.php">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Jam mulai</th><th>Kuota pesanan</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php while ($slot = mysqli_fetch_assoc($query)) { ?>
                                <tr>
                                    <td>
                                        <input type="hidden" name="id[]" value="<?php echo $slot['id']; ?>">
                                        <input type="time" name="jam[<?php echo $slot['id']; ?>]" class="form-control" value="<?php echo substr($slot['jam_ambil'], 0, 5); ?>" required>
                                        <small class="text-muted">Durasi slot 15 menit</small>
                                    </td>
                                    <td><input type="number" name="kuota[<?php echo $slot['id']; ?>]" class="form-control" min="1" max="100" value="<?php echo $slot['kuota']; ?>" required></td>
                                    <td><select name="aktif[<?php echo $slot['id']; ?>]" class="form-select"><option value="1" <?php if ($slot['aktif'] == 1) echo 'selected'; ?>>Aktif</option><option value="0" <?php if ($slot['aktif'] == 0) echo 'selected'; ?>>Nonaktif</option></select></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" name="simpan" class="btn btn-utama">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5>Tambah slot baru</h5>
            <p class="text-muted small">Pilih jam mulai. Setiap slot berlangsung selama 15 menit.</p>
            <form method="POST" action="backend/process_slot.php" class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label">Jam mulai</label><input type="time" name="jam_baru" class="form-control" min="07:00" max="17:45" required></div>
                <div class="col-md-4"><label class="form-label">Kuota pesanan</label><input type="number" name="kuota_baru" class="form-control" min="1" max="100" value="8" required></div>
                <div class="col-md-4"><button type="submit" name="tambah" class="btn btn-outline-dark">Tambah Slot</button></div>
            </form>
        </div>
    </div>
    <div class="alert alert-info mt-3 mb-0">Jam pengambilan terakhir dapat dimulai pukul 17.45, sehingga layanan berakhir pukul 18.00. Slot yang sudah memiliki pesanan sebaiknya tidak dinonaktifkan.</div>
</div>
</body>
</html>
