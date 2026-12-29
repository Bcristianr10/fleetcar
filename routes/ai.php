<?php

use App\Mcp\Servers\FleetCarServer;
use App\Mcp\Servers\InventoryServer;
use App\Mcp\Servers\ServiceOrdersServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();

// Servidor híbrido: tools frecuentes a la vista y el resto detrás de search_tools / execute_tools (ToolSearch).
Mcp::web('/mcp/fleetcar', FleetCarServer::class)->middleware(['auth:api', 'throttle:60,1']);

// Un servidor por área, con las tools a la vista.
Mcp::web('/mcp/inventory', InventoryServer::class)->middleware(['auth:api', 'throttle:60,1']);
Mcp::web('/mcp/service-orders', ServiceOrdersServer::class)->middleware(['auth:api', 'throttle:60,1']);
