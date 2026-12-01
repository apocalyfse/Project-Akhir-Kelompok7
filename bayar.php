<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['status'] != true) {
    header("Location: login.php?message=not_logged_in");
    exit();
}
if ($_SESSION['role'] != 'pelanggan') {
    header("Location: dashboard.php");
    exit();
}
include 'backend/connect.php';

$id      = (int)$_GET['id'];
$id_user = $_SESSION['id'];

// pesanan harus milik sendiri; data pembayaran diambil dari metode yang dipilih
$query = mysqli_query($connect, "SELECT pesanan.*, users.nama_stan, mb.jenis, mb.nama AS nama_metode, mb.nomor, mb.atas_nama, mb.gambar
                                 FROM pesanan
                                 JOIN users ON pesanan.id_penjual = users.id
                                 LEFT JOIN metode_bayar mb ON pesanan.id_metode = mb.id
                                 WHERE pesanan.id=$id AND pesanan.id_user=$id_user");
$p = mysqli_fetch_assoc($query);
if (!$p) {
    header("Location: riwayat.php");
    exit();
}
include 'navbar.php';
?>

<div class="container mt-4">
    <main class="kartu-form shadow-sm mt-0" style="max-width:600px">
        <h3 class="text-center">Pembayaran</h3>
        <?php
        if (isset($_GET['message'])) {
            $message = $_GET['message'];
            if ($message == 'order_success') {
                echo '<div class="alert alert-success">Pesanan berhasil dibuat! Silakan lakukan pembayaran di bawah ini.</div>';
            } elseif ($message == 'bayar_gagal') {
                echo '<div class="alert alert-danger">Upload bukti gagal. Gunakan gambar JPG/PNG/WEBP maksimal 2 MB.</div>';
            }
        }
        ?>

        <div class="text-center mb-3">
            <div class="kode-pesanan"><?php echo $p['kode']; ?></div>
            <div><?php echo htmlspecialchars($p['nama_stan']); ?> &middot; Ambil <?php echo date('d M Y', strtotime($p['tanggal'])); ?>, <?php echo $p['jam_ambil']; ?></div>
            <div class="fs-3 harga">Rp <?php echo number_format($p['total'], 0, ',', '.'); ?></div>
            <span class="badge bg-<?php echo $warna_bayar[$p['bayar']]; ?>"><?php echo $teks_bayar[$p['bayar']]; ?></span>
        </div>

        <?php if ($p['status'] == 'dibatalkan') { ?>
            <div class="alert alert-secondary">Pesanan ini dibatalkan, tidak perlu dibayar.</div>
        <?php } elseif ($p['bayar'] == 'lunas') { ?>
            <div class="alert alert-success">Pembayaran sudah dikonfirmasi penjual.</div>
            <a href="struk.php?id=<?php echo $p['id']; ?>" class="btn btn-utama w-100">Lihat struk pembelian</a>
        <?php } else { ?>
            <p class="fw-semibold mb-1">Metode: <?php echo htmlspecialchars($p['metode']); ?></p>
            <?php if ($p['jenis'] == 'QRIS') { ?>
                <p class="small">Buka aplikasi e-wallet atau m-banking, scan QRIS di bawah, lalu bayar sesuai total.</p>
                <?php if ($p['gambar'] != '' && file_exists('uploads/' . $p['gambar'])) { ?>
                    <div class="text-center mb-3"><img src="uploads/<?php echo $p['gambar']; ?>" style="max-width:260px" class="img-fluid border rounded"></div>
                <?php } else { ?>
                    <div class="alert alert-warning">Penjual belum mengunggah gambar QRIS. Hubungi penjual.</div>
                <?php } ?>
            <?php } elseif ($p['jenis'] != '') { ?>
                <p class="small">Transfer sesuai total lewat aplikasi m-banking atau e-wallet ke:</p>
                <div class="alert alert-light border text-center">
                    <div class="fw-bold"><?php echo htmlspecialchars($p['nama_metode']); ?></div>
                    <div class="fs-5"><?php echo htmlspecialchars($p['nomor']); ?></div>
                    <div>a.n. <?php echo htmlspecialchars($p['atas_nama']); ?></div>
                </div>
            <?php } else { ?>
                <div class="alert alert-warning">Metode pembayaran sudah dihapus penjual. Hubungi penjual.</div>
            <?php } ?>

            <?php if ($p['bukti'] != '' && file_exists('uploads/' . $p['bukti'])) { ?>
                <p class="small text-muted mb-1">Bukti yang sudah dikirim:</p>
                <img src="uploads/<?php echo $p['bukti']; ?>" height="110" class="mb-3 border rounded">
            <?php } ?>

            <form method="POST" action="backend/process_bayar.php" enctype="multipart/form-data">
                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                <label class="form-label">Upload bukti pembayaran (screenshot)</label>
                <input type="file" name="bukti" class="form-control mb-3" accept=".jpg,.jpeg,.png,.webp" required>
                <button type="submit" class="btn btn-utama w-100">Kirim bukti pembayaran</button>
            </form>
        <?php } ?>
        <a href="riwayat.php" class="btn btn-outline-secondary w-100 mt-2">Ke riwayat pesanan</a>
    </main>
</div>
</body>

</html>
