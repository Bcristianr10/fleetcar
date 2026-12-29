<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetServiceOrderTool;
use App\Mcp\Tools\ListInventoryTool;
use App\Mcp\Tools\ListServiceOrdersTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('FleetCar Server')]
#[Version('1.2.0')]
#[Instructions('Read-only access to the FleetCar maintenance workshop data. Use list-inventory-tool for parts stock and list-service-orders-tool to find service orders and get-service-order-tool for the full detail of one order by its number. Searches ignore case, accents and plurals; if a search returns nothing, retry with a single shorter keyword before saying the record does not exist.')]
class FleetCarServer extends Server
{
    protected array $tools = [
        ListInventoryTool::class,
        ListServiceOrdersTool::class,
        GetServiceOrderTool::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
