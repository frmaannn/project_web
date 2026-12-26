# Aplikasi Web Inventaris Produk (PHP Native MVC)

Aplikasi web manajemen inventaris produk berbasis **PHP Native** dengan arsitektur **MVC (Model-View-Controller)**, database **MySQL (PDO Prepared Statements)**, serta dilengkapi penerapan:
1. **Autentikasi JWT (JSON Web Token — HS256)**
2. **File Upload (Validasi MIME, Ukuran, & Sanitasi Nama File)**
3. **File Storage (Pemisahan Public Storage & Private Storage Terproteksi JWT)**

---

## Fitur Utama

- **Autentikasi Stateless dengan JWT (`HS256`)**
  - Registrasi akun baru (`password_hash` bcrypt), Login, dan Logout.
  - Token JWT disimpan otomatis pada cookie **HttpOnly (`SameSite=Lax`)** untuk akses browser MVC, sekaligus mendukung header **`Authorization: Bearer <token>`** untuk akses REST API.
  - Seluruh halaman inti (`/`, `/produk`, `/kategori`, `/storage`, `/profil`) dilindungi oleh `AuthMiddleware`.
  - Halaman **Profil & JWT Token Inspector** untuk melihat isi Header, Payload (claims), masa berlaku token, dan menyalin Bearer Token.
- **CRUD Inventaris & Kategori Lengkap**
  - 3 tabel relasional: `users`, `kategori`, dan `produk` (Foreign Key `kategori_id`).
  - Pencarian produk berdasarkan nama produk maupun nama kategori.
  - Validasi input di sisi controller dengan pesan error per kolom.
- **File Upload Multi-Tipe**
  - Upload **Gambar Produk** (`JPG`, `PNG`, `WebP`, maks **2 MB**) dengan pratinjau langsung di browser.
  - Upload **Dokumen Spesifikasi Produk** (`PDF`, maks **5 MB**).
  - Upload **Foto Profil Pengguna** pada halaman Register dan Profil.
- **File Storage Terstruktur (Public vs. Private)**
  - **Public Storage (`public/uploads/produk/` & `public/uploads/avatars/`)**: gambar dapat ditampilkan langsung sebagai thumbnail, dilengkapi `.htaccess` untuk memblokir eksekusi script PHP.
  - **Private Storage (`storage/dokumen/`)**: berada di luar folder `public/` dan diproteksi `.htaccess` (`Require all denied`), sehingga file PDF hanya dapat diunduh lewat endpoint terautentikasi JWT (`/storage/download`).
  - **Manajemen Siklus File Otomatis**: file lama dihapus otomatis saat data diperbarui (replace/hapus centang) atau ketika produk dihapus, mencegah *orphan files*.
  - Halaman **Manajemen File Storage (`/storage`)** untuk memantau total kapasitas dan daftar file publik maupun privat.
- **Endpoint REST API Terproteksi JWT**
  - `POST /api/login` untuk memperoleh Bearer Token JSON.
  - `GET /api/me` dan `GET /api/produk` dengan verifikasi `Authorization: Bearer <token>`.

---

## Penerapan Topik

### 1. Autentikasi JWT (JSON Web Token)

Implementasi JWT dibuat secara native di `app/Core/JWT.php` mengikuti spesifikasi **RFC 7519** menggunakan algoritma **HS256 (HMAC-SHA256)** dan konfigurasi pada `app/Config/JwtConfig.php`.

**Struktur Token:**
```text
Base64UrlEncode(Header) + "." + Base64UrlEncode(Payload) + "." + Base64UrlEncode(HMAC_SHA256(Header.Payload, SECRET_KEY))
```

