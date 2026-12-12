# Pocket Petals — Welcome Page

Teknologi: HTML, CSS, dan JavaScript murni (tanpa framework / library).
Buka `index.html` langsung di browser — tidak perlu build atau server.

## Struktur folder

```
pocket-petals/
├── index.html          # Struktur halaman (Welcome Page)
├── style.css           # Styling, layout, animasi, responsive
├── script.js           # Interaksi (menu mobile, scroll reveal, navbar, toast)
├── README.md           # Dokumen ini
└── assets/
    ├── favicon.svg
    └── img/
        ├── hero-bouquet.jpg
        ├── about-bouquet.jpg
        ├── banner-bouquet.jpg
        ├── best-blooming-love.jpg
        ├── best-sweet-harmony.jpg
        ├── best-cherry-dream.jpg
        └── best-rosy-bliss.jpg
```

Halaman berikutnya (setelah ada instruksi) akan ditambahkan di root, mis. `catalog.html`, `order.html`, folder `admin/`.

## Detail konten

Sumber: SRS Pocket Petals (FR-01, NFR-05, NFR-06) dan referensi desain halaman 7.

| Bagian | Isi |
|---|---|
| Navbar | Logo teks "pocket petals_", menu Home · Catalog · About · Contact, tombol Shop Now, hamburger di mobile |
| Hero | "More than just flowers ♡" → **Pocket Petals** → "Small bouquet, big feelings." + CTA Shop Now & Kenali Kami, foto buket |
| About | Cerita usaha: berawal dari coba-coba sebagai kegiatan sampingan, berkembang menjadi bisnis lebih serius. Produk fokus buket S / M / L dengan kustomisasi warna buket, dominasi warna bunga, dan ucapan |
| Best Sellers | "Our Best Sellers — Because you deserve the best." 4 produk (lihat tabel di bawah) + View All |
| Keunggulan | 3 Pilihan Ukuran · Kustomisasi Personal · Pesan Lewat WhatsApp · Pick Up atau Delivery |
| CTA | "Make Every Moment More Special ♡ — Order now and let flowers say it for you." + Order Now |
| Footer | Logo, menu, ikon Instagram / TikTok / WhatsApp / YouTube, hak cipta |

### Produk Best Sellers (dari kalkulator harga, dibulatkan ke ribuan)

| Produk | Ukuran | Harga |
|---|---|---|
| Hydrella Rosé | Mini / Sedang / Jumbo | Rp 20.000 – 84.000 |
| Rosalia Rouge | Mini / Sedang / Jumbo | Rp 22.000 – 95.000 |
| Asteria Mix | Mini / Sedang / Jumbo | Rp 24.000 – 106.000 |
| Helia | Mini / Sedang / Jumbo | Rp 33.000 – 149.000 |



### Palet & tipografi

Putih `#ffffff`/`#fff8f9`, soft pink `#fde4ea` `#f9ccd7` `#f2aebd`, aksen marun `#7a1c33` (sesuai referensi). Judul: Playfair Display, teks: Poppins, tagline tulisan tangan: Pinyon Script (fallback otomatis ke font bawaan bila offline).

## Animasi latar

Kelopak & hati jatuh, hati melayang, dua kupu-kupu terbang, stiker goyang di foto hero, hujan hati saat klik/tap, dan jejak kilau kursor (desktop). Semua dibuat di `script.js` (blok "Animasi latar lucu") + `style.css` (bagian "Animasi latar belakang"). Otomatis mati bila perangkat memakai *reduced motion*.

## Katalog (catalog.html)

Panduan ukuran (tinggi, lebar, jumlah tangkai, estimasi harga), 13 buket dengan foto asli, pemilih ukuran (Mini/Sedang/Jumbo) yang mengubah harga & jumlah tangkai, dan galeri foto per jenis bunga di `assets/img/flowers/`. Data harga dari `kalkulator_harga_buket_v3.xlsx`; ukuran (cm) dan rentang tangkai adalah perkiraan, ubah di `catalog.html`.

## Modul PHP OOP

Modul PHP berada terpisah di `backend/` dan tidak mengubah alur katalog HTML/JavaScript. `SupabaseRestClient` menangani komunikasi HTTP bersama; repository khusus menangani sumber datanya; service memetakan baris API ke model yang tervalidasi.

Alur transaksi frontend memakai Fetch API di `js/transaction-api.js` untuk checkout, riwayat pelanggan, daftar transaksi admin, dan perubahan status. Request menggunakan access token sesi pengguna agar aturan RLS Supabase tetap berlaku. Modul OOP PHP transaksi berada di namespace `PocketPetals\Backend\` dan menerima access token pemanggil; modul ini belum menggantikan endpoint frontend.

Halaman admin katalog dan kategori juga memakai Fetch API terautentikasi melalui `js/admin-api.js`, `js/admin-catalog-api.js`, dan `js/admin-category-api.js`, termasuk operasi Storage untuk foto produk. Modul PHP menyediakan service/repository OOP untuk CRUD produk dan kategori; frontend tetap berkomunikasi langsung dengan Supabase agar sesi dan RLS yang ada tetap dipakai.

Jalankan `composer install` sekali dari root proyek untuk membuat autoloader. Lalu, atur kredensial Supabase di terminal PowerShell yang sama dan jalankan demo. Ganti nilai contoh dengan URL dan anon key proyek yang sebenarnya; jangan menyalin teks placeholder atau tanda `<` dan `>`:

```powershell
$env:SUPABASE_URL = "https://<project-ref>.supabase.co"
$env:SUPABASE_ANON_KEY = "<supabase-anon-key>"
php backend/demo.php
```

Demo membaca environment variable proses dan belum memuat file `.env` secara otomatis. Baris `$env:...` adalah perintah PowerShell; jika disimpan ke file `.env`, baris tersebut tidak dijalankan otomatis. Class di namespace `PocketPetals\Backend\` kini dimuat otomatis melalui PSR-4 Composer.

Jalankan pengujian service transaksi menggunakan repository in-memory (tidak menulis ke Supabase):

```powershell
php backend\tests\TransactionServiceTest.php
```

Tes service OOP admin katalog dan kategori juga dapat dijalankan secara lokal tanpa menulis ke Supabase:

```powershell
php backend\tests\AdminCatalogServiceTest.php
```

## Catatan

- Tautan media sosial di footer masih ke beranda platform; ganti dengan akun & nomor WhatsApp resmi.
- Foto buket di `assets/img/` diambil dari mockup SRS (resolusi terbatas). Ganti dengan foto produk asli dengan nama file yang sama.
