# Pocket Petals API

Endpoint tambahan ini menggunakan service dan repository PHP yang sudah ada.
Frontend saat ini tetap menggunakan Supabase secara langsung; API ini tidak
menggantikan alur frontend.

## Menjalankan lokal

Atur `SUPABASE_URL` dan `SUPABASE_ANON_KEY` di terminal PowerShell, lalu jalankan
server dengan router script agar URL `/api/...` diteruskan ke PHP:

```powershell
$env:SUPABASE_URL = "https://project-ref.supabase.co"
$env:SUPABASE_ANON_KEY = "supabase-anon-key"
php -S 127.0.0.1:8000 -t . backend/api/index.php
```

Server harus meneruskan semua path `/api/...` ke `backend/api/index.php`. Untuk
hosting lain, konfigurasikan URL rewrite yang setara. API meneruskan access token
pengguna ke Supabase; jangan mengirim service-role key sebagai anon key atau
sebagai access token.

Route admin memverifikasi token melalui Supabase Auth dan membaca role pengguna
dari `profiles` sebelum menjalankan operasi admin. Frontend yang mengakses
Supabase langsung tetap dilindungi oleh RLS; policy dan batas bucket disiapkan
di `database/migrations/005_stage5_security.sql`.

## Autentikasi dan format respons

Semua endpoint kecuali `GET /api/products` memerlukan:

```http
Authorization: Bearer <supabase-access-token>
```

Permisi data tetap ditentukan oleh Supabase Row Level Security (RLS). Respons
sukses berupa JSON, kecuali operasi `DELETE` yang sukses mengembalikan `204`
tanpa body. Format semua error:

```json
{
  "error": {
    "code": "validation_failed",
    "message": "Penjelasan error."
  }
}
```

Body untuk `POST` dan `PATCH` wajib berupa JSON object. `image_url`, jika
disertakan dan tidak kosong, harus berupa URL valid.

| HTTP | Kode | Arti |
| --- | --- | --- |
| 400 | `invalid_json` | Body bukan JSON object valid |
| 401 | `unauthorized` | Token tidak ada, tidak valid, atau tidak diizinkan |
| 403 | `forbidden` | Pengguna terautentikasi tidak memiliki role admin |
| 404 | `not_found` | Route atau record tidak ditemukan |
| 405 | `method_not_allowed` | Method tidak didukung; respons menyertakan `Allow` |
| 409 | `conflict` | Kategori masih dipakai produk |
| 422 | `validation_failed` | Validasi model atau request gagal |
| 500 | `internal_error` / `configuration_error` | Kesalahan internal atau konfigurasi |
| 502 | `upstream_unavailable` | Supabase tidak dapat dihubungi |

## Storage foto produk

Migration `005_stage5_security.sql` mengatur bucket `product-images` tetap
publik untuk pembacaan katalog, membatasi ukuran ke 5 MiB, dan mengizinkan MIME
`image/jpeg`, `image/png`, serta `image/webp`. Upload dan delete dibatasi ke
role admin melalui RLS Storage. Migration gagal jika bucket belum dibuat atau
masih privat; periksa objek yang sudah ada dan atur bucket menjadi publik secara
manual hanya jika seluruh isinya memang boleh dibaca publik. Migration tidak
mengubah status publik secara otomatis. Pastikan role admin diberikan hanya
melalui jalur tepercaya, bukan dari browser, dan jangan menambahkan policy
upload/update/delete publik.

## Endpoint