**Alur Kerja Autentikasi:**
1. Pengguna mengirim email dan password melalui form `/login` atau endpoint JSON `/api/login`.
2. `AuthController` memverifikasi hash password menggunakan `password_verify()`.
3. Jika valid, `JWT::encode()` membentuk token dengan claims `sub` (ID user), `nama`, `email`, `role`, `iss`, `iat` (waktu terbit), dan `exp` (masa berlaku 1 jam).
4. Untuk akses web, token disimpan pada cookie `jwt_token` dengan flag `httponly => true` dan `samesite => 'Lax'` agar terlindungi dari serangan XSS.
5. Pada setiap permintaan ke rute terproteksi, `AuthMiddleware::requireWebAuth()` (untuk Web) atau `AuthMiddleware::requireApiAuth()` (untuk API) membaca token dari header `Authorization: Bearer <token>` atau cookie, lalu memvalidasi:
   - Struktur 3 segmen token dan algoritma `HS256`.
   - Keaslian signature menggunakan `hash_equals()` (*timing-safe comparison*).
   - Masa berlaku token (`time() < exp`). Jika tidak valid atau kedaluwarsa, akses ditolak (redirect ke `/login` atau HTTP `401 Unauthorized`).

**Contoh Pengujian REST API JWT via `curl`:**
```bash
# 1. Login untuk mendapatkan token JWT
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@inventaris.com","password":"password"}'

# 2. Akses endpoint terproteksi dengan Bearer Token
curl -X GET http://localhost:8000/api/produk \
  -H "Authorization: Bearer <TOKEN_JWT_ANDA>"

# 3. Cek profil user dari klaim JWT
curl -X GET http://localhost:8000/api/me \
  -H "Authorization: Bearer <TOKEN_JWT_ANDA>"
```

---

### 2. File Upload

Seluruh logika unggah file dipusatkan di `app/Core/FileStorage.php` dan dipanggil oleh `ProdukController` serta `AuthController`.

**Mekanisme Keamanan & Validasi Upload:**
- Form HTML menggunakan atribut `enctype="multipart/form-data"`.
- **Pengecekan Error Upload**: memeriksa `$_FILES['...']['error']` (`UPLOAD_ERR_OK`, `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_PARTIAL`, dll.).
- **Validasi Ukuran File**: gambar dibatasi maksimal **2 MB** (`MAX_IMAGE_SIZE`), sedangkan dokumen PDF maksimal **5 MB** (`MAX_DOCUMENT_SIZE`).
- **Deteksi MIME Type Asli (`finfo`)**: tipe file diverifikasi dari isi biner menggunakan `finfo_open(FILEINFO_MIME_TYPE)` (bukan mengandalkan ekstensi nama file atau `$_FILES['type']` dari browser yang mudah dipalsukan).
- **Penamaan Unik & Aman**: file yang lolos validasi diganti namanya menggunakan pola `<prefix>_<YmdHis>_<random_hex>.<ext>` agar tidak terjadi bentrok nama file maupun celah *path traversal*.
- **Rollback Atomik**: saat upload gambar berhasil tetapi upload dokumen PDF gagal validasi di form tambah produk, gambar yang terlanjur tersimpan otomatis dihapus kembali.

---

### 3. File Storage

Aplikasi memisahkan penyimpanan file menjadi dua zona berdasarkan tingkat aksesnya:

| Zona Storage | Direktori Fisik | Jenis File | Mekanisme Akses & Keamanan |
| :--- | :--- | :--- | :--- |
| **Public Storage** | `public/uploads/produk/` & `public/uploads/avatars/` | Gambar produk & foto profil (`JPG`, `PNG`, `WebP`) | Dapat diakses langsung oleh browser untuk menampilkan thumbnail. Dilengkapi `public/uploads/.htaccess` yang menonaktifkan eksekusi script PHP & directory listing (`Options -Indexes`). |
| **Private Storage** | `storage/dokumen/` | Dokumen spesifikasi produk (`PDF`) | Berada di luar document root `public/` dan diblokir via `storage/.htaccess` (`Require all denied`). Hanya bisa diakses melalui controller `FileController::downloadDokumen()` (`/storage/download?id=...`) yang mewajibkan token JWT valid dan menggunakan `basename()` untuk mencegah *path traversal*. |

