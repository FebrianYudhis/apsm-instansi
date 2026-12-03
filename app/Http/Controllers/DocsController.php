<?php

namespace App\Http\Controllers;

use App\Mcp\Servers\ApsmServer;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function api(): View
    {
        return view('docs.api', [
            'judul' => 'Dokumentasi API',
        ]);
    }

    public function apiMarkdown(): Response
    {
        return $this->markdown(view('docs.api-markdown')->render());
    }

    public function mcp(): View
    {
        return view('docs.mcp', [
            'judul' => 'Dokumentasi MCP',
            'tools' => $this->tools(),
        ]);
    }

    public function mcpMarkdown(): Response
    {
        return $this->markdown(view('docs.mcp-markdown', ['tools' => $this->tools()])->render());
    }

    /**
     * @return array<int, array{name: string, description: string}>
     */
    private function tools(): array
    {
        return collect(ApsmServer::toolClasses())
            ->map(function (string $class): array {
                $tool = new $class;

                return [
                    'name' => $tool->name(),
                    'description' => $tool->description(),
                ];
            })
            ->all();
    }

    private function markdown(string $content): Response
    {
        return response($content, 200, [
            'Content-Type' => 'text/markdown; charset=utf-8',
        ]);
    }
}
