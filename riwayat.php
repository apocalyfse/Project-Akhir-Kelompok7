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

$id_user = $_SESSION['id'];
$query   = mysqli_query($connect, "SELECT pesanan.*, users.nama_stan FROM pesanan JOIN users ON pesanan.id_penjual = users.id
                                   WHERE pesanan.id_user=$id_user ORDER BY pesanan.id DESC");
include 'navbar.php';
?>

<div class="container mt-4">
    <h2>Riwayat Pesanan</h2>
    <?php
    if (isset($_GET['message'])) {
        $message = $_GET['message'];
        if ($message == 'order_cancelled') {
            echo '<div class="alert alert-primary">Pesanan dibatalkan.</div>';
        } elseif ($message == 'failed') {
            echo '<div class="alert alert-danger">Proses gagal, silakan coba lagi.</div>';
        }
    }

    if (mysqli_num_rows($query) == 0) {
        echo '<p class="text-muted">Belum ada pesanan.</p>';
    }

    while ($p = mysqli_fetch_assoc($query)) {
    ?>
        <div class="card shadow-sm mb-3 border-0">
            <div class="card-body d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <div class="kode-pesanan"><?php echo $p['kode']; ?></div>
                    <div><?php echo htmlspecialchars($p['nama_stan']); ?></div>
                    <small class="text-muted">Ambil <?php echo date('d M Y', strtotime($p['tanggal'])); ?>, <?php echo $p['jam_ambil']; ?></small>
                    <?php
                    // isi pesanan
                    $q_detail = mysqli_query($connect, "SELECT * FROM detail_pesanan WHERE id_pesanan=" . $p['id']);
                    while ($d = mysqli_fetch_assoc($q_detail)) {
                        echo '<div>' . $d['jumlah'] . ' x ' . htmlspecialchars($d['nama_menu']) . '</div>';
                    }
                    ?>
                    <small class="text-primary fw-semibold"><?php echo keterangan_status($p['status'], $p['bayar']); ?></small>
                </div>
                <div class="text-end">
                    <span class="badge bg-<?php echo $warna_status[$p['status']]; ?>"><?php echo ucfirst($p['status']); ?></span>
                    <?php if ($p['status'] != 'dibatalkan') { ?>
                        <span class="badge bg-<?php echo $warna_bayar[$p['bayar']]; ?>"><?php echo $teks_bayar[$p['bayar']]; ?></span>
                    <?php } ?>
                    <div class="fw-bold">Rp <?php echo number_format($p['total'], 0, ',', '.'); ?></div>
                    <a href="struk.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-secondary mt-1">Struk</a>
                    <?php if ($p['status'] != 'dibatalkan' && $p['bayar'] != 'lunas') { ?>
                        <a href="bayar.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-utama mt-1">
                            <?php
                            if ($p['bayar'] == 'belum') {
                                echo 'Bayar sekarang';
                            } else {
                                echo 'Lihat pembayaran';
                            }
                            ?>
                        </a>
                    <?php } ?>
                    <?php if ($p['status'] == 'menunggu') { ?>
                        <a href="backend/batal_pesanan.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger mt-1"
                            onclick="return confirm('Batalkan pesanan ini?')">Batalkan</a>
                    <?php } ?>
                </div>
            </div>
        </div>
    <?php } ?>
</div>

<script>
    // muat ulang tiap 15 detik supaya status selalu terbaru
    setTimeout(function() { location.reload(); }, 15000);
</script>
</body>

</html>
