<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ListInventoryTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Inventory Server')]
#[Version('1.0.0')]
#[Instructions('Read-only access to the maintenance workshop inventory. Use list-inventory-tool to check stock of parts by name, code, workshop or company.')]
class InventoryServer extends Server
{
    protected array $tools = [
        ListInventoryTool::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
