<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetServiceOrderTool;
use App\Mcp\Tools\ListInventoryTool;
use App\Mcp\Tools\ListServiceOrdersTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\Tools\ToolSearch;

/**
 * Servidor con ToolSearch: todas las tools van en el catálogo. Para dejar alguna a la vista,
 * se saca del arreglo de ToolSearch::class y se lista aparte (modo híbrido).
 */
#[Name('FleetCar')]
#[Version('2.1.0')]
#[Instructions('FleetCar workshop data (parts inventory and service orders), read-only. The tools are in a catalog: ALWAYS call search_tools first (an empty query lists the whole catalog; keywords can be English or Spanish), read the exact tool name and input schema it returns, then call execute_tools with {"calls":[{"name":"<exact name>","arguments":{...}}]}. If a tool returns no results, retry with one shorter keyword before saying the record does not exist.')]
class FleetCarServer extends Server
{
    protected array $tools = [
        ToolSearch::class => [
            ListInventoryTool::class,
            ListServiceOrdersTool::class,
            GetServiceOrderTool::class,
        ],
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
