<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetServiceOrderTool;
use App\Mcp\Tools\ListServiceOrdersTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('FleetCar Service Orders')]
#[Version('1.0.0')]
#[Instructions('Read-only access to the FleetCar service orders (maintenance jobs). Use list-service-orders-tool to find or rank orders and get-service-order-tool for the full detail of one order by its number. Searches ignore case, accents and plurals; if a search returns nothing, retry with a single shorter keyword before saying the record does not exist.')]
class ServiceOrdersServer extends Server
{
    protected array $tools = [
        ListServiceOrdersTool::class,
        GetServiceOrderTool::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