**Manajemen Siklus File:**
- **Update Produk**: mengganti file atau mencentang opsi *Hapus gambar/PDF* akan memanggil `FileStorage::deletePublic()` / `FileStorage::deletePrivate()` untuk menghapus file lama di disk.
- **Hapus Produk**: menghapus produk sekaligus membersihkan gambar dan dokumen PDF terkait dari storage.
- **Monitoring Storage**: `FileStorage::getStorageStats()` memindai seluruh direktori public dan private untuk menampilkan jumlah file serta total kapasitas terpakai pada halaman `/storage`.

---

## Tampilan Aplikasi (Screenshot)

### 1. Halaman Login Autentikasi JWT (`/login`)
Form autentikasi pengguna yang memverifikasi kredensial bcrypt dan menerbitkan token JWT (`HS256`) ke cookie `HttpOnly`.

![Halaman Login JWT](docs/screenshots/01-login-jwt.png)

### 2. Dashboard Inventaris (`/`)
Halaman utama terproteksi JWT yang menampilkan ringkasan total produk, total stok, kategori terdaftar, statistik kapasitas File Storage, serta daftar produk terbaru lengkap dengan thumbnail gambar dan akses PDF.

![Dashboard Inventaris](docs/screenshots/02-dashboard.png)

### 3. Data Produk dengan Gambar & Dokumen PDF (`/produk`)
Menampilkan tabel produk beserta thumbnail dari Public Storage (`public/uploads/produk/`) dan tombol unduh dokumen PDF dari Private Storage (`/storage/download`).

![Data Produk](docs/screenshots/03-produk-list.png)

### 4. Form Tambah Produk dengan File Upload (`/produk/create`)
Form `multipart/form-data` dengan validasi input, unggah gambar produk (Public Storage, maks 2 MB) dengan preview langsung, dan unggah dokumen spesifikasi PDF (Private Storage, maks 5 MB).

![Form Tambah Produk dan File Upload](docs/screenshots/04-produk-upload.png)

### 5. Manajemen File Storage (`/storage`)
Menampilkan perbandingan jumlah file dan ukuran terpakai pada Public Storage vs. Private Storage, beserta tabel daftar seluruh file tersimpan dengan tautan buka/unduh terproteksi JWT.

![Manajemen File Storage](docs/screenshots/05-file-storage.png)

### 6. Profil Pengguna & JWT Token Inspector (`/profil`)
Menampilkan profil pengguna (termasuk fitur unggah foto profil baru), raw token JWT aktif yang dapat disalin, hasil dekode **Header** dan **Payload**, serta contoh perintah `curl` untuk pengujian REST API.

![Profil dan JWT Token Inspector](docs/screenshots/06-profil-jwt-inspector.png)

---

## Daftar Rute Aplikasi

