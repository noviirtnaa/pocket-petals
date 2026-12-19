# PRD-Cek-Tahap4.md — Instruksi Cek Kesesuaian (Pocket Petals)

> Letakkan file ini di root proyek `pocket-petals/`, lalu minta asisten di VS Code:
> **"Baca PRD-Cek-Tahap4.md lalu cek apakah folder ini sudah sesuai semua. Jangan buat file apa pun."**

## 1. Peran dan aturan keras

Kamu adalah pemeriksa. Tugasmu **hanya mengecek apakah isi folder proyek ini sudah sesuai semua ketentuan di bawah**, bukan memperbaiki dan bukan membuat laporan.

- **JANGAN membuat, mengedit, memindah, mengganti nama, atau menghapus file apa pun.** Tidak ada file laporan. Hasil cek cukup ditulis sebagai jawaban di chat.
- **JANGAN mengubah data** (isi `assets/`, data Supabase, skema database). Jangan menjalankan perintah yang menulis ke Supabase.
- **ERD tidak diperiksa.** Jangan menandainya sebagai kekurangan.
- Jangan menebak. Setiap temuan harus menyebut **path file dan nomor baris** sebagai bukti. Bila sesuatu tidak ditemukan, tulis "tidak ditemukan" beserta pencarian yang sudah dilakukan.
- Jangan membocorkan isi `.env` atau key ke jawaban; cukup sebut file itu ada atau tidak.

## 2. Konteks proyek

Tahap 4 PJBL: **Database, MVC, REST API, dan CRUD**. Proyek ini memakai HTML/JS murni di frontend, Supabase sebagai database, dan modul PHP OOP di `backend/` (Model, Service, Repository, Contract, Infrastructure). Frontend memanggil REST bawaan Supabase lewat Fetch API.

Sebelum mengecek, catat kondisi awal yang sudah diketahui (verifikasi ulang, jangan percaya begitu saja):

- Sudah ada: model (`Product`, `Category`, `Transaction`), service, repository, validasi di model, dua tes unit (`TransactionServiceTest.php`, `AdminCatalogServiceTest.php`).
- Belum ada (target penambahan): migration SQL, router/controller REST sendiri, tes dan bukti pengujian endpoint, dokumentasi API.

## 3. Checklist yang dicek

Beri status tiap butir: **SESUAI**, **SEBAGIAN**, atau **BELUM**, disertai bukti.

### A. Migration dan model
- [ ] A1. Ada `database/migrations/001_categories.sql`, `002_products.sql`, `003_transactions.sql`.
- [ ] A2. Memakai `CREATE TABLE IF NOT EXISTS`; **tidak** ada `DROP`, `DELETE`, atau `ALTER` yang merusak.
- [ ] A3. `products.category_id` punya foreign key ke `categories.id`.
- [ ] A4. Constraint: harga ≥ 0, setiap `*_min` ≤ `*_max`, `delivery_method` ∈ {`pickup`,`delivery`}, `status` ∈ {`menunggu_wa`,`pending`,`diproses`,`selesai`,`dibatalkan`}, `price` ≥ 0.
- [ ] A5. Kolom di SQL mencakup semua field yang dipakai `backend/src/Models/*.php` dan `js/*.js`.
- [ ] A6. File di `backend/src/Models/` **tidak berubah** dari versi asli.

