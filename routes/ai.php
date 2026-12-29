<?php

use App\Mcp\Servers\InventoryServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();

Mcp::web('/mcp/inventory', InventoryServer::class)->middleware(['auth:api', 'throttle:60,1']);
