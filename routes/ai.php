<?php

use App\Http\Middleware\EnsureMcpToken;
use App\Mcp\Servers\InventoryServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/inventory', InventoryServer::class)->middleware(['throttle:60,1', EnsureMcpToken::class]);
