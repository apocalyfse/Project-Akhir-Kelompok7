<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
    <title>Daftar - KantinKu</title>
</head>

<body class="halaman-login">
    <div class="container">
        <main class="kartu-form shadow">
            <h2 class="text-center">Create Your Account</h2>
            <?php
            if (isset($_GET['message'])) {
                $message = $_GET['message'];
                if ($message == 'used_username') {
                    echo '<div class="alert alert-warning">Username sudah dipakai, gunakan username lain.</div>';
                } elseif ($message == 'password_lemah') {
                    echo '<div class="alert alert-danger">Password belum memenuhi aturan (lihat daftar syarat di bawah kolom password).</div>';
                } elseif ($message == 'password_beda') {
                    echo '<div class="alert alert-danger">Konfirmasi password tidak sama.</div>';
                } elseif ($message == 'failed') {
                    echo '<div class="alert alert-danger">Pembuatan akun gagal, silakan coba lagi.</div>';
                }
            }
            ?>
            <form method="POST" action="backend/process_signup.php" onsubmit="return cekKonfirmasi(this)">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" name="username" required>
                <label class="form-label mt-3">Email</label>
                <input type="email" class="form-control" name="email" required>

                <label class="form-label mt-3">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control" name="password" id="pw-daftar" oninput="cekPassword(this)"
                        pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}"
                        title="Minimal 8 karakter, ada huruf besar, huruf kecil, angka, dan simbol" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="lihatPassword('pw-daftar', this)">Lihat</button>
                </div>
                <ul class="syarat mt-2">
                    <li id="syarat-panjang">Minimal 8 karakter</li>
                    <li id="syarat-besar">Ada huruf besar (A-Z)</li>
                    <li id="syarat-kecil">Ada huruf kecil (a-z)</li>
                    <li id="syarat-angka">Ada angka (0-9)</li>
                    <li id="syarat-simbol">Ada simbol (contoh: @ # ! $)</li>
                </ul>
                <label class="form-label mt-2">Konfirmasi password</label>
                <input type="password" class="form-control" name="konfirmasi" required>

                <label class="form-label mt-3">Daftar sebagai</label>
                <select name="role" class="form-select" onchange="ubahPeran(this)">
                    <option value="pelanggan">Pelanggan (pembeli)</option>
                    <option value="penjual">Penjual (punya kedai)</option>
                </select>
                <div id="kolom-stan" style="display:none">
                    <label class="form-label mt-3">Nama kedai</label>
                    <input type="text" class="form-control" name="nama_stan" placeholder="Contoh: Kedai Bu Sari">
                </div>
                <input type="submit" value="Daftar" class="btn btn-utama w-100 mt-3">
            </form>
            <p class="text-center mt-3"><a href="login.php">Sudah punya akun? Login di sini</a></p>
        </main>
    </div>
</body>

</html>
