<?php

use App\Http\Middleware\RequirePersonalAccessToken;
use App\Mcp\Servers\ApsmServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', ApsmServer::class)
    ->middleware([
        'auth:sanctum',
        RequirePersonalAccessToken::class,
        'abilities:mcp:read',
        'throttle:api',
    ]);
