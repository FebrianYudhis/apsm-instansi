# Dokumentasi API Surat

API ini digunakan untuk menambahkan surat masuk dan surat keluar secara terprogram.

- Ability yang dibutuhkan: `surat:create`
- Base URL: `{{ url('/api/v1') }}`

## Autentikasi

Sertakan Personal Access Token pada header:

```http
Authorization: Bearer TOKEN_ANDA
Accept: application/json
```

## Daftar Endpoint

| Endpoint | Metode | Kegunaan |
| --- | --- | --- |
| `{{ route('api.v1.me') }}` | GET | Identitas token. |
| `{{ route('api.v1.surat.masuk.store') }}` | POST | Menambah surat masuk. |
| `{{ route('api.v1.surat.keluar.store') }}` | POST | Menambah surat keluar. |
| `{{ route('api.v1.surat.masuk.cek-agenda') }}` | GET | Cek ketersediaan nomor agenda. |
| `{{ route('api.v1.references.accesses') }}` | GET | Referensi sifat akses. |
| `{{ route('api.v1.references.active-filelists') }}` | GET | Referensi berkas aktif. |
| `{{ route('api.v1.berkas.index') }}` | GET | Detail seluruh berkas. |

## Ketentuan Umum

- Semua request pengiriman surat menggunakan `multipart/form-data`.
- Nilai boolean dikirim sebagai `1` atau `0`.
- Tanggal menggunakan format `YYYY-MM-DD`.
- User penanggung jawab otomatis diambil dari Bearer Token.
- Ambil `access_id` dari `{{ route('api.v1.references.accesses') }}`.
- Ambil `filelist_id` dari `{{ route('api.v1.references.active-filelists') }}`.
- Batas unggah berkas: PDF maksimal {{ (int) ceil(config('documents.max_upload_kb') / 1024) }} MB.
- Rentang `tahun`: {{ config('app.start_year', 2025) }}–{{ now()->year }}.

## Surat Masuk

Endpoint: `POST {{ route('api.v1.surat.masuk.store') }}`

### Surat Masuk SRIKANDI (is_srikandi = 1)

| Field | Wajib | Tipe / contoh | Panduan |
| --- | --- | --- | --- |
| `is_srikandi` | Ya | `1` | Menandai surat berasal dari SRIKANDI. |
| `nomor_agenda` | Tidak | — | Jangan dikirim; request ditolak jika berisi nilai. |
| `tanggal_diterima` | Ya | `2026-07-29` | Tanggal surat diterima instansi. |
| `tanggal_surat` | Tidak | `2026-07-28` | Boleh dikosongkan. |
| `nomor_surat` | Ya | `SRK/M/001/2026` | Nomor surat, maksimal 255 karakter. |
| `pengirim` | Ya | `Sekretariat Utama` | Nama instansi atau pihak pengirim. |
| `perihal` | Ya | `Undangan rapat` | Ringkasan perihal surat. |
| `tahun` | Ya | `{{ now()->year }}` | Rentang {{ config('app.start_year', 2025) }}–{{ now()->year }}. |
| `access_id` | Ya | `1` | ID sifat akses. |
| `filelist_id` | Tidak | — | Jangan dikirim; request ditolak jika berisi nilai. |
| `berkas` | Ya | `surat.pdf` | PDF valid. |

### Surat Masuk Non-SRIKANDI (is_srikandi = 0)

| Field | Wajib | Tipe / contoh | Panduan |
| --- | --- | --- | --- |
| `is_srikandi` | Ya | `0` | Pencatatan di luar SRIKANDI. |
| `nomor_agenda` | Ya | `125` | Integer minimal 1, unik per tahun. |
| `tanggal_diterima` | Ya | `2026-07-29` | Tanggal surat diterima instansi. |
| `tanggal_surat` | Tidak | `2026-07-28` | Boleh dikosongkan. |
| `nomor_surat` | Ya | `BMKG/123/2026` | Nomor surat, maksimal 255 karakter. |
| `pengirim` | Ya | `Kantor Pusat BMKG` | Nama instansi atau pihak pengirim. |
| `perihal` | Ya | `Permintaan data` | Ringkasan perihal surat. |
| `tahun` | Ya | `{{ now()->year }}` | Rentang {{ config('app.start_year', 2025) }}–{{ now()->year }}. |
| `access_id` | Ya | `1` | ID sifat akses. |
| `filelist_id` | Tidak | `12` | Boleh kosong; gunakan berkas aktif yang belum masuk alih media. |
| `berkas` | Ya | `surat.pdf` | PDF valid. |

