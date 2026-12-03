# Dokumentasi MCP

Server MCP **read-only** untuk membaca data arsip.

- Endpoint: `POST {{ url('/mcp') }}`
- Ability yang dibutuhkan: `mcp:read`

## Autentikasi

Sertakan Personal Access Token pada header:

```http
Authorization: Bearer TOKEN_ANDA
Accept: application/json, text/event-stream
Content-Type: application/json
```

## Contoh Konfigurasi Client MCP

```json
{
  "mcpServers": {
    "apsm": {
      "type": "http",
      "url": "{{ url('/mcp') }}",
      "headers": {
        "Authorization": "Bearer TOKEN_ANDA"
      }
    }
  }
}
```

## Daftar Tool

| Tool | Kegunaan |
| --- | --- |
@foreach ($tools as $tool)
| `{{ $tool['name'] }}` | {{ $tool['description'] }} |
@endforeach

## Catatan

- Tool daftar (`cari_surat`, `daftar_berkas`, `surat_belum_diberkaskan`) mendukung `offset` dan `limit` (maksimal 50) serta mengembalikan `total` dan `terpotong`.
- `isi_berkas` membatasi maksimal 100 surat per jenis per halaman.
- Tool tidak mengembalikan isi PDF atau path storage; gunakan `detail_url` untuk membuka halaman aplikasi.
- Periksa server dengan `php artisan mcp:inspector mcp`.
