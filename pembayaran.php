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

$id_penjual = $_SESSION['id'];
$query = mysqli_query($connect, "SELECT * FROM metode_bayar WHERE id_penjual=$id_penjual ORDER BY jenis, nama");
include 'navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
        <h2 class="mb-0">Metode Pembayaran</h2>
        <button class="btn btn-utama" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg"></i> Tambah Metode</button>
    </div>
    <p class="text-muted">Pelanggan akan memilih salah satu metode di bawah ini saat checkout, lalu membayar lewat aplikasi mereka.</p>
    <?php
    if (isset($_GET['message'])) {
        $message = $_GET['message'];
        if ($message == 'metode_added') {
            echo '<div class="alert alert-success">Metode pembayaran ditambahkan.</div>';
        } elseif ($message == 'metode_edited') {
            echo '<div class="alert alert-success">Metode pembayaran diubah.</div>';
        } elseif ($message == 'metode_deleted') {
            echo '<div class="alert alert-primary">Metode pembayaran dihapus.</div>';
        } elseif ($message == 'metode_kurang') {
            echo '<div class="alert alert-warning">Untuk transfer bank atau e-wallet, nama dan nomor wajib diisi.</div>';
        } elseif ($message == 'failed') {
            echo '<div class="alert alert-danger">Proses gagal, silakan coba lagi.</div>';
        }
    }
    ?>

    <div class="row">
        <?php if (mysqli_num_rows($query) == 0) { echo '<div class="alert alert-warning">Belum ada metode pembayaran. Pelanggan belum bisa membuat pesanan di kedaimu.</div>'; } ?>
        <?php while ($m = mysqli_fetch_assoc($query)) { ?>
            <div class="col-md-4 mb-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <?php
                        $warna = 'secondary';
                        if ($m['jenis'] == 'QRIS') $warna = 'primary';
                        if ($m['jenis'] == 'Transfer Bank') $warna = 'success';
                        if ($m['jenis'] == 'E-Wallet') $warna = 'warning text-dark';
                        ?>
                        <span class="badge bg-<?php echo $warna; ?>"><?php echo $m['jenis']; ?></span>
                        <h5 class="mt-2"><?php echo htmlspecialchars($m['nama']); ?></h5>
                        <?php if ($m['jenis'] == 'QRIS') { ?>
                            <?php if ($m['gambar'] != '' && file_exists('uploads/' . $m['gambar'])) { ?>
                                <img src="uploads/<?php echo $m['gambar']; ?>" height="110" class="border rounded mb-2">
                            <?php } else { ?>
                                <p class="text-danger small">Gambar QRIS belum diunggah</p>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="fs-5"><?php echo htmlspecialchars($m['nomor']); ?></div>
                            <div class="text-muted">a.n. <?php echo htmlspecialchars($m['atas_nama']); ?></div>
                        <?php } ?>
                        <div class="mt-2">
                            <button class="btn btn-sm btn-outline-utama" data-bs-toggle="modal" data-bs-target="#modalEdit" onclick="isiModalMetode(this)"
                                data-id="<?php echo $m['id']; ?>" data-jenis="<?php echo $m['jenis']; ?>" data-nama="<?php echo htmlspecialchars($m['nama']); ?>"
                                data-nomor="<?php echo htmlspecialchars($m['nomor']); ?>" data-atasnama="<?php echo htmlspecialchars($m['atas_nama']); ?>">Edit</button>
                            <a href="backend/delete_metode.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Hapus metode pembayaran ini?')">Hapus</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<!-- Modal tambah metode -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="backend/process_metode.php" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Metode Pembayaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" value="0">
                <label class="form-label">Jenis pembayaran</label>
                <select name="jenis" class="form-select mb-3" onchange="ubahJenis(this, 'tm')">
                    <option value="QRIS">QRIS</option>
                    <option value="Transfer Bank">Transfer Bank</option>
                    <option value="E-Wallet">E-Wallet</option>
                </select>
                <div id="tm-grup-qris">
                    <label class="form-label">Gambar QRIS</label>
                    <input type="file" name="gambar" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    <small class="text-muted">Unggah gambar QRIS kedai (JPG, PNG, atau WEBP, maksimal 2 MB).</small>
                </div>
                <div id="tm-grup-rekening" style="display:none">
                    <label class="form-label">Nama bank / e-wallet</label>
                    <input type="text" name="nama" class="form-control mb-3" placeholder="Contoh: BCA, DANA, GoPay">
                    <label class="form-label">Nomor rekening / nomor HP</label>
                    <input type="text" name="nomor" class="form-control mb-3">
                    <label class="form-label">Atas nama</label>
                    <input type="text" name="atas_nama" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-utama">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal edit metode -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="backend/process_metode.php" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Metode Pembayaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="em-id">
                <label class="form-label">Jenis pembayaran</label>
                <select name="jenis" id="em-jenis" class="form-select mb-3" onchange="ubahJenis(this, 'em')">
                    <option value="QRIS">QRIS</option>
                    <option value="Transfer Bank">Transfer Bank</option>
                    <option value="E-Wallet">E-Wallet</option>
                </select>
                <div id="em-grup-qris">
                    <label class="form-label">Ganti gambar QRIS (kosongkan kalau tidak diganti)</label>
                    <input type="file" name="gambar" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                </div>
                <div id="em-grup-rekening" style="display:none">
                    <label class="form-label">Nama bank / e-wallet</label>
                    <input type="text" name="nama" id="em-nama" class="form-control mb-3">
                    <label class="form-label">Nomor rekening / nomor HP</label>
                    <input type="text" name="nomor" id="em-nomor" class="form-control mb-3">
                    <label class="form-label">Atas nama</label>
                    <input type="text" name="atas_nama" id="em-atasnama" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-utama">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
</body>

</html>
