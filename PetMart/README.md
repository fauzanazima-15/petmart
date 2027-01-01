# PetMart Palembang

Marketplace multi-petshop lokal berbasis PHP 8 dan MySQL/MariaDB. Halaman awal menampilkan direktori petshop; katalog, keranjang, pesanan, dan data pelanggan dipisahkan per toko. Struktur aplikasi native PHP dipertahankan.

## Menjalankan dengan XAMPP

1. Aktifkan Apache dan MySQL.
2. Untuk database baru, impor `schema.sql` lewat phpMyAdmin.
3. Sesuaikan koneksi pada `config.php` atau environment variables `PETMART_DB_HOST`, `PETMART_DB_NAME`, `PETMART_DB_USER`, dan `PETMART_DB_PASS`.
4. Buat akun admin melalui PHP CLI:

   ```powershell
   C:\xampp\php\php.exe create_admin.php "Administrator" admin@petmart.local "Password-kuat-minimal-12"
   ```

5. Buka `http://localhost/PetMart/`.

## Database

Untuk setup hosting dengan tabel dan data demo, impor satu file `petmart_database_import.sql` ke database yang sudah dipilih di phpMyAdmin. File ini membuat tabel yang belum ada lalu memasukkan atau memperbarui akun demo, kategori, petshop, dan produk. File ini tidak menghapus tabel. Jika hanya memerlukan struktur kosong, gunakan `schema.sql` saja.

Folder `migrations` berisi perubahan bertahap untuk database lama dengan struktur terdahulu. Untuk database yang sudah ada, jalankan migrasi yang belum diterapkan satu per satu lewat phpMyAdmin. Setup baru tidak perlu menjalankan migrasi setelah mengimpor `petmart_database_import.sql`.

## Data demo

Seeder lokal membuat 16 petshop dan 445 produk demo (15 sampai 64 per toko), 27 kategori umum termasuk 12 kategori tambahan, pelanggan, pesanan, pembayaran, komisi, dan ulasan.

```powershell
C:\xampp\php\php.exe seed_demo.php --local
```

Akun demonstrasi tersedia di [DEMO_ACCOUNTS.md](DEMO_ACCOUNTS.md). Jangan pakai kredensial demo di production.

## Fitur yang tersedia

- Login dan registrasi pelanggan/mitra, role admin, validasi server, CSRF, serta query PDO berparameter.
- Direktori petshop dan katalog lintas toko dengan pencarian, kategori, harga, toko, status buka, pengurutan, dan jarak jika koordinat tersedia.
- Admin mengelola kategori umum dalam daftar datar; kategori sejenis digabung dan tidak dipecah menjadi subkategori.
- Mitra mengelola profil toko, jam buka, logo/sampul, katalog, foto produk, stok, harga diskon, ukuran, dan pesanan tokonya.
- Checkout satu toko per pesanan, validasi stok, metode pengiriman/pengambilan, dan ringkasan pesanan.
- Pembayaran manual: pelanggan mengunggah bukti JPG/PNG/WebP (maks. 2 MB); admin memverifikasi atau menolak; berkas bukti disimpan di folder privat dan dibuka hanya untuk pelanggan terkait, pemilik toko, atau admin. Pembayaran tunai hanya tersedia untuk ambil di toko.
- Riwayat pesanan, status pembayaran, ulasan pesanan selesai, pelanggan toko, serta laporan bulanan CSV/print yang dibatasi ke toko mitra.
- Percakapan persisten antara pelanggan/pemilik petshop dan admin, serta chat pelanggan dengan petshop; pesan baru diperbarui otomatis saat chat terbuka dan setiap percakapan dibatasi ke para pesertanya.
- Profil pengguna mendukung foto dan data diri. Pelanggan/pemilik petshop tidak dapat mengubah password sendiri; 5 kegagalan login mengunci akun dan admin dapat menyetujui reset dengan password sementara.

## Batas integrasi saat ini

Midtrans belum dikonfigurasi. Transfer bank, Virtual Account, QRIS, dan e-wallet belum membuat transaksi otomatis; bukti pembayaran tetap perlu diperiksa admin. Kredensial/gateway dan instruksi tujuan pembayaran perlu disiapkan sebelum pembayaran nyata diaktifkan. Produk demo masih memakai gambar placeholder sampai foto katalog disediakan atau proses pembuatan foto disetujui. Produk yang ditandai memerlukan resep diblokir dari checkout karena alur unggah dan persetujuan resep belum tersedia.

`schema.sql` ditujukan untuk database baru. Gunakan HTTPS, kredensial database khusus, serta konfigurasi file upload yang aman sebelum deployment.
