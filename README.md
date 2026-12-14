# SIMPUL

SIMPUL merupakan aplikasi web dan layanan berbasis API untuk mendukung pengelolaan operasional cabang, meliputi data cabang, pelanggan, produk, stok, transaksi penjualan, pembayaran, penerimaan barang, kas, laporan harian, serta pemantauan pusat dan pengelolaan voucher promo. Sistem dirancang untuk mendukung operasional antarmuka web maupun komunikasi integrasi data antar-layanan.

## Teknologi yang Digunakan

| Komponen | Teknologi |
|---|---|
| Backend & Web | Laravel 12 |
| Bahasa pemrograman | PHP 8.2 |
| Database | MySQL 8.4 |
| API Gateway | Kong 3.9 |
| Autentikasi API | Keycloak 26 dan JWT |
| Central Mock | Node.js 20 dan Express 4 |
| Frontend asset builder | Vite 7 dan Tailwind CSS 4 |
| Containerization | Docker dan Docker Compose |

## Arsitektur Sistem

Sistem dijalankan menggunakan Docker Compose dengan beberapa layanan yang saling terhubung melalui jaringan internal Docker.

- **Laravel Application:** menangani alur aplikasi web, autentikasi sesi, proses bisnis cabang dan pusat, serta menyediakan endpoint API.
- **Nginx:** menjadi web server untuk aplikasi Laravel.
- **MySQL:** menyimpan data operasional cabang, transaksi, stok, kas, laporan harian, dan voucher promo.
- **Keycloak:** mengelola autentikasi pengguna dan penerbitan token JWT untuk akses API.
- **Kong API Gateway:** menjadi pintu masuk permintaan API sebelum diteruskan ke aplikasi Laravel.
- **Central Mock:** menyimulasikan sistem pusat untuk pengujian integrasi data.

## Persyaratan Sistem

Sebelum menjalankan proyek, pastikan perangkat telah memiliki:

- Git.
- PHP 8.2 atau lebih baru.
- Composer 2.x.
- Node.js 22 dan npm.
- Docker Desktop dengan Docker Compose.
- Koneksi internet untuk mengunduh dependensi dan image Docker.

## Instalasi dan Konfigurasi

### 1. Clone Repository

Unduh repository proyek menggunakan perintah:

```bash
git clone https://github.com/rann-ux/sistem-cabang-simpul.git
```

Masuk ke direktori proyek:

```bash
cd sistem-cabang-simpul
```

### 2. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`.

```bash
cp .env.example .env
```

Pada Windows PowerShell, gunakan:

```powershell
Copy-Item .env.example .env
```

Sesuaikan konfigurasi database, Keycloak, dan Central Mock pada file `.env`.

Contoh konfigurasi:

```env
APP_NAME="SIMPUL"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8080

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=SIMPUL_db
DB_USERNAME=SIMPUL_user
DB_PASSWORD=local_app_password

MYSQL_PASSWORD=local_app_password
MYSQL_ROOT_PASSWORD=local_root_password

KEYCLOAK_DB_PASSWORD=local_keycloak_password
KEYCLOAK_ADMIN_PASSWORD=local_keycloak_admin_password

KEYCLOAK_BASE_URL=http://keycloak:8080
KEYCLOAK_REALM=SIMPUL-cabang
KEYCLOAK_ISSUER=http://localhost:8081/realms/SIMPUL-cabang
KEYCLOAK_JWKS_URI=http://keycloak:8080/realms/SIMPUL-cabang/protocol/openid-connect/certs
KEYCLOAK_CLIENT_ID=SIMPUL-cabang-api

CENTRAL_MOCK_URL=http://central-mock:3000
```

Nilai kredensial di atas merupakan contoh untuk pengembangan lokal. Gunakan kredensial yang sesuai untuk masing-masing lingkungan dan jangan menggunakan password contoh untuk produksi.

### 3. Instalasi Dependensi PHP

Jalankan perintah berikut untuk memasang dependensi Laravel:

```bash
composer install
```

### 4. Instalasi Dependensi Frontend

Pasang dependensi frontend:

```bash
npm install
```

Bangun aset frontend menggunakan Vite:

```bash
npm run build
```

### 5. Membuat Application Key

Jalankan perintah:

```bash
php artisan key:generate
```

Perintah tersebut akan menghasilkan application key dan menyimpannya pada file `.env`.

### 6. Menjalankan Docker Compose

Bangun image dan jalankan seluruh layanan:

```bash
docker compose up -d --build
```

Periksa status container:

```bash
docker compose ps
```

Pastikan layanan aplikasi Laravel, Nginx, MySQL, Keycloak, Kong, dan Central Mock berjalan.

### 7. Menjalankan Database Migration dan Seeder

Jalankan migration untuk membuat tabel database:

