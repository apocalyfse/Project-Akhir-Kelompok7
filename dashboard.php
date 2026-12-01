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
$hari_ini   = date('Y-m-d');
$awal       = date('Y-m-d', strtotime('-29 days'));   // rekap 30 hari terakhir

// ----- kartu ringkasan -----
$q = mysqli_query($connect, "SELECT COUNT(*) AS jumlah FROM pesanan WHERE id_penjual=$id_penjual AND tanggal='$hari_ini' AND status!='dibatalkan'");
$pesanan_hari_ini = mysqli_fetch_assoc($q)['jumlah'];

$q = mysqli_query($connect, "SELECT COALESCE(SUM(total), 0) AS jumlah FROM pesanan WHERE id_penjual=$id_penjual AND tanggal='$hari_ini' AND status='selesai'");
$pendapatan_hari_ini = mysqli_fetch_assoc($q)['jumlah'];

$q = mysqli_query($connect, "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS pendapatan FROM pesanan
                             WHERE id_penjual=$id_penjual AND tanggal BETWEEN '$awal' AND '$hari_ini' AND status='selesai'");
$rekap30 = mysqli_fetch_assoc($q);

$q = mysqli_query($connect, "SELECT COUNT(*) AS jumlah FROM pesanan WHERE id_penjual=$id_penjual AND bayar='dibayar' AND status!='dibatalkan'");
$perlu_konfirmasi = mysqli_fetch_assoc($q)['jumlah'];

$q = mysqli_query($connect, "SELECT COUNT(*) AS jumlah FROM pesanan WHERE id_penjual=$id_penjual AND status IN ('menunggu', 'dimasak', 'siap')");
$sedang_diproses = mysqli_fetch_assoc($q)['jumlah'];

// ----- pendapatan 7 hari terakhir (untuk grafik dan tabel) -----
$label_hari = array();
$data_hari  = array();
$tabel_hari = array();
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $q   = mysqli_query($connect, "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS pendapatan FROM pesanan
                                   WHERE id_penjual=$id_penjual AND tanggal='$tgl' AND status='selesai'");
    $row = mysqli_fetch_assoc($q);
    $label_hari[] = date('d M', strtotime($tgl));
    $data_hari[]  = (int)$row['pendapatan'];
    $tabel_hari[] = array('tanggal' => $tgl, 'jumlah' => $row['jumlah'], 'pendapatan' => $row['pendapatan']);
}

// ----- rekap per status (30 hari) -----
$q_status = mysqli_query($connect, "SELECT status, COUNT(*) AS jumlah, SUM(total) AS nilai FROM pesanan
                                    WHERE id_penjual=$id_penjual AND tanggal BETWEEN '$awal' AND '$hari_ini'
                                    GROUP BY status ORDER BY jumlah DESC");

// ----- menu terlaris (30 hari, hanya pesanan selesai) -----
$q_laris = mysqli_query($connect, "SELECT d.nama_menu, SUM(d.jumlah) AS terjual, SUM(d.jumlah * d.harga) AS pendapatan
                                   FROM detail_pesanan d JOIN pesanan p ON d.id_pesanan = p.id
                                   WHERE p.id_penjual=$id_penjual AND p.status='selesai' AND p.tanggal BETWEEN '$awal' AND '$hari_ini'
                                   GROUP BY d.id_menu, d.nama_menu ORDER BY terjual DESC LIMIT 5");

// ----- rekap per metode pembayaran (30 hari) -----
$q_metode = mysqli_query($connect, "SELECT SUBSTRING_INDEX(metode, ' - ', 1) AS nama_metode, COUNT(*) AS jumlah, SUM(total) AS pendapatan
                                    FROM pesanan WHERE id_penjual=$id_penjual AND status='selesai' AND tanggal BETWEEN '$awal' AND '$hari_ini'
                                    GROUP BY nama_metode ORDER BY pendapatan DESC");

// ----- pesanan yang masih berjalan -----
$q_jalan = mysqli_query($connect, "SELECT pesanan.*, users.username FROM pesanan JOIN users ON pesanan.id_user = users.id
                                   WHERE pesanan.id_penjual=$id_penjual AND pesanan.status IN ('menunggu', 'dimasak', 'siap')
                                   ORDER BY pesanan.tanggal, pesanan.jam_ambil LIMIT 8");

$q_stan = mysqli_query($connect, "SELECT nama_stan FROM users WHERE id=$id_penjual");
$stan   = mysqli_fetch_assoc($q_stan);
include 'navbar.php';
?>

<div class="container mt-4">
    <h2 class="mb-0"><?php echo htmlspecialchars($stan['nama_stan']); ?></h2>
    <p class="text-muted">
        Rekap penjualan 30 hari terakhir (<?php echo date('d M', strtotime($awal)); ?> - <?php echo date('d M Y'); ?>)
    </p>
    <div class="alert alert-light border d-flex justify-content-between align-items-center mb-4">
        <div><strong>Atur jam pengambilan</strong><br><small class="text-muted">Ubah jadwal dan kuota pesanan untuk setiap slot.</small></div>
        <a href="atur_slot.php" class="btn btn-utama btn-sm">Atur Slot</a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="stat stat-biru"><small>Pesanan hari ini</small><h3><?php echo $pesanan_hari_ini; ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="stat stat-hijau"><small>Pendapatan hari ini</small><h3>Rp <?php echo number_format($pendapatan_hari_ini, 0, ',', '.'); ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="stat stat-oranye"><small>Pendapatan 30 hari</small><h3>Rp <?php echo number_format($rekap30['pendapatan'], 0, ',', '.'); ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="stat stat-ungu"><small>Pesanan selesai 30 hari</small><h3><?php echo $rekap30['jumlah']; ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="stat stat-merah"><small>Perlu konfirmasi pembayaran</small><h3><?php echo $perlu_konfirmasi; ?></h3></div></div>
        <div class="col-6 col-md-3"><div class="stat"><small>Sedang diproses</small><h3><?php echo $sedang_diproses; ?></h3></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h5 class="judul-bagian">Pendapatan 7 hari terakhir</h5>
                <canvas id="grafik" height="110"></canvas>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h5 class="judul-bagian">Rekap per status</h5>
                <table class="table table-sm mb-0">
                    <?php while ($s = mysqli_fetch_assoc($q_status)) { ?>
                        <tr>
                            <td><span class="badge bg-<?php echo $warna_status[$s['status']]; ?>"><?php echo ucfirst($s['status']); ?></span></td>
                            <td><?php echo $s['jumlah']; ?> pesanan</td>
                            <td class="text-end">Rp <?php echo number_format($s['nilai'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h5 class="judul-bagian">Rekap harian</h5>
                <table class="table table-sm mb-0">
                    <tr><th>Tanggal</th><th>Selesai</th><th class="text-end">Pendapatan</th></tr>
                    <?php foreach ($tabel_hari as $h) { ?>
                        <tr>
                            <td><?php echo date('d M', strtotime($h['tanggal'])); ?></td>
                            <td><?php echo $h['jumlah']; ?></td>
                            <td class="text-end">Rp <?php echo number_format($h['pendapatan'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h5 class="judul-bagian">Menu terlaris</h5>
                <table class="table table-sm mb-0">
                    <tr><th>Menu</th><th>Terjual</th><th class="text-end">Pendapatan</th></tr>
                    <?php
                    if (mysqli_num_rows($q_laris) == 0) {
                        echo '<tr><td colspan="3" class="text-muted">Belum ada data</td></tr>';
                    }
                    while ($l = mysqli_fetch_assoc($q_laris)) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($l['nama_menu']); ?></td>
                            <td><?php echo $l['terjual']; ?></td>
                            <td class="text-end">Rp <?php echo number_format($l['pendapatan'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <h5 class="judul-bagian">Rekap per metode bayar</h5>
                <table class="table table-sm mb-0">
                    <tr><th>Metode</th><th>Pesanan</th><th class="text-end">Pendapatan</th></tr>
                    <?php
                    if (mysqli_num_rows($q_metode) == 0) {
                        echo '<tr><td colspan="3" class="text-muted">Belum ada data</td></tr>';
                    }
                    while ($mt = mysqli_fetch_assoc($q_metode)) { ?>
                        <tr>
                            <td><?php echo htmlspecialchars($mt['nama_metode']); ?></td>
                            <td><?php echo $mt['jumlah']; ?></td>
                            <td class="text-end">Rp <?php echo number_format($mt['pendapatan'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php } ?>
                </table>
            </div></div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="judul-bagian mb-0">Pesanan yang masih berjalan</h5>
            <a href="pesanan.php" class="btn btn-sm btn-utama">Kelola pesanan</a>
        </div>
        <table class="table align-middle mt-2 mb-0">
            <tr><th>Ambil</th><th>Kode</th><th>Pelanggan</th><th>Total</th><th>Status saat ini</th></tr>
            <?php
            if (mysqli_num_rows($q_jalan) == 0) {
                echo '<tr><td colspan="5" class="text-muted text-center">Tidak ada pesanan yang sedang berjalan.</td></tr>';
            }
            while ($j = mysqli_fetch_assoc($q_jalan)) { ?>
                <tr>
                    <td><?php echo date('d M', strtotime($j['tanggal'])); ?>, <?php echo $j['jam_ambil']; ?></td>
                    <td class="fw-bold"><?php echo $j['kode']; ?></td>
                    <td><?php echo htmlspecialchars($j['username']); ?></td>
                    <td>Rp <?php echo number_format($j['total'], 0, ',', '.'); ?></td>
                    <td>
                        <span class="badge bg-<?php echo $warna_status[$j['status']]; ?>"><?php echo ucfirst($j['status']); ?></span>
                        <small class="text-muted"><?php echo keterangan_status($j['status'], $j['bayar']); ?></small>
                    </td>
                </tr>
            <?php } ?>
        </table>
    </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // grafik batang pendapatan 7 hari (data dari PHP)
    new Chart(document.getElementById('grafik'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($label_hari); ?>,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: <?php echo json_encode($data_hari); ?>,
                backgroundColor: '#7b0f12'
            }]
        },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
</script>
</body>

</html>
