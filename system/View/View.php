<?php

declare(strict_types=1);

namespace CV\System\View;

final class View
{
    private ViewCompiler $compiler;
    private ViewCache $cache;
    private array $sections = [];
    private array $sectionStack = [];
    private ?string $layout = null;
    public function __construct(private string $path, ?string $cachePath = null, ?ViewCompiler $compiler = null, bool $cacheEnabled = true)
    {
        $this->compiler = $compiler ?? new ViewCompiler();
        $this->cache = new ViewCache($cachePath ?? dirname($path, 3) . '/var/cache/views', $cacheEnabled);
    }
    public function compiler(): ViewCompiler
    {
        return $this->compiler;
    }
    public function render(string $name, array $data = []): string
    {
        $this->sections = [];
        $this->sectionStack = [];
        $this->layout = null;
        $output = $this->evaluate($name, $data);
        if ($this->sectionStack) throw new ViewException('Existe una sección sin @endsection.');
        if ($this->layout !== null) {
            $layout = $this->layout;
            $this->layout = null;
            return $this->evaluate($layout, $data + ['content' => $output]);
        }
        return $output;
    }
    public function includeView(string $name, array $parentData = []): string
    {
        $data = [];
        foreach ($parentData as $key => $value) if (!str_starts_with((string)$key, '__') && $key !== 'this') $data[$key] = $value;
        return $this->evaluate($name, $data);
    }
    public function extend(string $name): void
    {
        $this->assertName($name);
        $this->layout = $name;
    }
    public function startSection(string $name): void
    {
        $this->sectionStack[] = $name;
        ob_start();
    }
    public function stopSection(): void
    {
        if (!$this->sectionStack) throw new ViewException('Se encontró @endsection sin @section.');
        $name = array_pop($this->sectionStack);
        $this->sections[$name] = (string)ob_get_clean();
    }
    public function yieldSection(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }
    private function evaluate(string $name, array $data): string
    {
        $this->assertName($name);
        $source = rtrim($this->path, '/\\') . '/' . str_replace('.', '/', $name) . '.php';
        if (!is_file($source)) throw new ViewException('Vista no encontrada: ' . $name);
        $sourceText = (string)file_get_contents($source);
        $compiled = $this->compiler->hasTemplateSyntax($sourceText) ? $this->cache->compiledPath($source, $name, $this->compiler) : $source;
        $runner = function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            $__view = $this;
            ob_start();
            try {
                include $__file;
                return (string)ob_get_clean();
            } catch (\Throwable $exception) {
                ob_end_clean();
                throw $exception;
            }
        };
        return $runner->call($this, $compiled, $data);
    }
    private function assertName(string $name): void
    {
        if ($name === '' || str_contains($name, '..') || !preg_match('/^[A-Za-z0-9_.\\/-]+$/', $name)) throw new ViewException('Nombre de vista no válido.');
    }
}
