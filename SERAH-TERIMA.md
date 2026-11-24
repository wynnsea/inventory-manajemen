# Serah Terima: Inventory Monitor

Aplikasi pemantauan stok F&B hotel berbasis web (Laravel). Dokumen ini berisi cara memasang, menjalankan, dan menyiapkan aplikasi untuk presentasi.

Penjelasan alur bisnis dan alasan di balik setiap aturan ada di **Panduan PDF**, yang bisa diunduh dari menu **Unduh Panduan** di aplikasi. Pelajari panduan itu sebelum presentasi, karena isinya menjawab pertanyaan "kenapa alurnya begini?".

---

## 1. Yang kamu terima

- Source code aplikasi lengkap.
- Data demo: 12 barang, 5 kategori, 5 supplier, riwayat stok dan order seminggu terakhir.
- Tiga akun demo (Admin, Manajemen, Staf).
- Panduan PDF di dalam aplikasi (menu **Unduh Panduan**).
- Dokumen ini.

---

## 2. Yang perlu dipasang di laptop

| Program | Versi | Catatan |
|---|---|---|
| PHP | 8.3 atau lebih baru | Ekstensi `pdo_sqlite`, `sqlite3`, `fileinfo`, `mbstring` harus aktif |
| Composer | 2.x | Pengelola paket PHP |
| Node.js | 22 LTS | Untuk menyusun tampilan (CSS/JS) |

**Pengguna Windows:** paling mudah pakai **Laragon** (sudah berisi PHP, Composer, dan Node.js). Pastikan versi PHP di Laragon minimal 8.3.

Aplikasi memakai database **SQLite** (satu file), jadi **tidak perlu memasang MySQL**.

---

## 3. Cara memasang (sekali saja)

Buka terminal di folder aplikasi, lalu jalankan berurutan:

```bash
composer run setup
php artisan db:seed
```

Perintah pertama memasang semua paket, membuat file `.env`, membuat database, menyusun tabel, dan menyusun tampilan. Perintah kedua mengisi data demo dan akun.

Lalu jalankan aplikasinya:

```bash
php artisan serve
```

Buka **http://localhost:8000** di browser.

---

## 4. Akun demo

| Peran | Email | Kata sandi | Bisa apa |
|---|---|---|---|
| Admin | `admin@inventory.com` | `password` | Mengelola semua: barang, order, stok, koreksi, akun |
| Manajemen | `manajemen@inventory.com` | `password` | Hanya memantau (read-only), halaman update otomatis |
| Staf | `staf@inventory.com` | `password` | Ambil stok, konfirmasi barang datang |

Di halaman login ada tombol **Masuk sebagai** yang mengisi email dan kata sandi otomatis. Tombol ini hanya muncul saat aplikasi berjalan di laptop sendiri (`APP_ENV=local`).

---

## 5. Menjalankan setiap kali

Cukup satu perintah di folder aplikasi:

```bash
php artisan serve
```

Biarkan terminal tetap terbuka selama aplikasi dipakai. Tutup dengan `Ctrl + C`.

---

## 6. Sebelum presentasi (penting)

**Segarkan data demo di hari presentasi.** Grafik dan perkiraan di dashboard memakai data 7–30 hari terakhir. Kalau data demo diisi seminggu sebelumnya, grafiknya akan terlihat kosong.

```bash
php artisan migrate:fresh --seed
```

> ⚠️ Perintah ini **menghapus semua data** lalu mengisi ulang data demo. Jangan jalankan kalau ada data asli yang mau disimpan.

**Urutan demo yang disarankan:**

1. Login sebagai **Manajemen** di HP, buka Dashboard (label **Live** di pojok).
2. Login sebagai **Staf** di laptop, ambil stok sebuah barang di menu Stok Keluar.
3. Tunjukkan dashboard Manajemen di HP berubah sendiri dalam beberapa detik.
4. Login sebagai **Admin**, buat order dari menu Harus Diorder (jumlah terisi otomatis dari perkiraan pemakaian).
5. Sebagai **Staf**, konfirmasi barang datang dengan foto.
6. Tunjukkan **Riwayat Stok**, **Riwayat Order** (dengan foto bukti), dan **Unduh Panduan**.

---

## 7. Demo online (opsional)

Supaya aplikasi bisa dibuka dari HP atau laptop penguji lewat internet, pakai **Cloudflare Tunnel** (gratis, tanpa akun).

1. Pasang `cloudflared` dari situs resmi Cloudflare.
2. Di file `.env`, ubah atau tambahkan:
   ```
   APP_DEBUG=false
   DEMO_LOGIN=false
   ```
   Lalu jalankan `php artisan config:clear`.
3. Jalankan aplikasi seperti biasa (`php artisan serve`).
4. Di terminal lain jalankan:
   ```bash
   cloudflared tunnel --url http://localhost:8000
   ```
5. Bagikan alamat `https://....trycloudflare.com` yang muncul di terminal.

Catatan:

- `DEMO_LOGIN=false` menyembunyikan tombol "Masuk sebagai", supaya orang yang mendapat link tidak bisa langsung masuk sebagai Admin.
- Alamat tunnel **berubah setiap kali** `cloudflared` dijalankan ulang.
- Lewat tunnel (HTTPS), tombol **Ambil Foto** di HP bisa langsung membuka kamera.
- Jangan jalankan `npm run dev` selama demo online. Kalau terjadi, tampilan di HP akan rusak (tanpa warna dan tata letak).

---

## 8. Kalau ada masalah

| Masalah | Solusi |
|---|---|
| `Unable to locate file in Vite manifest` | Jalankan `npm run build` |
| Halaman tampil tanpa warna/tata letak | Matikan `npm run dev`, lalu jalankan `npm run build` |
| Error setelah login, menyebut kolom/tabel tidak ditemukan | Jalankan `php artisan migrate` |
| "Page Expired" (419) saat menyimpan | Muat ulang halaman, lalu ulangi |
| Upload foto gagal | Pastikan memakai tombol di modal (foto otomatis diperkecil), jangan file yang sangat besar |
| Lupa kata sandi akun demo | Jalankan `php artisan migrate:fresh --seed` (data ikut di-reset) |
| Nama aplikasi masih "Laravel" | Ubah `APP_NAME` di `.env`, lalu `php artisan config:clear` |
| Port 8000 sudah dipakai | `php artisan serve --port=8001`, lalu buka `http://localhost:8001` |

---

## 9. Mengganti nama atau tampilan

- **Nama aplikasi:** ubah `APP_NAME` di file `.env` (muncul di halaman login, sidebar, dan judul tab), lalu jalankan `php artisan config:clear`.
- **Mengganti kata sandi:** setiap pengguna bisa mengganti kata sandinya sendiri lewat ikon kunci di bagian bawah sidebar.
- **Menambah akun:** login sebagai Admin, buka menu **Kelola Akun**.