### B. REST endpoint
- [ ] B1. Ada pintu masuk `backend/api/index.php`, router, dan controller (produk, kategori, transaksi).
- [ ] B2. Semua route di tabel bagian 5 tersedia dengan method yang benar.
- [ ] B3. Controller memanggil service yang ada di `backend/src/Services/`, tidak menduplikasi logika.
- [ ] B4. Token dibaca dari header `Authorization: Bearer <token>`; hanya `GET /api/products` yang boleh tanpa token.
- [ ] B5. Respons selalu JSON dengan `Content-Type: application/json`.
- [ ] B6. Kode status sesuai bagian 6, dan format error seragam: `{"error":{"code":"...","message":"..."}}`.
- [ ] B7. Class baru memakai namespace `PocketPetals\Api\` dengan autoloader sendiri; `composer.json` **tidak diubah**.

### C. CRUD lengkap
- [ ] C1. Produk: create, read (daftar + detail), update, delete dapat dicapai lewat endpoint.
- [ ] C2. Kategori: create, read (daftar + detail), update, delete; delete ditolak **409** bila masih dipakai produk.
- [ ] C3. Transaksi: create, read (semua / per `user_id`), update status. Tidak ada delete (disengaja).
- [ ] C4. PATCH/DELETE pada id yang tidak ada menghasilkan **404**, bukan 200/204.

### D. Validasi dan API testing
- [ ] D1. Validasi model tetap dipakai (harga negatif, min > max, status tidak valid, string kosong → **422**).
- [ ] D2. Lapisan controller menolak: body bukan JSON (**400**), `image_url` tidak valid, method tak didukung (**405**).
- [ ] D3. Ada `docs/api-test.http` (atau koleksi Postman) berisi satu request per endpoint **plus** kasus gagal: body kosong, id tidak ada, tanpa token, kategori masih dipakai.
- [ ] D4. Ada `backend/tests/ApiRouterTest.php` dan **lulus**.
- [ ] D5. Dua tes lama tetap lulus.
- [ ] D6. Ada bukti hasil pengujian di `docs/bukti-testing/` (screenshot).
- [ ] D7. Ada `docs/api.md`: daftar endpoint, contoh body, contoh respons, alasan arsitektur (Repository pattern, Supabase, tanpa ORM).

### E. Kepatuhan "tidak mengubah data asli"
- [ ] E1. Bandingkan dengan versi asli (git atau zip asli): hanya ada **file tambahan**, tidak ada file lama yang berubah, pindah, atau terhapus. Gunakan:
  - `git status --short` dan `git diff --stat` (semua entri harus `??` / file baru, tidak ada ` M` atau ` D`).
- [ ] E2. `index.html`, `catalog.html`, `order.html`, `admin/`, `js/`, `style.css`, `script.js`, `backend/src/`, tes lama, `composer.json`, `README.md` tidak berubah.
- [ ] E3. Isi `assets/` tidak berubah.

### F. Kebersihan pengumpulan
- [ ] F1. `.env` **tidak** ikut dalam zip/commit yang dikumpulkan (`.gitignore` sudah memuatnya, periksa juga di zip).
- [ ] F2. Tidak ada key, token, atau password baru yang tertulis langsung di file baru.

## 4. Cara menjalankan pemeriksaan

Jalankan hanya perintah yang bersifat baca atau lokal:

```bash
composer dump-autoload
php backend/tests/TransactionServiceTest.php
php backend/tests/AdminCatalogServiceTest.php
php backend/tests/ApiRouterTest.php          # jika ada
php -l backend/api/index.php                 # cek sintaks tiap file PHP baru
git status --short
git diff --stat
```

Untuk uji endpoint, boleh menjalankan server lokal (`php -S localhost:8000 -t backend/api`) dan memakai `curl` **hanya** terhadap kasus yang tidak menulis data (GET, dan kasus gagal 400/401/404/405/422). Jangan menjalankan POST/PATCH/DELETE yang valid ke Supabase sungguhan; cukup periksa lewat tes dengan repository in-memory. Bila server tidak bisa dijalankan, tulis alasannya dan lanjutkan dengan membaca kode.

## 5. Daftar endpoint yang harus ada

| Method | Path | Sukses | Gagal |
| --- | --- | --- | --- |
| GET | `/api/products` | 200 | 502 |
| GET | `/api/admin/products` | 200 | 401 |
| GET | `/api/admin/products/{id}` | 200 | 401, 404 |
| POST | `/api/admin/products` | 201 | 401, 422 |
| PATCH | `/api/admin/products/{id}` | 200 | 401, 404, 422 |
| DELETE | `/api/admin/products/{id}` | 204 | 401, 404 |
| GET | `/api/categories` | 200 | 401 |
| GET | `/api/categories/{id}` | 200 | 401, 404 |
| POST | `/api/categories` | 201 | 401, 422 |
| PATCH | `/api/categories/{id}` | 200 | 401, 404, 422 |
| DELETE | `/api/categories/{id}` | 204 | 401, 404, 409 |
| POST | `/api/transactions` | 201 | 401, 422 |
| GET | `/api/transactions` (`?user_id=` opsional) | 200 | 401 |
| PATCH | `/api/transactions/{id}/status` | 200 | 401, 404, 422 |

## 6. Kode status dan format error

| Kode | Arti | Pemicu |
| --- | --- | --- |
| 400 | Request tidak valid | Body bukan JSON |
| 401 | Token tidak ada/ditolak | Header `Authorization` kosong |
| 404 | Tidak ditemukan | Data dengan id tersebut tidak ada |
| 405 | Method tidak didukung | Route ada, method berbeda |
| 409 | Konflik | Kategori masih dipakai produk |
| 422 | Validasi gagal | `UnexpectedValueException` dari model |
| 502 | Supabase tidak terjangkau | `RuntimeException` dari `SupabaseRestClient` |

## 7. Format jawaban (di chat, bukan file)

Jawab langsung di chat, tanpa membuat file apa pun:

1. **Kesimpulan satu baris**: "SUDAH SESUAI SEMUA" atau "BELUM SESUAI" (disertai jumlah butir SESUAI / SEBAGIAN / BELUM).
2. **Tabel singkat** per butir (A1, A2, ... F2): `ID`, `Status`, `Bukti (path:baris)`.
3. **Yang belum sesuai**: daftar butir SEBAGIAN/BELUM beserta file yang perlu dibuat atau diperbaiki, satu baris per butir.

Setelah menjawab, berhenti. **Jangan memperbaiki apa pun tanpa diminta.**