```bash
docker compose exec app php artisan migrate
```

Kemudian jalankan seeder untuk memasukkan data awal:

```bash
docker compose exec app php artisan db:seed
```

Seeder menyediakan data awal berupa cabang, karyawan, pelanggan, produk, dan stok.

Untuk memeriksa status migration:

```bash
docker compose exec app php artisan migrate:status
```

### 8. Mengakses Aplikasi

Setelah seluruh layanan berjalan, aplikasi dapat diakses melalui alamat berikut:

| Layanan | Alamat |
|---|---|
| Aplikasi Web Laravel | http://localhost:8080 |
| Kong API Gateway | http://localhost:8000 |
| Keycloak | http://localhost:8081 |
| Central Mock Health Check | Internal Docker: http://central-mock:3000/health |

## Fitur Utama Antarmuka Web

- **Login & Pemilihan Cabang (`/login`):** autentikasi berbasis sesi menggunakan format username peran.cabang dan pergantian cabang aktif melalui `/cabang/switch`.
- **Dashboard Cabang (`/dashboard`):** ringkasan penjualan harian, status faktur, saldo kas, tren penjualan 7 hari, stok minimum, dan aktivitas terbaru.
- **Produk, Promo & Pelanggan (`/master`):** katalog produk, daftar promo aktif, dan data pelanggan cabang.
- **Stok & Gudang (`/stok`):** saldo stok cabang, konfirmasi penerimaan barang kiriman pusat (+ saldo stok & mutasi masuk), dan riwayat mutasi stok.
- **Penjualan & Faktur (`/penjualan`):** pembuatan faktur penjualan dengan penerapan promo dan potongan stok otomatis, draf PO pengantaran, serta pencatatan pembayaran yang memperbarui kas masuk.
- **Buku Kas & Laporan Harian (`/keuangan`):** pencatatan kas keluar/setoran serta penyusunan dan pengiriman empat laporan harian ke pusat.
- **Integrasi Pusat (`/integrasi`):** simulasi status koneksi pusat dan sinkronisasi data produk maupun promo.
- **Pantau Kantor Pusat (`/pusat`) & Voucher Promo (`/pusat/promo`):** verifikasi pembayaran cabang oleh pusat, rekap laporan harian cabang, pengiriman barang ke cabang, serta pembuatan dan pengaturan status aktif/nonaktif kode voucher promo.

## Modul dan Endpoint API

Seluruh endpoint API menggunakan prefix `/api/v1` dan format pertukaran data JSON. Permintaan API dilindungi menggunakan token JWT melalui middleware autentikasi Keycloak dan pemeriksaan role.

| Modul | Method | Endpoint | Fungsi |
|---|---|---|---|
| Cabang | GET | `/api/v1/cabang` | Menampilkan data cabang |
| Cabang | POST | `/api/v1/cabang` | Menambahkan cabang |
| Cabang | GET | `/api/v1/cabang/{id}` | Melihat detail cabang |
| Cabang | PUT | `/api/v1/cabang/{id}` | Memperbarui cabang |
| Cabang | DELETE | `/api/v1/cabang/{id}` | Menghapus cabang |
| Faktur | POST | `/api/v1/faktur` | Membuat faktur penjualan |
| Pembayaran | POST | `/api/v1/faktur/{id}/pembayaran` | Mencatat pembayaran |
| Kas | GET | `/api/v1/kas` | Menampilkan transaksi kas |
| Kas | POST | `/api/v1/kas` | Mencatat transaksi kas |
| Kas | GET | `/api/v1/kas/{id}` | Melihat detail transaksi kas |
| Laporan Harian | GET | `/api/v1/laporan-harian` | Menampilkan laporan |
| Laporan Harian | POST | `/api/v1/laporan-harian` | Membuat laporan |
| Laporan Harian | GET | `/api/v1/laporan-harian/{id}` | Melihat detail laporan |
| Laporan Harian | PATCH | `/api/v1/laporan-harian/{id}/kirim` | Mengirim laporan ke pusat |
| Mutasi Stok | POST | `/api/v1/mutasi-stok` | Mencatat mutasi stok |
| Pelanggan | GET | `/api/v1/pelanggan` | Menampilkan pelanggan |
| Pelanggan | POST | `/api/v1/pelanggan` | Menambahkan pelanggan |
| Pelanggan | GET | `/api/v1/pelanggan/{id}` | Melihat detail pelanggan |
| Pelanggan | PUT | `/api/v1/pelanggan/{id}` | Memperbarui pelanggan |
| Pelanggan | DELETE | `/api/v1/pelanggan/{id}` | Menghapus pelanggan |
| Pembayaran | PATCH | `/api/v1/pembayaran/{id}/cek-pusat` | Memeriksa pembayaran dari pusat |
| Pembayaran | PATCH | `/api/v1/pembayaran/{id}/verifikasi-sales` | Verifikasi pembayaran oleh Sales |
| Penerimaan Barang | POST | `/api/v1/penerimaan-barang` | Mencatat penerimaan barang |
| Sinkronisasi | POST | `/api/v1/sinkronisasi/produk` | Sinkronisasi data produk |
| Sinkronisasi | POST | `/api/v1/sinkronisasi/promo` | Sinkronisasi data promo |

