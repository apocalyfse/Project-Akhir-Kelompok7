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
$kategori   = "";
if (isset($_GET['kategori'])) {
    $kategori = mysqli_real_escape_string($connect, $_GET['kategori']);
}

if ($kategori == "") {
    $query = mysqli_query($connect, "SELECT * FROM menu WHERE id_penjual=$id_penjual ORDER BY kategori, nama_menu");
} else {
    $query = mysqli_query($connect, "SELECT * FROM menu WHERE id_penjual=$id_penjual AND kategori='$kategori' ORDER BY nama_menu");
}
include 'navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="mb-0">Menu Saya</h2>
        <button class="btn btn-utama" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="bi bi-plus-lg"></i> Tambah Menu</button>
    </div>
    <?php
    if (isset($_GET['message'])) {
        $message = $_GET['message'];
        if ($message == 'menu_added') {
            echo '<div class="alert alert-success">Menu berhasil ditambahkan.</div>';
        } elseif ($message == 'menu_edited') {
            echo '<div class="alert alert-success">Menu berhasil diubah.</div>';
        } elseif ($message == 'menu_deleted') {
            echo '<div class="alert alert-primary">Menu berhasil dihapus.</div>';
        }
    }
    ?>

    <div class="mb-3">
        <a href="menu.php" class="chip <?php if ($kategori == '') echo 'aktif'; ?>">Semua</a>
        <?php foreach ($daftar_kategori as $k) { ?>
            <a href="menu.php?kategori=<?php echo $k; ?>" class="chip chip-<?php echo $k; ?> <?php if ($kategori == $k) echo 'aktif'; ?>"><?php echo $k; ?></a>
        <?php } ?>
    </div>

    <div class="row">
        <?php if (mysqli_num_rows($query) == 0) { echo '<p class="text-muted">Belum ada menu.</p>'; } ?>
        <?php while ($m = mysqli_fetch_assoc($query)) { ?>
            <div class="col-6 col-md-3 mb-3">
                <div class="kartu-menu">
                    <?php if ($m['foto'] != '' && file_exists('uploads/' . $m['foto'])) { ?>
                        <img src="uploads/<?php echo $m['foto']; ?>" class="foto-menu" alt="<?php echo htmlspecialchars($m['nama_menu']); ?>">
                    <?php } else { ?>
                        <div class="foto-menu foto-kosong"><i class="bi bi-image"></i></div>
                    <?php } ?>
                    <div class="p-3">
                        <span class="tag-kat tag-<?php echo $m['kategori']; ?>"><?php echo $m['kategori']; ?></span>
                        <div class="fw-semibold mt-1"><?php echo htmlspecialchars($m['nama_menu']); ?></div>
                        <small class="d-block text-secondary" style="min-height:2.6em"><?php echo htmlspecialchars($m['deskripsi']); ?></small>
                        <div class="d-flex justify-content-between align-items-center mt-1 mb-2">
                            <span class="harga">Rp <?php echo number_format($m['harga'], 0, ',', '.'); ?></span>
                            <small>Stok <?php echo $m['stok']; ?></small>
                        </div>
                        <button class="btn btn-sm btn-outline-utama" data-bs-toggle="modal" data-bs-target="#modalEdit" onclick="isiModalMenu(this)"
                            data-id="<?php echo $m['id']; ?>" data-nama="<?php echo htmlspecialchars($m['nama_menu']); ?>"
                            data-kategori="<?php echo $m['kategori']; ?>" data-harga="<?php echo $m['harga']; ?>"
                            data-stok="<?php echo $m['stok']; ?>" data-deskripsi="<?php echo htmlspecialchars($m['deskripsi']); ?>">Edit</button>
                        <a href="backend/delete_menu.php?id=<?php echo $m['id']; ?>" class="btn btn-sm btn-outline-danger"
                            onclick="return confirm('Hapus menu ini?')">Hapus</a>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<!-- Modal tambah menu -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="backend/process_menu.php" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Menu</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" value="0">
                <label class="form-label">Nama menu</label>
                <input type="text" name="nama_menu" class="form-control mb-3" required>
                <label class="form-label">Kategori</label>
                <select name="kategori" class="form-select mb-3">
                    <?php foreach ($daftar_kategori as $k) { ?><option><?php echo $k; ?></option><?php } ?>
                </select>
                <label class="form-label">Deskripsi singkat</label>
                <textarea name="deskripsi" class="form-control mb-3" rows="2" maxlength="255"></textarea>
                <div class="row">
                    <div class="col-6"><label class="form-label">Harga (Rp)</label><input type="number" name="harga" min="0" class="form-control mb-3" required></div>
                    <div class="col-6"><label class="form-label">Stok</label><input type="number" name="stok" min="0" class="form-control mb-3" required></div>
                </div>
                <label class="form-label">Foto menu</label>
                <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                <small class="text-muted">JPG, PNG, atau WEBP, maksimal 2 MB.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-utama">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal edit menu -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="backend/process_menu.php" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Menu</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="edit-id">
                <label class="form-label">Nama menu</label>
                <input type="text" name="nama_menu" id="edit-nama" class="form-control mb-3" required>
                <label class="form-label">Kategori</label>
                <select name="kategori" id="edit-kategori" class="form-select mb-3">
                    <?php foreach ($daftar_kategori as $k) { ?><option><?php echo $k; ?></option><?php } ?>
                </select>
                <label class="form-label">Deskripsi singkat</label>
                <textarea name="deskripsi" id="edit-deskripsi" class="form-control mb-3" rows="2" maxlength="255"></textarea>
                <div class="row">
                    <div class="col-6"><label class="form-label">Harga (Rp)</label><input type="number" name="harga" id="edit-harga" min="0" class="form-control mb-3" required></div>
                    <div class="col-6"><label class="form-label">Stok</label><input type="number" name="stok" id="edit-stok" min="0" class="form-control mb-3" required></div>
                </div>
                <label class="form-label">Ganti foto (kosongkan kalau tidak diganti)</label>
                <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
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
