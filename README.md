<a id="readme-top"></a>

<p align="center">
    <img src="public/gambar/icon/Logo.png" alt="Logo APSM" width="120">
</p>

<h1 align="center">APSM</h1>

<p align="center">
    Aplikasi pengelolaan surat dan arsip untuk pencatatan, pemberkasan, penelusuran, retensi, dan alih media.
</p>

<p align="center">
    <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+">
    <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13">
    <img src="https://img.shields.io/badge/Tests-Pest_4-F7A41D?style=flat-square" alt="Pest 4">
    <img src="https://img.shields.io/badge/License-MIT-2EA44F?style=flat-square" alt="Lisensi MIT">
</p>

## Tentang aplikasi

APSM menyediakan ruang kerja internal berdasarkan tahun aktif dan portal publik untuk menelusuri arsip. Dokumen disimpan pada storage private dan disajikan melalui route aplikasi agar pemeriksaan akses tetap berlaku.

## Fitur utama

- Pengelolaan surat masuk, surat keluar, surat digital, klasifikasi, dan berkas arsip.
- Pemberkasan langsung maupun massal lintas tahun dan jenis surat, retensi, perubahan status arsip, serta pencatatan lokasi simpan.
- Penelusuran cepat dari klasifikasi ke daftar berkas yang terkait.
- Pemilih tahun kerja aktif melalui modal dari sidebar atau navbar.
- Dukungan surat SRIKANDI dan nomor agenda unik per tahun.
- Dashboard statistik dan prioritas pekerjaan.
- Portal pencarian arsip publik dengan akses dokumen terkontrol.
- Verifikasi MFA dan signed URL untuk dokumen terbatas.
- Alih media PDF melalui queue, termasuk pembuatan watermark.
- Ekspor klasifikasi, surat, berkas, dan alih media ke Excel.
- Activity log untuk autentikasi, perubahan data, penghapusan, dan ekspor.
- API berbasis Laravel Sanctum untuk integrasi surat dan data referensi.
- Server MCP read-only untuk pencarian arsip, detail surat, berkas, statistik, dan referensi.
- Audit integritas antara data aplikasi dan file dokumen.

## Alur pemberkasan

- Pada halaman **Buka Berkas**, gunakan **Lampirkan Surat** untuk mencari surat masuk atau surat keluar dari tahun yang tersedia. Surat dapat dipilih dari beberapa filter dan halaman tabel sebelum dilampirkan sekaligus melalui daftar sementara **Surat Dipilih**.
- Gunakan tombol PDF pada daftar calon surat untuk memeriksa dokumen di tab baru sebelum memasukkannya ke daftar sementara.
- Surat juga dapat langsung diberkaskan dari halaman **Surat Belum Diberkaskan**, **Daftar Surat Masuk**, atau **Daftar Surat Keluar** dengan memilih berkas aktif melalui aksi berikon folder. Modal pemberkasan menampilkan nomor surat, perihal, dan tanggal surat.
- Aksi pemberkasan tersedia untuk surat non-SRIKANDI yang tidak ber-watermark dan tidak terkunci alih media. Surat yang belum diberkaskan akan dilampirkan, sedangkan surat yang sudah berada dalam berkas dapat dipindahkan ke berkas aktif lain melalui aksi **Ubah Berkas** pada daftar surat.
- Membuat berkas baru akan langsung membuka halaman berkas tersebut agar surat dapat segera dilampirkan.
- Untuk melepaskan surat dari pemberkasan tanpa menghapus suratnya, gunakan tombol **Keluarkan dari Berkas** pada Daftar Isi Berkas dan setujui konfirmasi yang ditampilkan.

## Persyaratan

- PHP 8.3 atau lebih baru beserta ekstensi yang diminta Composer.
- Composer.
- MySQL atau MariaDB.
- Node.js dan npm hanya jika aset frontend akan dikembangkan atau dibangun ulang.

## Instalasi

Pasang dependency dan buat konfigurasi lokal:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Untuk Windows PowerShell, salin file environment dengan:

```powershell
Copy-Item .env.example .env
```

Atur koneksi database dan konfigurasi aplikasi di `.env`, kemudian jalankan migration dan seeder:

```bash
php artisan migrate --seed
```

Seeder membuat akun awal berikut untuk instalasi baru:

```text
Username: admin
Password: admin123
```

Ganti password tersebut setelah login pertama.

Jalankan aplikasi dan worker alih media pada terminal terpisah:

```bash
php artisan serve
php artisan alih-media:queue
```

## Konfigurasi

Variabel yang perlu diperiksa pada `.env`:

| Variabel | Kegunaan |
| --- | --- |
| `APP_URL` | URL utama aplikasi. |
| `APP_PENCIPTA_ARSIP` | Nama pencipta arsip pada dokumen ekspor. |
| `START_YEAR` | Tahun kerja paling awal yang dapat dipilih. |
| `SESSION_PATH` | Path cookie session. Gunakan `/` jika aplikasi di root, atau subpath seperti `/apsm` jika aplikasi dipasang di subdirektori. |
| `DB_*` | Koneksi database aplikasi. |
| `QUEUE_CONNECTION` | Koneksi queue; gunakan `database` untuk alih media. |
| `DB_QUEUE_RETRY_AFTER` | Waktu retry queue; nilainya harus lebih dari 900 detik. |
| `DOCUMENT_MAX_UPLOAD_KB` | Batas ukuran unggahan PDF dalam kilobyte. |
| `DOCUMENT_GUEST_LINK_MINUTES` | Masa berlaku signed URL dokumen terbatas. |
| `MFA_SECRET` | Secret Base32 untuk fitur yang dilindungi MFA. |

