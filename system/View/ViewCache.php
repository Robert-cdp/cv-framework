<?php

declare(strict_types=1);

namespace CV\System\View;

final class ViewCache
{
    public function __construct(private string $directory, private bool $enabled = true) {}
    public function compiledPath(string $sourcePath, string $viewName, ViewCompiler $compiler): string
    {
        if (!$this->enabled) return $this->compileToTemporaryFile($sourcePath, $viewName, $compiler);
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) throw new ViewException('No se pudo crear el directorio de caché de vistas.');
        $target = $this->directory . '/' . hash('sha256', $viewName . '|' . $sourcePath) . '.php';
        if (!is_file($target) || filemtime($target) < filemtime($sourcePath)) {
            $temporary = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (file_put_contents($temporary, $compiler->compile((string)file_get_contents($sourcePath)), LOCK_EX) === false || !rename($temporary, $target)) {
                @unlink($temporary);
                throw new ViewException('No se pudo compilar la vista: ' . $viewName);
            }
        }
        return $target;
    }
    private function compileToTemporaryFile(string $sourcePath, string $viewName, ViewCompiler $compiler): string
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) throw new ViewException('No se pudo crear el directorio temporal de vistas.');
        $target = $this->directory . '/dev-' . hash('sha256', $viewName . '|' . microtime(true) . random_bytes(4)) . '.php';
        if (file_put_contents($target, $compiler->compile((string)file_get_contents($sourcePath)), LOCK_EX) === false) throw new ViewException('No se pudo compilar la vista: ' . $viewName);
        return $target;
    }
}