| Method | Path | Auth | Sukses |
| --- | --- | --- | --- |
| GET | `/api/products` | Publik | `200` daftar produk aktif |
| GET | `/api/admin/products` | Bearer | `200` daftar produk untuk admin |
| GET | `/api/admin/products/{id}` | Bearer | `200` produk |
| POST | `/api/admin/products` | Bearer | `201` |
| PATCH | `/api/admin/products/{id}` | Bearer | `200` |
| DELETE | `/api/admin/products/{id}` | Bearer | `204` |
| GET | `/api/categories` | Bearer | `200` daftar kategori |
| GET | `/api/categories/{id}` | Bearer | `200` kategori |
| POST | `/api/categories` | Bearer | `201` |
| PATCH | `/api/categories/{id}` | Bearer | `200` |
| DELETE | `/api/categories/{id}` | Bearer | `204` |
| POST | `/api/transactions` | Bearer | `201` |
| GET | `/api/transactions` | Bearer | `200` daftar transaksi |
| GET | `/api/transactions?user_id={id}` | Bearer | `200` transaksi pengguna |
| PATCH | `/api/transactions/{id}/status` | Bearer | `200` |

Operasi create/update produk menggunakan `category_id`, `name`, `flower_type`,
`description`, `image_url`, dan enam kolom harga `mini_min`, `mini_max`,
`medium_min`, `medium_max`, `jumbo_min`, `jumbo_max`. Keenam harga wajib berupa
angka non-negatif dengan nilai minimum tidak melebihi maksimum.

Kategori menggunakan `name` wajib dan `description` opsional.

Create transaksi menggunakan `user_id` opsional, `order_code`, `product_name`,
`product_size`, `customer_name`, `recipient_name`, `order_date`,
`delivery_method` (`pickup` atau `delivery`), `bouquet_color`, `flower_color`,
`card_message` opsional, `price`, dan `status`. Status valid adalah `menunggu_wa`,
`pending`, `diproses`, `selesai`, atau `dibatalkan`.

Contoh body produk:

```json
{
  "category_id": "category-uuid",
  "name": "Helia",
  "flower_type": "Sunflower",
  "description": "Buket bunga matahari",
  "image_url": "https://example.test/helia.jpg",
  "mini_min": 33000,
  "mini_max": 45000,
  "medium_min": 60000,
  "medium_max": 85000,
  "jumbo_min": 100000,
  "jumbo_max": 149000
}
```

Contoh body kategori:

```json
{
  "name": "Buket",
  "description": "Koleksi buket"
}
```

Contoh body transaksi:

```json
{
  "user_id": "user-uuid",
  "order_code": "PP-123456",
  "product_name": "Helia",
  "product_size": "Small (S)",
  "customer_name": "Nama Pemesan",
  "recipient_name": "Nama Penerima",
  "order_date": "2026-12-19",
  "delivery_method": "pickup",
  "bouquet_color": "Pink",
  "flower_color": "Yellow",
  "card_message": "Semoga harimu menyenangkan",
  "price": 33000,
  "status": "menunggu_wa"
}
```

Contoh update status:

```json
{
  "status": "diproses"
}
```

Contoh respons sukses:

Respons daftar produk (field lain dapat ikut disertakan oleh skema):

```json
[
  {
    "id": "product-uuid",
    "name": "Helia",
    "is_active": true
  }
]
```

Respons `POST /api/categories`:

```json
{
  "message": "Category created."
}
```

Operasi delete sukses tidak memiliki body:

```http
HTTP/1.1 204 No Content
```

## Arsitektur

API menggunakan pola Repository yang sudah dipakai backend: controller
meneruskan request ke service, service memakai interface repository, lalu
repository mengakses Supabase REST API. Supabase tetap menjadi database dan
otorisasi RLS tetap memakai token pengguna. ORM tidak dipakai karena akses
database yang ada sudah terenkapsulasi melalui repository dan Supabase REST.

## Migration dan batas verifikasi

File migration hanya menggunakan `CREATE TABLE IF NOT EXISTS`; file-file ini
tidak dijalankan oleh API dan tidak mengubah database. Definisi kolom disusun
dari model, repository, dan pemakaian frontend. `profiles` disertakan karena
`js/auth.js` membacanya untuk mengecek `role`.

Repo ini tidak menyertakan ekspor skema Supabase. Sebelum migration dipakai atau
dikirim sebagai bukti kecocokan, bandingkan kolom, tipe, default, constraint,
dan relasi pada empat file SQL dengan schema live di dashboard Supabase.
Implementasi ini tidak menjalankan migration atau mengubah data Supabase.