| Method | Endpoint | Akses | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` / `POST` | `/login` | Publik | Form & proses login JWT (Web) |
| `GET` / `POST` | `/register` | Publik | Form & proses registrasi akun + upload foto profil |
| `POST` / `GET` | `/logout` | Terproteksi JWT | Menghapus cookie JWT dan keluar sesi |
| `GET` | `/` | Terproteksi JWT | Dashboard ringkasan inventaris & storage |
| `GET` | `/produk` | Terproteksi JWT | Daftar & pencarian produk |
| `GET` / `POST` | `/produk/create`, `/produk/store` | Terproteksi JWT | Tambah produk + File Upload (gambar & PDF) |
| `GET` / `POST` | `/produk/edit`, `/produk/update` | Terproteksi JWT | Edit produk & penggantian/hapus file storage |
| `POST` | `/produk/delete` | Terproteksi JWT | Hapus produk beserta file gambar & PDF di storage |
| `GET` / `POST` | `/kategori`, `/kategori/store` | Terproteksi JWT | Daftar & tambah kategori |
| `GET` | `/storage` | Terproteksi JWT | Dashboard manajemen Public & Private File Storage |
| `GET` | `/storage/download` | Terproteksi JWT | Unduh dokumen PDF dari Private Storage |
| `GET` / `POST` | `/profil`, `/profil/foto` | Terproteksi JWT | Profil user, upload foto profil, & JWT Inspector |
| `POST` | `/api/login` | Publik | Login REST API (mengembalikan Bearer Token JSON) |
| `GET` | `/api/me` | Bearer JWT | Informasi akun & klaim token aktif (JSON) |
| `GET` | `/api/produk` | Bearer JWT | Daftar seluruh produk beserta URL file (JSON) |

---

## Struktur Direktori Proyek

```text
php_mvc_app/
├── app/
│   ├── Config/
│   │   ├── Database.php          # Koneksi MySQL PDO
│   │   └── JwtConfig.php         # Secret key, algoritma HS256, & TTL JWT
│   ├── Controllers/
│   │   ├── AuthController.php    # Login, Register, Logout, Profil, & API Auth
│   │   ├── FileController.php    # Manajemen Storage & Download Privat JWT
│   │   ├── HomeController.php    # Dashboard utama
│   │   ├── KategoriController.php
│   │   └── ProdukController.php  # CRUD Produk + Upload + API Produk
│   ├── Core/
│   │   ├── AuthMiddleware.php    # Middleware validasi JWT (Cookie & Bearer)
│   │   ├── Controller.php        # Base Controller (view, redirect, json)
│   │   ├── FileStorage.php       # Validasi Upload & Public/Private Storage
│   │   ├── JWT.php               # Implementasi Native PHP JWT HS256
│   │   └── Router.php            # Front-controller router
│   ├── Models/
│   │   ├── Kategori.php
│   │   ├── Produk.php
│   │   └── User.php
│   └── Views/
│       ├── auth/                 # login.php, register.php, profil.php
│       ├── errors/               # 404.php
│       ├── home/                 # index.php
│       ├── kategori/             # index.php
│       ├── layouts/              # header.php, footer.php
│       ├── produk/               # index.php, create.php, edit.php
│       └── storage/              # index.php
├── docs/
│   └── screenshots/              # Screenshot tampilan untuk dokumentasi
├── public/
│   ├── .htaccess                 # Routing bersih & penerusan header Authorization
│   ├── index.php                 # Entry point & daftar rute
│   └── uploads/                  # Public Storage (gambar produk & avatar)
│       ├── .htaccess             # Blokir eksekusi PHP di folder upload
│       ├── avatars/
│       └── produk/
├── storage/                      # Private Storage (di luar webroot public/)
│   ├── .htaccess                 # Require all denied
│   └── dokumen/                  # Dokumen PDF spesifikasi produk
├── database.sql                  # Skema tabel users, kategori, produk + data awal
└── README.md
```

---

## Cara Menjalankan

1. **Import Database**:
   - Buat database `db_inventaris` di phpMyAdmin atau terminal MySQL.
   - Import file `database.sql` (sudah mencakup tabel `users`, `kategori`, `produk`, dan akun demo).

2. **Pengaturan Koneksi Database**:
   - Buka `app/Config/Database.php` dan sesuaikan `$host`, `$db`, `$user`, dan `$pass` bila berbeda dari default Laragon/XAMPP (`root`, tanpa password).

3. **Jalankan Server**:
   Buka terminal di folder proyek (`php_mvc_app`) lalu jalankan:
   ```bash
   php -S localhost:8000 -t public
   ```
   Akses di browser melalui `http://localhost:8000`.

4. **Akun Demo untuk Login**:
   - **Admin**: `admin@inventaris.com` / `password`
   - **Staff**: `staff@inventaris.com` / `password`
