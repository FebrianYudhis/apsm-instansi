<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ability Token API
    |--------------------------------------------------------------------------
    |
    | Daftar ability yang dapat dipilih saat membuat Personal Access Token.
    | Setiap ability memiliki label, deskripsi singkat, dan nama route
    | dokumentasi terkait yang ditampilkan pada halaman Token API.
    |
    */

    'surat:create' => [
        'label' => 'API Surat (tulis)',
        'description' => 'Membuat surat masuk dan surat keluar melalui REST API.',
        'docs' => 'docs.api',
    ],

    'mcp:read' => [
        'label' => 'MCP Arsip (baca)',
        'description' => 'Membaca data arsip melalui server MCP.',
        'docs' => 'docs.mcp',
    ],

];
