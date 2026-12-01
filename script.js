// ===== JavaScript KantinKu =====

// Mengecek aturan password sambil mengetik, lalu mewarnai daftar syarat
function cekPassword(input) {
    var p = input.value;
    var syarat = {
        panjang: p.length >= 8,
        besar: /[A-Z]/.test(p),
        kecil: /[a-z]/.test(p),
        angka: /[0-9]/.test(p),
        simbol: /[^A-Za-z0-9]/.test(p)
    };
    for (var nama in syarat) {
        var li = document.getElementById('syarat-' + nama);
        if (li) {
            li.className = syarat[nama] ? 'ok' : '';
        }
    }
}

// Menampilkan / menyembunyikan isi kolom password
function lihatPassword(idInput, tombol) {
    var kolom = document.getElementById(idInput);
    if (kolom.type == 'password') {
        kolom.type = 'text';
        tombol.textContent = 'Sembunyikan';
    } else {
        kolom.type = 'password';
        tombol.textContent = 'Lihat';
    }
}

// Pada form daftar: kolom nama kedai hanya muncul kalau memilih peran penjual
function ubahPeran(select) {
    var kolom = document.getElementById('kolom-stan');
    if (select.value == 'penjual') {
        kolom.style.display = 'block';
    } else {
        kolom.style.display = 'none';
    }
}

// Pada form akun: tanya dulu kalau password akan diubah
function konfirmasiPassword(form) {
    if (form.password.value != '') {
        return confirm('Apakah Anda yakin ingin mengubah password?');
    }
    return true;
}

// Pada form daftar/akun: cek kecocokan konfirmasi password sebelum dikirim
function cekKonfirmasi(form) {
    if (form.password.value != form.konfirmasi.value) {
        alert('Konfirmasi password tidak sama dengan password.');
        return false;
    }
    return true;
}

// Mengisi form edit menu (modal) dari atribut data-* pada tombol Edit
function isiModalMenu(tombol) {
    document.getElementById('edit-id').value = tombol.dataset.id;
    document.getElementById('edit-nama').value = tombol.dataset.nama;
    document.getElementById('edit-kategori').value = tombol.dataset.kategori;
    document.getElementById('edit-harga').value = tombol.dataset.harga;
    document.getElementById('edit-stok').value = tombol.dataset.stok;
    document.getElementById('edit-deskripsi').value = tombol.dataset.deskripsi;
}

// Pada form metode pembayaran: QRIS butuh gambar, bank/e-wallet butuh nomor
function ubahJenis(select, awalan) {
    var qris = document.getElementById(awalan + '-grup-qris');
    var rekening = document.getElementById(awalan + '-grup-rekening');
    if (select.value == 'QRIS') {
        qris.style.display = 'block';
        rekening.style.display = 'none';
    } else {
        qris.style.display = 'none';
        rekening.style.display = 'block';
    }
}

// Mengisi form edit metode pembayaran (modal)
function isiModalMetode(tombol) {
    document.getElementById('em-id').value = tombol.dataset.id;
    document.getElementById('em-jenis').value = tombol.dataset.jenis;
    document.getElementById('em-nama').value = tombol.dataset.nama;
    document.getElementById('em-nomor').value = tombol.dataset.nomor;
    document.getElementById('em-atasnama').value = tombol.dataset.atasnama;
    ubahJenis(document.getElementById('em-jenis'), 'em');
}
