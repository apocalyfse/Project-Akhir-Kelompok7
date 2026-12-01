<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['status'] != true) {
    header("Location: login.php?message=not_logged_in");
    exit();
}
include 'backend/connect.php';

$id      = (int)$_GET['id'];
$id_akun = $_SESSION['id'];

// struk boleh dilihat pelanggan pemesan atau penjual pemilik pesanan
$query = mysqli_query($connect, "SELECT pesanan.*, pelanggan.username AS pelanggan, kedai.nama_stan
                                 FROM pesanan
                                 JOIN users pelanggan ON pesanan.id_user = pelanggan.id
                                 JOIN users kedai ON pesanan.id_penjual = kedai.id
                                 WHERE pesanan.id=$id AND (pesanan.id_user=$id_akun OR pesanan.id_penjual=$id_akun)");
$p = mysqli_fetch_assoc($query);
if (!$p) {
    header("Location: index.php");
    exit();
}
$q_detail = mysqli_query($connect, "SELECT * FROM detail_pesanan WHERE id_pesanan=$id");
include 'navbar.php';
?>

<div class="container mt-4">
    <?php
    if (isset($_GET['message']) && $_GET['message'] == 'bukti_terkirim') {
        echo '<div class="alert alert-success no-print">Bukti pembayaran terkirim. Tunggu konfirmasi dari penjual, dan simpan struk ini.</div>';
    }
    ?>
    <div class="struk">
        <div class="text-center">
            <h4 class="mb-0">KANTINKU</h4>
            <div><?php echo htmlspecialchars($p['nama_stan']); ?></div>
            <small>Kantin Melati, UPN &quot;Veteran&quot; Yogyakarta</small>
        </div>
        <hr>
        <div class="text-center">
            <small>KODE PENGAMBILAN</small>
            <div class="kode-pesanan"><?php echo $p['kode']; ?></div>
        </div>
        <hr>
        <div>Pelanggan : <?php echo htmlspecialchars($p['pelanggan']); ?></div>
        <div>Dipesan   : <?php echo date('d/m/Y H:i', strtotime($p['dibuat'])); ?></div>
        <div>Ambil     : <?php echo date('d/m/Y', strtotime($p['tanggal'])); ?>, <?php echo $p['jam_ambil']; ?></div>
        <hr>
        <?php while ($d = mysqli_fetch_assoc($q_detail)) { ?>
            <div class="d-flex justify-content-between">
                <span><?php echo $d['jumlah']; ?> x <?php echo htmlspecialchars($d['nama_menu']); ?></span>
                <span><?php echo number_format($d['harga'] * $d['jumlah'], 0, ',', '.'); ?></span>
            </div>
        <?php } ?>
        <hr>
        <div class="d-flex justify-content-between fw-bold"><span>TOTAL</span><span>Rp <?php echo number_format($p['total'], 0, ',', '.'); ?></span></div>
        <hr>
        <div>Metode    : <?php echo htmlspecialchars($p['metode']); ?></div>
        <div>Pembayaran: <?php echo strtoupper($teks_bayar[$p['bayar']]); ?></div>
        <div>Status    : <?php echo strtoupper($p['status']); ?></div>
        <?php if ($p['catatan'] != '') { ?><div>Catatan   : <?php echo htmlspecialchars($p['catatan']); ?></div><?php } ?>
        <hr>
        <div class="text-center"><small>Tunjukkan kode ini ke penjual.<br>Terima kasih sudah memesan!</small></div>
    </div>

    <div class="text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-gelap">Cetak struk</button>
        <?php if ($_SESSION['role'] == 'pelanggan') { ?>
            <?php if ($p['bayar'] != 'lunas' && $p['status'] != 'dibatalkan') { ?>
                <a href="bayar.php?id=<?php echo $p['id']; ?>" class="btn btn-utama">Ke halaman pembayaran</a>
            <?php } ?>
            <a href="riwayat.php" class="btn btn-secondary">Riwayat pesanan</a>
        <?php } else { ?>
            <a href="riwayat_penjualan.php" class="btn btn-secondary">Riwayat penjualan</a>
        <?php } ?>
    </div>
</div>
</body>

</html>
