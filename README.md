Kedai Kopi Senja
Sistem Manajemen Kedai Kopi
Kedai Kopi Senja adalah sistem untuk membantu pengelolaan kedai kopi. Sistem ini digunakan oleh Manajer, Kasir, dan Pelanggan. Manajer mengelola bahan, menu, resep, stok, dan laporan. Kasir melayani pesanan dan mengelola status pesanan. Pelanggan dapat melihat menu, membuat pesanan, serta memantau status dan struk melalui aplikasi pelanggan. Sistem ini dibuat untuk membantu pencatatan stok bahan, transaksi, dan laporan agar pengelolaan kedai lebih mudah dan teratur.

Teknologi yang digunakan:
- PHP Native untuk server dan API.
- HTML, CSS, dan JavaScript untuk tampilan web.
- MySQL/MariaDB untuk menyimpan data.
- Flutter dan Dart untuk aplikasi pelanggan.
- XAMPP untuk menjalankan server lokal.

Cara menjalankan server:
Panduan ini dibuat untuk Windows menggunakan XAMPP.
1. Salin folder kedai-kopi-senja ke folder htdocs XAMPP.
2. Jalankan Apache dan MySQL melalui XAMPP.
3. Buka phpMyAdmin melalui http://localhost/phpmyadmin.
4. Buat database dengan nama kedai_kopi_senja.
5. Impor file SQL database yang tersedia pada proyek.
6. Buka config/database.php dan sesuaikan konfigurasi koneksi database.
7. Jika menggunakan layanan Supplier, isi alamat layanan dan API key pada file .env.
8. Buka sistem melalui browser dengan alamat http://localhost/kedai-kopi-senja.

Cara menjalankan aplikasi pelanggan:
Saat ini aplikasi pelanggan masih dalam tahap pengembangan dan pengujian menggunakan Flutter. APK release belum tersedia.
1. Buka folder pelanggan_app.
2. Jalankan Apache dan MySQL melalui XAMPP.
3. Sesuaikan alamat API pada file lib/main.dart.
4. Buka terminal pada folder pelanggan_app.
5. Jalankan perintah flutter run.

Untuk pengujian menggunakan HP, alamat API harus menggunakan IP laptop, bukan localhost. Contoh alamat: http://192.168.1.5/kedai-kopi-senja/api/pelanggan. Sesuaikan dengan IP laptop yang digunakan.
Akun uji:
Manajer:
- Username: manajer
- Password: Manajer123!
Kasir:
- Username: kasir
- Password: Kasir123!
Pelanggan:
- Nomor HP: 081234567890
- Password: kopisenja456
Akun Manajer dan Kasir dibuat melalui pengelolaan akun pada database. Akun pelanggan dapat dibuat melalui fitur pendaftaran aplikasi pelanggan.

Letak berkas
- Konfigurasi database: config/database.php
- API pelanggan: api/pelanggan/
- Aplikasi Flutter: pelanggan_app/
- File database: kedai_kopi_senja.sql
- Data awal CSV: import/
- Dokumentasi ERD: ERD_Kedai_Kopi_Senja_PNG.png
- Dokumentasi UML: Class_Diagram.png

Keputusan yang digunakan
- Sistem memiliki tiga peran, yaitu Manajer, Kasir, dan Pelanggan.
- Manajer mengelola bahan, menu, resep, stok masuk, dan laporan.
- Kasir membuat pesanan, mengubah status pesanan, membatalkan pesanan berstatus Baru, serta mereset password pelanggan.
- Pelanggan menggunakan aplikasi untuk mendaftar, login, memesan, dan melihat pesanan sendiri.
- Nomor HP pelanggan harus unik, tidak mengandung huruf, dan minimal 10 digit.
- Password pelanggan minimal 8 karakter.
- Pelanggan yang lupa password dapat meminta bantuan Kasir untuk reset password dan wajib mengganti password sementara saat login berikutnya.
- Pesanan menggunakan nomor meja 1 sampai 10 dan metode pembayaran Tunai atau QRIS.
- Menu tanpa resep atau menu nonaktif tidak dapat dipesan.
- Stok bahan berkurang saat pesanan dibuat berdasarkan takaran resep dikalikan jumlah porsi.
- Jika stok tidak mencukupi, pesanan ditolak dan sistem menampilkan bahan yang kurang.
- Kebutuhan bahan yang sama dari beberapa menu dalam satu pesanan dihitung secara gabungan.
- Menu otomatis berstatus Habis jika bahan tidak cukup untuk membuat satu porsi.
- Status pesanan berjalan dari Baru, Diproses, hingga Selesai.
- Pesanan hanya dapat dibatalkan oleh Kasir saat status masih Baru. Stok dikembalikan setelah pesanan dibatalkan.
- Service dihitung sebesar 5% dari subtotal.
- Pajak dihitung sebesar 10% dari subtotal ditambah service.
- Perubahan harga menu hanya berlaku untuk transaksi baru. Struk lama tetap menggunakan harga saat transaksi dibuat.
- HPP dihitung dari takaran bahan pada resep dikalikan harga bahan per satuan dasar.
- Margin dihitung dari harga jual dikurangi HPP.
- Batas minimum stok ditentukan oleh Manajer dan menggunakan satuan dasar bahan.
- Jika layanan Supplier tidak tersedia, sistem menggunakan harga terakhir yang tersimpan beserta tanggalnya.
- Satuan data awal dinormalkan ke satuan dasar g, ml, atau pcs.
- Nama bahan yang salah ketik pada resep dicocokkan dengan bahan yang sesuai. Bahan yang tidak dikenal tidak diimpor.
- Batas minimum stok awal ditetapkan sebesar 0.

