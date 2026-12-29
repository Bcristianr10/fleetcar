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
 * Servidor híbrido: las tools más usadas van a la vista (máximo ~5) y el resto, detrás de ToolSearch.
 * Una tool nueva se agrega por defecto al catálogo; se sube a la vista solo si se usa a diario.
 */
#[Name('FleetCar')]
#[Version('2.0.0')]
#[Instructions('FleetCar workshop data (parts inventory and service orders), read-only. Some tools are directly available: use them first when they fit the question. Other tools live in a catalog: call search_tools (an empty query lists the whole catalog; keywords can be English or Spanish), read the exact tool name and input schema it returns, then call execute_tools with {"calls":[{"name":"<exact name>","arguments":{...}}]}. If a tool returns no results, retry with one shorter keyword before saying the record does not exist.')]
class FleetCarServer extends Server
{
    protected array $tools = [
        // A la vista: preguntas frecuentes, se resuelven en una sola llamada.
        ListInventoryTool::class,
        ListServiceOrdersTool::class,

        // Catálogo: se descubre con search_tools y se ejecuta con execute_tools.
        ToolSearch::class => [
            GetServiceOrderTool::class,
        ],
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
