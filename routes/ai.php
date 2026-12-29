<?php

use App\Mcp\Servers\FleetCarServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::oauthRoutes();

Mcp::web('/mcp/fleetcar', FleetCarServer::class)->middleware(['auth:api', 'throttle:60,1']);
