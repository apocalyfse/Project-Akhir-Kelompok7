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

// menu yang dicentang di keranjang
$pilihan = array();
if (isset($_GET['pilih'])) {
    $pilihan = $_GET['pilih'];
}
if (count($pilihan) == 0) {
    header("Location: keranjang.php?message=pilih_kosong");
    exit();
}

$total      = 0;
$id_penjual = 0;
$daftar     = array();
foreach ($pilihan as $id_menu) {
    $id_menu = (int)$id_menu;
    $query   = mysqli_query($connect, "SELECT * FROM menu WHERE id=$id_menu");
    $m       = mysqli_fetch_assoc($query);
    // harus ada di keranjang dan berasal dari satu kedai
    if (!isset($_SESSION['keranjang'][$id_menu]) || !$m || ($id_penjual != 0 && $id_penjual != $m['id_penjual'])) {
        header("Location: keranjang.php?message=pilih_kosong");
        exit();
    }
    $id_penjual  = $m['id_penjual'];
    $m['jumlah'] = $_SESSION['keranjang'][$id_menu];
    $daftar[]    = $m;
    $total       = $total + $m['harga'] * $m['jumlah'];
}

$query = mysqli_query($connect, "SELECT nama_stan FROM users WHERE id=$id_penjual");
$stan  = mysqli_fetch_assoc($query);

// Ambil jadwal dan kuota khusus kedai yang dipilih
siapkan_slot_default($connect, $id_penjual);
$q_daftar_slot = mysqli_query($connect, "SELECT * FROM pengaturan_slot WHERE id_penjual=$id_penjual AND aktif=1 ORDER BY jam_ambil");
$daftar_slot = array();
while ($baris_slot = mysqli_fetch_assoc($q_daftar_slot)) {
    $daftar_slot[] = $baris_slot;
}

// metode pembayaran yang ditambahkan penjual
$q_metode = mysqli_query($connect, "SELECT * FROM metode_bayar WHERE id_penjual=$id_penjual ORDER BY jenis, nama");
$ada_metode = mysqli_num_rows($q_metode);

// tanggal pengambilan, default hari ini
$hari_ini = date('Y-m-d');
$tanggal  = $hari_ini;

// kalau jam terakhir hari ini sudah lewat, tanggal otomatis besok
$jam_terakhir = count($daftar_slot) > 0 ? substr(end($daftar_slot)['jam_ambil'], 0, 5) : '18:00';
$hari_ini_habis = false;
if (date('H:i') >= $jam_terakhir) {
    $hari_ini_habis = true;
    $tanggal = date('Y-m-d', strtotime('+1 day'));
}
if (isset($_GET['tanggal']) && $_GET['tanggal'] >= $hari_ini) {
    $tanggal = date('Y-m-d', strtotime($_GET['tanggal']));
}
include 'navbar.php';
?>

