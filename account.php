<?php
session_start();
if (!isset($_SESSION['status']) || $_SESSION['status'] != true) {
    header("Location: login.php?message=not_logged_in");
    exit();
}
include 'backend/connect.php';

$id    = $_SESSION['id'];
$query = mysqli_query($connect, "SELECT * FROM users WHERE id=$id");
$data  = mysqli_fetch_assoc($query);
if (!$data) {
    header("Location: backend/logout.php");
    exit();
}
include 'navbar.php';
?>

<div class="container mt-4">
    <main class="kartu-form shadow-sm mt-0">
        <h3 class="text-center">My Profile</h3>
        <?php
        if (isset($_GET['message'])) {
            $message = $_GET['message'];
            if ($message == 'used_username') {
                echo '<div class="alert alert-warning">Username sudah dipakai, gunakan username lain.</div>';
            } elseif ($message == 'password_lemah') {
                echo '<div class="alert alert-danger">Password baru belum memenuhi aturan.</div>';
            } elseif ($message == 'password_beda') {
                echo '<div class="alert alert-danger">Konfirmasi password tidak sama.</div>';
            } elseif ($message == 'edit_successful') {
                echo '<div class="alert alert-success">Data akun berhasil disimpan.</div>';
            } elseif ($message == 'failed') {
                echo '<div class="alert alert-danger">Data akun gagal disimpan.</div>';
            }
        }
        ?>
        <form method="POST" action="backend/process_edit_account.php" onsubmit="return cekKonfirmasi(this) && konfirmasiPassword(this)">
            <label class="form-label text-muted">Username</label>
            <input type="text" class="form-control mb-3" name="username" value="<?php echo htmlspecialchars($data['username']); ?>" required>
            <label class="form-label text-muted">Email</label>
            <input type="email" class="form-control mb-3" name="email" value="<?php echo htmlspecialchars($data['email']); ?>" required>
            <?php if ($data['role'] == 'penjual') { ?>
                <label class="form-label text-muted">Nama kedai</label>
                <input type="text" class="form-control mb-3" name="nama_stan" value="<?php echo htmlspecialchars($data['nama_stan']); ?>" required>
            <?php } ?>

            <label class="form-label text-muted">Password baru</label>
            <div class="input-group">
                <input type="password" class="form-control" name="password" id="pw-akun" oninput="cekPassword(this)"
                    pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}|"
                    title="Minimal 8 karakter, ada huruf besar, huruf kecil, angka, dan simbol"
                    placeholder="Kosongkan kalau tidak ingin mengganti password">
                <button type="button" class="btn btn-outline-secondary" onclick="lihatPassword('pw-akun', this)">Lihat</button>
            </div>
            <ul class="syarat mt-2">
                <li id="syarat-panjang">Minimal 8 karakter</li>
                <li id="syarat-besar">Ada huruf besar (A-Z)</li>
                <li id="syarat-kecil">Ada huruf kecil (a-z)</li>
                <li id="syarat-angka">Ada angka (0-9)</li>
                <li id="syarat-simbol">Ada simbol (contoh: @ # ! $)</li>
            </ul>
            <label class="form-label text-muted mt-2">Konfirmasi password baru</label>
            <input type="password" class="form-control mb-3" name="konfirmasi">

            <div class="d-flex justify-content-between">
                <button type="submit" class="btn btn-utama">Save Change</button>
                <a href="backend/delete_account.php?id=<?php echo $id; ?>" class="btn btn-outline-danger"
                    onclick="return confirm('Yakin ingin menghapus akun?')">Delete Account</a>
            </div>
        </form>
    </main>
</div>
</body>

</html>