Lembar self-check
1. Kelola bahan, menu, dan resep
Klaim: Ya
Langkah uji: Menambahkan bahan dengan satuan dasar, memastikan nama bahan tidak ganda, mengelola menu, menonaktifkan menu, dan membuat resep dengan beberapa bahan.
2. Pencatatan stok masuk dan batas minimum
Klaim: Ya
Langkah uji: Mencatat stok masuk, mengatur batas minimum bahan, dan memastikan daftar bahan menipis mengikuti perubahan stok.
3. Pesanan dengan beberapa item
Klaim: Ya
Langkah uji: Membuat pesanan berisi beberapa menu dan memastikan stok berkurang sesuai resep dikalikan jumlah porsi. Mencoba memesan menu tanpa resep dan menu nonaktif.
4. Pesanan ditolak jika bahan tidak cukup (butir inti)
Klaim: Ya
Langkah uji: Membuat pesanan yang membutuhkan bahan lebih banyak dari stok tersedia, termasuk kebutuhan bahan yang sama dari beberapa menu. Memastikan pesanan ditolak dan stok tidak berkurang.
5. Status menu Habis
Klaim: Ya
Langkah uji: Mengurangi stok bahan hingga tidak cukup untuk membuat satu porsi menu, lalu memastikan menu berstatus Habis.
6. Status dan pembatalan pesanan
Klaim: Ya
Langkah uji: Mengubah status pesanan secara berjenjang, mencoba melewati status, lalu membatalkan pesanan berstatus Baru sebagai Kasir dan memastikan stok kembali.
7. Struk dan riwayat harga (butir inti)
Klaim: Ya
Langkah uji: Membuat pesanan dan memastikan struk menampilkan subtotal, service 5%, pajak 10%, dan total dengan urutan perhitungan yang benar. Mengubah harga menu dan memastikan struk lama tetap menggunakan harga sebelumnya.
8. HPP dan margin menu
Klaim: Ya
Langkah uji: Memastikan HPP dihitung dari takaran bahan pada resep dan harga bahan, kemudian margin dihitung dari harga jual dikurangi HPP.
9. Laporan dan hak akses
Klaim: Ya
Langkah uji: Memeriksa laporan penjualan per menu, bahan menipis, dan margin. Mencoba membuka halaman Manajer melalui akun Kasir dan memastikan akses ditolak. Memastikan Kasir tidak melihat resep, HPP, dan margin, serta Manajer tidak dapat membuat atau mengubah pesanan.
10. Data awal CSV
Klaim: Ya
Langkah uji: Mengimpor data awal dan memastikan satuan bahan dinormalkan, nama bahan yang salah ketik pada resep dicocokkan, bahan tidak dikenal tidak diimpor, dan batas minimum awal bernilai 0.
11. Integrasi Supplier
Klaim: Ya
Langkah uji: Menghubungkan layanan Supplier menggunakan API key, mengambil harga bahan, lalu mencoba saat layanan tidak tersedia dan memastikan sistem menggunakan harga terakhir beserta tanggal pembaruannya.
12. Akun pelanggan melalui APK
Klaim: Ya
Langkah uji: Menjalankan aplikasi melalui Flutter, mendaftar menggunakan nomor HP unik dan password minimal 8 karakter, login, mengganti password, logout, serta menguji reset password oleh Kasir.
13. Pesanan pelanggan melalui APK
Klaim: Ya
Langkah uji: Menjalankan aplikasi melalui Flutter, login sebagai pelanggan, memilih nomor meja, membuat pesanan, dan memastikan aturan stok serta batas satu pesanan Baru berjalan dengan benar.
14. Status dan struk pelanggan melalui APK
Klaim: Ya
Langkah uji: Menjalankan aplikasi melalui Flutter, memantau status pesanan dan melihat struk milik pelanggan sendiri. Memastikan pelanggan tidak dapat membuka pesanan milik pelanggan lain.

Fitur opsional
O1. Ukuran Reguler dan Large
Dikerjakan: Tidak
Langkah uji: Memilih ukuran Large pada menu Minuman dan memastikan harga bertambah Rp5.000, takaran bahan g dan ml dikalikan 1,5, sedangkan bahan pcs tetap.
O2. Promo Happy Hour
Dikerjakan: Tidak
Langkah uji: Membuat pesanan Minuman pada pukul 14.00 sampai sebelum 16.00 dan memastikan diskon 20% diterapkan. Service dan pajak dihitung dari subtotal setelah diskon.
O3. Penyesuaian Stok
Dikerjakan: Tidak
Langkah uji: Melakukan penyesuaian stok bahan karena rusak atau opname dan memastikan alasan penyesuaian wajib diisi.
O4. Laporan Jam Ramai
Dikerjakan: Tidak
Langkah uji: Membuka laporan jam ramai dan memastikan jumlah pesanan ditampilkan berdasarkan jam.
O5. Reset Password melalui Email
Dikerjakan: Tidak
Langkah uji: Meminta reset password melalui email pelanggan dan memastikan tautan atau kode reset masuk ke server email tiruan lokal. Memastikan akun tanpa email tetap dapat login dan direset oleh Kasir.

Belum selesai atau keterbatasan
- APK release aplikasi pelanggan belum tersedia. Aplikasi saat ini masih dijalankan melalui Flutter.
- Aplikasi pelanggan belum dapat dipasang secara langsung menggunakan file APK release.
- Pengujian fitur pelanggan melalui APK release belum dilakukan.

Referensi dan bantuan
- PDF UKK arian C: Kafe
- ChatGPT digunakan sebagai bantuan untuk memahami konsep, mencari solusi saat mengalami kendala, dan membantu menyusun dokumentasi. Hasil bantuan disesuaikan kembali dengan kode dan kebutuhan proyek.