<div class="container mt-4">
    <h2>Checkout</h2>
    <?php
    if (isset($_GET['message']) && $_GET['message'] == 'slot_full') {
        echo '<div class="alert alert-danger">Slot penuh atau sudah lewat, pilih slot lain.</div>';
    }
    ?>

    <div class="card card-body mb-3">
        <strong><?php echo htmlspecialchars($stan['nama_stan']); ?></strong>
        <?php foreach ($daftar as $m) { ?>
            <div class="d-flex justify-content-between">
                <span><?php echo $m['jumlah']; ?> x <?php echo htmlspecialchars($m['nama_menu']); ?></span>
                <span>Rp <?php echo number_format($m['harga'] * $m['jumlah'], 0, ',', '.'); ?></span>
            </div>
        <?php } ?>
        <hr class="my-2">
        <div class="d-flex justify-content-between fw-bold"><span>Total</span><span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span></div>
    </div>

    <?php if ($hari_ini_habis) { ?>
        <div class="alert alert-info">Semua jam pengambilan hari ini sudah lewat, jadi pesanan dibuat untuk besok. Kamu bisa memilih tanggal lain di bawah.</div>
    <?php } ?>

    <form method="GET" class="row g-2 mb-3">
        <?php foreach ($daftar as $m) { ?>
            <input type="hidden" name="pilih[]" value="<?php echo $m['id']; ?>">
        <?php } ?>
        <div class="col-auto"><label class="col-form-label">Tanggal pengambilan</label></div>
        <div class="col-auto"><input type="date" name="tanggal" class="form-control" min="<?php echo $hari_ini; ?>" value="<?php echo $tanggal; ?>"></div>
        <div class="col-auto"><button type="submit" class="btn btn-gelap">Lihat slot</button></div>
    </form>

    <form method="POST" action="backend/process_checkout.php">
        <?php foreach ($daftar as $m) { ?>
            <input type="hidden" name="pilih[]" value="<?php echo $m['id']; ?>">
        <?php } ?>
        <input type="hidden" name="tanggal" value="<?php echo $tanggal; ?>">

        <p class="fw-semibold">Pilih jam pengambilan</p>
        <div class="row g-2 mb-3">
            <?php
            foreach ($daftar_slot as $slot) {
                // hitung pesanan yang sudah memakai jam ini
                $jam_slot = $slot['jam_ambil'];
                $kuota_slot = (int)$slot['kuota'];
                $q_slot = mysqli_query($connect, "SELECT COUNT(*) AS jumlah FROM pesanan WHERE id_penjual=$id_penjual AND tanggal='$tanggal' AND jam_ambil='$jam_slot' AND status!='dibatalkan'");
                $sisa   = $kuota_slot - mysqli_fetch_assoc($q_slot)['jumlah'];
                $nonaktif = false;
                $keterangan = "Sisa " . $sisa . " slot";
                if ($sisa <= 0) {
                    $nonaktif   = true;
                    $keterangan = "Penuh";
                }
                if ($tanggal == $hari_ini && substr($jam_slot, 0, 5) <= date('H:i')) {
                    $nonaktif   = true;
                    $keterangan = "Sudah lewat";
                }
            ?>
                <div class="col-6 col-md-3">
                    <label class="card card-body <?php if ($nonaktif) echo 'bg-light text-muted'; ?>">
                        <span><input type="radio" name="jam_ambil" value="<?php echo htmlspecialchars($jam_slot); ?>" <?php if ($nonaktif) echo 'disabled'; ?> required> <strong><?php echo htmlspecialchars($jam_slot); ?></strong></span>
                        <small><?php echo $keterangan; ?></small>
                    </label>
                </div>
            <?php } ?>
        </div>

        <p class="fw-semibold">Metode pembayaran</p>
        <?php if ($ada_metode == 0) { ?>
            <div class="alert alert-warning">Kedai ini belum menambahkan metode pembayaran, jadi pesanan belum bisa dibuat.</div>
        <?php } ?>
        <div class="row g-2 mb-3">
            <?php while ($mb = mysqli_fetch_assoc($q_metode)) { ?>
                <div class="col-md-6">
                    <label class="card card-body">
                        <span><input type="radio" name="id_metode" value="<?php echo $mb['id']; ?>" required> <strong><?php echo htmlspecialchars($mb['nama']); ?></strong>
                            <span class="badge bg-secondary"><?php echo $mb['jenis']; ?></span></span>
                        <small>
                            <?php
                            if ($mb['jenis'] == 'QRIS') {
                                echo 'Scan kode QR kedai lewat aplikasi e-wallet atau m-banking';
                            } else {
                                echo htmlspecialchars($mb['nomor']) . ' a.n. ' . htmlspecialchars($mb['atas_nama']);
                            }
                            ?>
                        </small>
                    </label>
                </div>
            <?php } ?>
        </div>

        <label class="form-label">Catatan untuk penjual (opsional)</label>
        <input type="text" name="catatan" class="form-control mb-3" maxlength="200" placeholder="Contoh: sambal dipisah">
        <a href="keranjang.php" class="btn btn-secondary">Kembali</a>
        <button type="submit" class="btn btn-utama" <?php if ($ada_metode == 0) echo 'disabled'; ?>>Buat Pesanan &amp; Bayar</button>
    </form>
</div>
</body>

</html>
