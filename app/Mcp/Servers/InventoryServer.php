<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ListInventoryTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('FleetCar Inventory')]
#[Version('1.0.0')]
#[Instructions('Read-only access to the parts stock of the FleetCar workshops. Use list-inventory-tool for any question about parts, quantities, batches or what is in a workshop. Searches ignore case, accents and plurals; if a search returns nothing, retry with a single shorter keyword before saying the part does not exist.')]
class InventoryServer extends Server
{
    protected array $tools = [
        ListInventoryTool::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
