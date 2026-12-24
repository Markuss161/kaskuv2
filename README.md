# Kasku

**AXIS 2026 | Frontend Development Competition | GALAKSI 2026**

- **Kategori:** A
- **Tim:** Ahneby
- **Perguruan Tinggi:** UIN Suska Riau
- **Status proyek:** Dalam pengembangan

## 1. Ringkasan Proyek

Minimarket dengan lebih dari satu toko perlu menjaga data penjualan, stok, dan uang tetap sinkron. Jika dicatat terpisah, selisih stok dan kas sulit ditelusuri, dan pemilik sulit memantau kinerja tiap toko.

Kasku adalah aplikasi web untuk pemilik, admin toko, dan kasir minimarket. Kasir, pembelian, stok, dompet kas, biaya operasional, penggajian, dan laporan disatukan dalam satu aplikasi, sehingga setiap transaksi tercatat dan pemilik dapat memantau semua toko.

## 2. Kategori Studi Kasus

- **A. Business & Enterprise Digitalization:** digitalisasi proses bisnis, produk, transaksi, dan persediaan.
- **B. Organizational Management & Governance:** pengajuan layanan, persetujuan, dan pemantauan administrasi organisasi.
- **C. Collaborative Digital Enterprise Platform:** manajemen proyek, kolaborasi, pembagian tugas, dan ringkasan aktivitas.

**Kategori terpilih:** A. Business & Enterprise Digitalization, karena Kasku mendigitalkan proses inti bisnis ritel: produk, transaksi penjualan dan pembelian, persediaan, serta keuangan.

## 3. Fitur Utama

| No. | Fitur | Peran pengguna | Keterangan |
|---|---|---|---|
| 1 | Navigasi ke fitur utama | Semua peran | Menu samping dengan pencarian menu dan tombol menu untuk layar kecil |
| 2 | Pencarian produk | Admin, Kasir | Cari produk di halaman kasir lewat nama atau kode |
| 3 | Kasir dan persediaan | Admin, Kasir | Transaksi tunai/non-tunai, diskon, struk, dan stok berkurang otomatis |
| 4 | Pembelian dan mutasi stok | Admin, Super Admin | Catat pembelian dari supplier; mutasi antartoko dengan persetujuan |
| 5 | Keuangan | Admin, Super Admin | Dompet, transfer/setoran, biaya operasional, dan penggajian |
| 6 | Laporan | Admin, Super Admin | Penjualan, pembelian, biaya, laba rugi, dan arus kas |

## 4. Teknologi yang Digunakan

- **Teknologi frontend:** Blade, CSS, JavaScript, Tailwind CSS, dan Vite.
- **Backend:** PHP 8.1+ dan Laravel 10.
- **Sumber data:** Basis data MySQL dengan data simulasi dari seeder.
- **Hosting:** InfinityFree

## 5. Alur Pengguna

Contoh alur transaksi penjualan:

1. Kasir masuk dengan akunnya, lalu membuka halaman Penjualan.
2. Kasir mencari produk lewat nama atau kode dan menambahkannya ke keranjang.
3. Kasir mengisi diskon bila ada, memilih metode pembayaran, dan mengisi uang bayar untuk pembayaran tunai.
4. Setelah disimpan, transaksi tercatat, stok toko berkurang, saldo dompet bertambah, dan struk dapat dicetak.

## 6. Menjalankan Karya

Prasyarat: PHP 8.1+, Composer, Node.js 18+, dan MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# Buat basis data, lalu sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder   # opsional: data contoh
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

## 7. Pengujian Fungsional

| Skenario | Hasil yang diharapkan | Hasil aktual | Status |
|---|---|---|---|
| Buka menu utama | Halaman tujuan tampil | [Isi] | Belum |
| Coba fitur utama | Hasil sesuai tugas pengguna | [Isi] | Belum |
| Navigasi papan ketik | Fokus dapat diikuti | [Isi] | Belum |
| Tampilan mobile | Antarmuka responsif | [Isi] | Belum |

## 8. Tautan Karya

- **Website yang sudah di-deploy:** [https://kaskuminimarketv2.page.gd/login]
- **Repository source code:** [https://github.com/Markuss161/kaskuv2]
- **Video demo (maksimal 3 menit):** [https://drive.google.com/drive/folders/1Q6HL-_qmlFMwLvX-kTyrGqX3bcBlI1vd?usp=sharing]
- **Dokumen ringkasan PDF (3 sampai 5 halaman):** [https://drive.google.com/drive/folders/1YhjIrNtiCAbDqLiE7wz7aKvM6-oGgbVl?usp=drive_link]

Pastikan seluruh tautan dapat diakses oleh dewan juri selama penjurian.

## 9. Akun Demonstrasi untuk Juri

Aplikasi memerlukan login. Kredensial akun demonstrasi (Super Admin, Admin, dan Kasir) dikirim melalui kanal pengumpulan resmi atau jalur privat panitia, bukan lewat README.

## 10. Tim Pengembang

Aury Saddam
Ridho Kurnia Fadri

## 11. Lisensi dan Atribusi

- **Lisensi karya:** MIT
- **Atribusi:** Laravel, Tailwind CSS, Vite, dan Axios; font Plus Jakarta Sans dari Google Fonts.
- **Ikon dan aset:** Google Fonts

---

**AXIS 2026** — *Where Innovation Meets Web Technology.*
