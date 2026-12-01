<?php

use App\Http\Middleware\RequirePersonalAccessToken;
use App\Mcp\Servers\ApsmArsipServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/apsm', ApsmArsipServer::class)
    ->middleware([
        'auth:sanctum',
        RequirePersonalAccessToken::class,
        'abilities:arsip:read',
        'throttle:api',
    ]);