### Cek Ketersediaan Nomor Agenda

Endpoint: `GET {{ route('api.v1.surat.masuk.cek-agenda') }}`

| Parameter | Wajib | Tipe / contoh | Panduan |
| --- | --- | --- | --- |
| `nomor_agenda` | Ya | `15` | Integer minimal 1. |
| `tahun` | Tidak | `{{ now()->year }}` | Default tahun berjalan. |

Contoh response (tersedia):

```json
{
  "available": true,
  "message": "Nomor agenda 15 tersedia untuk tahun 2026."
}
```

Contoh response (sudah digunakan):

```json
{
  "available": false,
  "message": "Nomor agenda 15 sudah digunakan pada tahun 2026.",
  "data": {
    "id": 1,
    "nomor_agenda": 15,
    "nomor_surat": "001/BMKG/VIII/2026",
    "pengirim": "Stasiun Meteorologi",
    "perihal": "Laporan Iklim Bulanan",
    "tanggal_surat": "10/08/2026",
    "tanggal_diterima": "12/08/2026",
    "is_deleted": false,
    "detail_url": "{{ route('surat.detailItem', ['masuk', 1]) }}"
  }
}
```

## Surat Keluar

Endpoint: `POST {{ route('api.v1.surat.keluar.store') }}`

### Surat Keluar SRIKANDI (is_srikandi = 1)

| Field | Wajib | Tipe / contoh | Panduan |
| --- | --- | --- | --- |
| `is_srikandi` | Ya | `1` | Surat dibuat melalui SRIKANDI. |
| `is_digital` | Tidak | — | Jangan dikirim; sistem otomatis menyimpan `true`. |
| `tanggal_surat` | Ya | `2026-07-29` | Tanggal pada surat. |
| `nomor_surat` | Ya | `SRK/K/001/2026` | Nomor surat, maksimal 255 karakter. |
| `tujuan` | Ya | `Kantor Pusat BMKG` | Nama instansi atau pihak tujuan. |
| `perihal` | Ya | `Penyampaian laporan` | Ringkasan perihal surat. |
| `tahun` | Ya | `{{ now()->year }}` | Rentang {{ config('app.start_year', 2025) }}–{{ now()->year }}. |
| `access_id` | Ya | `1` | ID sifat akses. |
| `filelist_id` | Tidak | — | Jangan dikirim; request ditolak jika berisi nilai. |
| `berkas` | Ya | `surat.pdf` | PDF valid. |

### Surat Keluar Non-SRIKANDI (is_srikandi = 0)

| Field | Wajib | Tipe / contoh | Panduan |
| --- | --- | --- | --- |
| `is_srikandi` | Ya | `0` | Pencatatan di luar SRIKANDI. |
| `is_digital` | Ya | `0` atau `1` | `0` manual, `1` digital. |
| `tanggal_surat` | Ya | `2026-07-29` | Tanggal pada surat. |
| `nomor_surat` | Ya | `BMKG/K/123/2026` | Nomor surat, maksimal 255 karakter. |
| `tujuan` | Ya | `Pemerintah Kabupaten` | Nama instansi atau pihak tujuan. |
| `perihal` | Ya | `Penyampaian informasi` | Ringkasan perihal surat. |
| `tahun` | Ya | `{{ now()->year }}` | Rentang {{ config('app.start_year', 2025) }}–{{ now()->year }}. |
| `access_id` | Ya | `1` | ID sifat akses. |
| `filelist_id` | Tidak | `12` | Boleh kosong; gunakan berkas aktif yang belum masuk alih media. |
| `berkas` | Ya | `surat.pdf` | PDF valid. |