Setelah mengubah konfigurasi, bersihkan cache aplikasi:

```bash
php artisan optimize:clear
```

## API

API tersedia di bawah prefix `/api/v1` dan memerlukan Personal Access Token dengan ability `surat:create`.

Token yang dibuat melalui halaman **Token API** dapat diberi ability `surat:create` (API) dan/atau `mcp:read` (MCP) sesuai kebutuhan. Kirim token melalui header berikut:

```http
Authorization: Bearer TOKEN_ANDA
Accept: application/json
```

Endpoint yang tersedia:

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| `GET` | `/api/v1/me` | Informasi pemilik token. |
| `GET` | `/api/v1/referensi/sifat-akses` | Referensi sifat akses. |
| `GET` | `/api/v1/referensi/berkas-aktif` | Referensi berkas aktif untuk pencatatan surat. |
| `GET` | `/api/v1/berkas` | Detail seluruh berkas non-deleted. |
| `POST` | `/api/v1/surat/masuk` | Mencatat surat masuk. |
| `POST` | `/api/v1/surat/keluar` | Mencatat surat keluar. |

Token dapat dibuat dan dicabut melalui halaman **Token API** setelah pengguna login. Panduan field untuk setiap jenis surat tersedia di halaman dokumentasi `/docs/api`, sedangkan dokumentasi server MCP ada di `/docs/mcp`; keduanya juga tersedia dalam format Markdown (`/docs/api.md`, `/docs/mcp.md`).

## MCP server

Server MCP read-only tersedia di `POST /mcp` untuk AI client yang mendukung MCP HTTP. Endpoint menggunakan Bearer Personal Access Token dengan ability `mcp:read`.

```http
Authorization: Bearer TOKEN_ANDA
Accept: application/json, text/event-stream
```

Tool yang tersedia:

| Tool | Kegunaan |
| --- | --- |
| `cari_surat` | Mencari surat masuk, keluar, atau digital. |
| `detail_surat` | Metadata lengkap satu surat. |
| `daftar_berkas` | Daftar berkas beserta jumlah isinya. |
| `isi_berkas` | Surat masuk dan keluar di dalam satu berkas. |
| `statistik_arsip` | Ringkasan angka arsip per tahun. |
| `surat_belum_diberkaskan` | Surat yang belum masuk berkas. |
| `referensi_arsip` | Klasifikasi, sifat akses, status berkas, dan status alih media. |

Tool daftar mendukung `offset` dan `limit` serta mengembalikan `total` dan `terpotong`. `isi_berkas` membatasi maksimal 100 surat per jenis per halaman. Tool tidak mengembalikan isi PDF atau path storage; gunakan `detail_url` untuk membuka halaman aplikasi.

Periksa server dengan:

```bash
php artisan route:list --path=mcp
php artisan mcp:inspector mcp
```

## Penyimpanan dokumen

Dokumen disimpan melalui disk `documents` di `storage/app/private`. Direktori ini tidak boleh disajikan langsung oleh web server atau dipindahkan ke `public/`.

Pastikan proses web dan queue memiliki akses baca/tulis ke:

```text
storage/app/private
storage/framework
bootstrap/cache
```

## Perintah operasional

```bash
# Menjalankan worker alih media
php artisan alih-media:queue

# Memeriksa integritas data dan dokumen
php artisan audit:integritas-production

# Menghapus activity log yang lebih lama dari masa retensi
php artisan activitylog:clean
```

Pada production, jalankan queue worker menggunakan process manager dan arahkan web root ke direktori `public/`.

## Pengujian dan format kode

```bash
php artisan test --compact
vendor/bin/pint --format agent
```

Test menggunakan konfigurasi pada `phpunit.xml` dan tidak ditujukan untuk dijalankan terhadap database production.

## Pengembangan frontend

Aset frontend siap pakai tersedia di `public/`. Jika mengubah sumber frontend, pasang dependency dan jalankan Vite:

```bash
npm install
npm run dev
```

Gunakan `npm run build` untuk menghasilkan aset production.

## Struktur proyek

```text
app/Console/Commands   Command queue dan operasional
app/Http               Controller, middleware, request, dan resource API
app/Jobs               Job pemrosesan dokumen
app/Mcp                Server dan tool MCP read-only
app/Models             Model domain aplikasi
app/Services           Layanan dokumen, berkas, ekspor, dan audit
database               Migration, seeder, dan factory
resources/views        Antarmuka internal dan portal publik
routes                 Route web, API, dan MCP (`ai.php`)
storage/app/private    Dokumen arsip private
tests                   Test feature dan unit
```

## Changelog dan lisensi

Riwayat perubahan tersedia di [CHANGELOG.md](CHANGELOG.md). Proyek menggunakan lisensi MIT sebagaimana dinyatakan pada `composer.json`.

<p align="right">
    <a href="#readme-top">Kembali ke atas</a>
</p>
