# Kasir & Stok Kedai Sentosa (versi inti)

Akun demo (ganti sebelum dipakai sungguhan): `pemilik` / `pemilik123`, `kasir` / `kasir123`

## Struktur
app.php (database, session, keamanan), public/index.php (halaman), database.sql, Dockerfile.vercel, Caddyfile

## XAMPP (PHP 8+)
1. Salin folder ke `htdocs/kedai-sentosa`, jalankan Apache dan MySQL.
2. Di phpMyAdmin buat database `kedai_sentosa`, impor `database.sql`.
3. Buka http://localhost/kedai-sentosa/public/

## GitHub
Buat repository kosong, lalu:
    git init
    git add .
    git commit -m "Versi awal"
    git branch -M main
    git remote add origin URL_REPO_ANDA
    git push -u origin main

## Database online
Buat MySQL di penyedia pilihan (mis. Aiven, Railway), impor `database.sql`, catat host, port, nama, user, password.

## Vercel
1. Add New > Project, impor repository (preset Container).
2. Isi Environment Variables: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSL=1 (jika penyedia memakai TLS; CA khusus diisi lewat DB_CA berupa path file di container).
3. Deploy, buka URL .vercel.app. Jika gagal, periksa Runtime Logs. Pilih region dekat database.

## Uji
1. Kasir: pesan Mie x2, tunai Rp50.000. Kembalian Rp20.000, struk tampil.
2. Dapur (tab lain): pesanan muncul maks. 2 detik; ubah status sampai Selesai.
3. Pemilik: stok Mie berkurang 2; coba stok masuk/keluar hingga di bawah minimum.
4. Dashboard: omzet bertambah, laporan tampil < 3 detik, Simpan PDF.
5. Batalkan pesanan berstatus Menunggu: stok kembali.
6. Kasir membuka ?p=laporan: harus "Akses ditolak".
7. Pesan melebihi stok: ditolak, tidak ada data tersimpan.

Uptime 99% (13.00-22.00 WIB) perlu dipantau, mis. dengan UptimeRobot.