## Autentikasi dan Hak Akses

**Antarmuka Web:** akses halaman melewati `/login` berbasis sesi (`role_key`) dengan format username peran.cabang (contoh: `admin.jambi`, `sales.jambi`, `gudang.jambi`, `manajer.jambi`, `admin.pusat`) dan kata sandi pengembangan lokal `simpul2026`.

**Layanan API:** menggunakan Keycloak untuk mengelola identitas pengguna dan menerbitkan token JWT melalui header `Authorization: Bearer <access_token>`, divalidasi oleh middleware dan pemeriksaan role.

Role yang digunakan dalam sistem:

| Role | Keterangan |
|---|---|
| `sales_cabang` | Pengguna dengan tugas operasional penjualan |
| `admin_cabang` | Pengelola administrasi cabang |
| `gudang_cabang` | Pengelola stok dan penerimaan barang |
| `manajer_cabang` | Pengelola dan pemantau operasional cabang |
| `admin_pusat` | Pengelola pemantauan pusat, pengiriman barang, dan voucher promo |

## Akun Pengujian

### Antarmuka Web (`/login`)

Gunakan format username peran.cabang dengan password lokal `simpul2026`:

| Contoh Username | Role |
|---|---|
| `admin.jambi` | Admin Cabang |
| `sales.jambi` | Sales Cabang |
| `gudang.jambi` | Petugas Gudang |
| `manajer.jambi` | Manajer Cabang |
| `admin.pusat` | Admin Pusat |

### Realm Keycloak (API / JWT)

Berikut akun pengujian yang disediakan pada konfigurasi realm Keycloak:

| Username | Role |
|---|---|
| `test.admin` | Admin Cabang |
| `test.sales` | Sales |
| `test.gudang` | Petugas Gudang |
| `test.manajer` | Manajer Cabang |
| `test.pusat` | Admin Pusat |

Password akun pengujian Keycloak ditetapkan melalui konfigurasi pengguna pada realm Keycloak.

## Integrasi Sistem Pusat

Aplikasi menggunakan Central Mock untuk menyimulasikan komunikasi antara sistem cabang dan sistem pusat, serta menyediakan halaman pemantauan pusat (`/pusat`) dan voucher promo (`/pusat/promo`) pada aplikasi web.

Endpoint yang tersedia pada Central Mock:

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/health` | Memeriksa layanan |
| POST | `/api/v1/transaksi` | Menerima data transaksi |
| POST | `/api/v1/laporan-harian` | Menerima laporan harian |
| POST | `/api/v1/penerimaan-barang` | Menerima konfirmasi penerimaan barang |

Central Mock melakukan validasi sederhana dan memberikan respons penerimaan data. Layanan ini digunakan untuk pengujian integrasi dan belum menyimpan data ke database sistem pusat yang sebenarnya.

## Perintah Docker yang Berguna

Melihat status seluruh container:

```bash
docker compose ps
```

Melihat log seluruh layanan:

```bash
docker compose logs -f
```

Melihat log aplikasi Laravel:

```bash
docker compose logs -f app
```

Menghentikan layanan:

```bash
docker compose stop
```

Menjalankan kembali layanan:

```bash
docker compose start
```

Menjalankan ulang container:

```bash
docker compose restart
```

Menghentikan dan menghapus container tanpa menghapus volume database:

```bash
docker compose down
```

**Catatan:** Hindari penggunaan `docker compose down -v` karena perintah tersebut menghapus volume, termasuk data MySQL.

## Repository dan Branch

Repository: https://github.com/rann-ux/sistem-cabang-simpul

Pengembangan proyek menggunakan branch utama (`main`) dan branch pengembangan (`dev`) untuk memisahkan pekerjaan fitur sebelum digabungkan.

## Catatan Pengembangan

- Sistem mencakup antarmuka web operasional cabang dan pusat berbasis Laravel 12 serta layanan backend REST API.
- Autentikasi dan otorisasi mendukung sesi web (`role_key`) maupun token JWT Keycloak melalui middleware Laravel.
- Kong digunakan sebagai API Gateway dan Central Mock digunakan untuk simulasi integrasi sistem pusat.
- Pengujian endpoint API dapat dilakukan menggunakan Postman atau aplikasi pengujian API sejenis, sedangkan alur operasional dapat diuji langsung melalui browser di http://localhost:8080.