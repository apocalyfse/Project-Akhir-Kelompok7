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

// filter: rentang tanggal, status, dan kata kunci (kode / pelanggan)
$dari   = date('Y-m-d', strtotime('-29 days'));
$sampai = date('Y-m-d');
$status = "";
$cari   = "";
if (isset($_GET['dari']) && $_GET['dari'] != '') {
    $dari = date('Y-m-d', strtotime($_GET['dari']));
}
if (isset($_GET['sampai']) && $_GET['sampai'] != '') {
    $sampai = date('Y-m-d', strtotime($_GET['sampai']));
}
if (isset($_GET['status'])) {
    $status = mysqli_real_escape_string($connect, $_GET['status']);
}
if (isset($_GET['cari'])) {
    $cari = mysqli_real_escape_string($connect, $_GET['cari']);
}

$where = "pesanan.id_penjual=$id_penjual AND pesanan.tanggal BETWEEN '$dari' AND '$sampai'
          AND (pesanan.kode LIKE '%$cari%' OR users.username LIKE '%$cari%')";
if ($status != '') {
    $where .= " AND pesanan.status='$status'";
}

// ringkasan dari hasil filter
$q = mysqli_query($connect, "SELECT COUNT(*) AS jumlah,
                                    COALESCE(SUM(CASE WHEN pesanan.status='selesai' THEN pesanan.total END), 0) AS pendapatan,
                                    COALESCE(SUM(CASE WHEN pesanan.status='dibatalkan' THEN 1 END), 0) AS batal
                             FROM pesanan JOIN users ON pesanan.id_user = users.id WHERE $where");
$ringkas = mysqli_fetch_assoc($q);

// pagination: 10 baris per halaman
$per_halaman = 10;
$halaman     = 1;
if (isset($_GET['page']) && $_GET['page'] > 0) {
    $halaman = (int)$_GET['page'];
}
$jumlah_halaman = max(1, ceil($ringkas['jumlah'] / $per_halaman));
$offset         = ($halaman - 1) * $per_halaman;

$query = mysqli_query($connect, "SELECT pesanan.*, users.username FROM pesanan JOIN users ON pesanan.id_user = users.id
                                 WHERE $where ORDER BY pesanan.tanggal DESC, pesanan.id DESC
                                 LIMIT $per_halaman OFFSET $offset");

$link_filter = "dari=$dari&sampai=$sampai&status=$status&cari=" . urlencode($cari);
include 'navbar.php';
?>

<div class="container mt-4">
    <h2>Riwayat Penjualan</h2>
    <p class="text-muted">Semua pesanan kedai kamu, lengkap dengan status dan keterangan sedang diapakan pesanan itu.</p>

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="stat stat-biru"><small>Jumlah pesanan</small><h3><?php echo $ringkas['jumlah']; ?></h3></div></div>
        <div class="col-md-4"><div class="stat stat-hijau"><small>Pendapatan (pesanan selesai)</small><h3>Rp <?php echo number_format($ringkas['pendapatan'], 0, ',', '.'); ?></h3></div></div>
        <div class="col-md-4"><div class="stat stat-merah"><small>Pesanan dibatalkan</small><h3><?php echo $ringkas['batal']; ?></h3></div></div>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-2"><input type="date" name="dari" class="form-control" value="<?php echo $dari; ?>"></div>
        <div class="col-md-2"><input type="date" name="sampai" class="form-control" value="<?php echo $sampai; ?>"></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <option value="menunggu" <?php if ($status == 'menunggu') echo 'selected'; ?>>Menunggu</option>
                <option value="dimasak" <?php if ($status == 'dimasak') echo 'selected'; ?>>Dimasak</option>
                <option value="siap" <?php if ($status == 'siap') echo 'selected'; ?>>Siap</option>
                <option value="selesai" <?php if ($status == 'selesai') echo 'selected'; ?>>Selesai</option>
                <option value="dibatalkan" <?php if ($status == 'dibatalkan') echo 'selected'; ?>>Dibatalkan</option>
            </select>
        </div>
        <div class="col-md-3"><input type="text" name="cari" class="form-control" placeholder="Cari kode atau pelanggan" value="<?php echo htmlspecialchars($cari); ?>"></div>
        <div class="col-md-1"><button type="submit" class="btn btn-utama w-100">Filter</button></div>
        <div class="col-md-2"><a href="backend/ekspor_csv.php?dari=<?php echo $dari; ?>&sampai=<?php echo $sampai; ?>" class="btn btn-gelap w-100">Ekspor CSV</a></div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle bg-white">
            <tr class="table-light">
                <th>Tanggal ambil</th><th>Kode</th><th>Pelanggan</th><th>Metode</th><th>Total</th><th>Status</th><th>Sedang diapakan?</th><th></th>
            </tr>
            <?php
            if (mysqli_num_rows($query) == 0) {
                echo '<tr><td colspan="8" class="text-center text-muted">Tidak ada data.</td></tr>';
            }
            while ($p = mysqli_fetch_assoc($query)) { ?>
                <tr>
                    <td><?php echo date('d M Y', strtotime($p['tanggal'])); ?><br><small class="text-muted"><?php echo $p['jam_ambil']; ?></small></td>
                    <td class="fw-bold"><?php echo $p['kode']; ?></td>
                    <td><?php echo htmlspecialchars($p['username']); ?></td>
                    <td><small><?php echo htmlspecialchars($p['metode']); ?></small></td>
                    <td>Rp <?php echo number_format($p['total'], 0, ',', '.'); ?></td>
                    <td>
                        <span class="badge bg-<?php echo $warna_status[$p['status']]; ?>"><?php echo ucfirst($p['status']); ?></span>
                        <?php if ($p['status'] != 'dibatalkan') { ?><span class="badge bg-<?php echo $warna_bayar[$p['bayar']]; ?>"><?php echo $teks_bayar[$p['bayar']]; ?></span><?php } ?>
                    </td>
                    <td><small><?php echo keterangan_status($p['status'], $p['bayar']); ?></small></td>
                    <td><a href="struk.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-secondary">Struk</a></td>
                </tr>
            <?php } ?>
        </table>
    </div>

    <nav>
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $jumlah_halaman; $i++) { ?>
                <li class="page-item <?php if ($i == $halaman) echo 'active'; ?>">
                    <a class="page-link" href="riwayat_penjualan.php?<?php echo $link_filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php } ?>
        </ul>
    </nav>
</div>
</body>

</html>
