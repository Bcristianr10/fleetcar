<?php

use App\Mcp\Servers\InventoryServer;
use App\Mcp\Servers\ServiceOrdersServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();

Mcp::web('/mcp/inventory', InventoryServer::class)->middleware(['auth:api', 'throttle:60,1']);
Mcp::web('/mcp/service-orders', ServiceOrdersServer::class)->middleware(['auth:api', 'throttle:60,1']);
