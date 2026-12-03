@extends('layouts.main')

@section('konten')
    <x-docs-nav />

    <div class="docs-hero docs-hero--mcp p-4 p-md-5 mb-4 shadow-sm">
        <div class="d-flex align-items-center mb-3">
            <span class="docs-hero-icon mr-3"><i class="fa fa-plug"></i></span>
            <div>
                <h1 class="h4 mb-0 font-weight-bold">Dokumentasi MCP</h1>
                <div class="docs-hero-sub">Server MCP read-only untuk membaca data arsip.</div>
            </div>
        </div>
        <span class="badge badge-light px-3 py-2 mr-2">
            <i class="fa fa-key mr-1"></i>Ability: mcp:read
        </span>
        <span class="badge badge-light px-3 py-2">
            <i class="fa fa-lock mr-1"></i>Read-only
        </span>
    </div>

    <div class="docs-content">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h2 class="h5 mb-0 font-weight-bold">
                    <span class="docs-step">1</span>Koneksi
                </h2>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6 mb-2 mb-md-0">
                        <div class="docs-meta">
                            <span class="docs-meta-label">Endpoint</span>
                            <code>POST {{ url('/mcp') }}</code>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="docs-meta">
                            <span class="docs-meta-label">Ability</span>
                            <code>mcp:read</code>
                        </div>
                    </div>
                </div>

                <p class="mb-2 font-weight-bold">Header:</p>
                <pre><code>Authorization: Bearer TOKEN_ANDA
Accept: application/json, text/event-stream
Content-Type: application/json</code></pre>

                <p class="mb-2 font-weight-bold">Contoh konfigurasi client MCP:</p>
                <pre><code>{
  "mcpServers": {
    "apsm": {
      "type": "http",
      "url": "{{ url('/mcp') }}",
      "headers": {
        "Authorization": "Bearer TOKEN_ANDA"
      }
    }
  }
}</code></pre>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h2 class="h5 mb-0 font-weight-bold">
                    <span class="docs-step">2</span>Daftar Tool
                </h2>
                <p class="text-muted mb-0 small ml-4 pl-2">
                    {{ count($tools) }} tool tersedia untuk dibaca AI client.
                </p>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr class="text-secondary" style="font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.5px;">
                                <th class="py-3 px-4 border-top-0" style="width: 25%;">Nama Tool</th>
                                <th class="py-3 px-4 border-top-0">Kegunaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tools as $tool)
                                <tr>
                                    <td class="py-3 px-4"><code>{{ $tool['name'] }}</code></td>
                                    <td class="py-3 px-4 text-secondary">{{ $tool['description'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom">
                <h2 class="h5 mb-0 font-weight-bold">
                    <span class="docs-step">3</span>Catatan
                </h2>
            </div>
            <div class="card-body">
                <ul class="mb-0 pl-3">
                    <li class="mb-1">
                        Tool daftar (<code>cari_surat</code>, <code>daftar_berkas</code>,
                        <code>surat_belum_diberkaskan</code>) mendukung <code>offset</code> dan
                        <code>limit</code> (maksimal 50) serta mengembalikan <code>total</code> dan
                        <code>terpotong</code>.
                    </li>
                    <li class="mb-1">
                        <code>isi_berkas</code> membatasi maksimal 100 surat per jenis per halaman.
                    </li>
                    <li class="mb-1">
                        Tool tidak mengembalikan isi PDF atau path storage; gunakan <code>detail_url</code>
                        untuk membuka halaman aplikasi.
                    </li>
                    <li>
                        Periksa server dengan <code>php artisan mcp:inspector mcp</code>.
                    </li>
                </ul>
            </div>
        </div>
    </div>
@endsection
