<?php

declare(strict_types=1);

namespace CV\Development\Generators;

use InvalidArgumentException;
use RuntimeException;

final class ClassGenerator
{
    public function __construct(private readonly string $basePath) {}

    public function generate(string $type, string $name): string
    {
        $definitions = [
            'controller' => ['directory' => 'app/Http/Controllers', 'namespace' => 'App\\Http\\Controllers', 'stub' => 'controller'],
            'model' => ['directory' => 'app/Models', 'namespace' => 'App\\Models', 'stub' => 'model'],
            'request' => ['directory' => 'app/Http/Requests', 'namespace' => 'App\\Http\\Requests', 'stub' => 'request'],
            'middleware' => ['directory' => 'app/Http/Middleware', 'namespace' => 'App\\Http\\Middleware', 'stub' => 'middleware'],
        ];
        if (!isset($definitions[$type])) throw new InvalidArgumentException('Tipo de clase no soportado: ' . $type);
        $name = trim(str_replace('\\', '/', $name), '/');
        if ($name === '' || str_contains($name, '..') || !preg_match('#^[A-Za-z_][A-Za-z0-9_]*(/[A-Za-z_][A-Za-z0-9_]*)*$#', $name)) {
            throw new InvalidArgumentException('Nombre inválido. Usa nombres como Admin/ProductController.');
        }
        $parts = explode('/', $name);
        $class = array_pop($parts);
        $definition = $definitions[$type];
        $namespace = $definition['namespace'] . ($parts ? '\\' . implode('\\', $parts) : '');
        $directory = $this->basePath . '/' . $definition['directory'] . ($parts ? '/' . implode('/', $parts) : '');
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) throw new RuntimeException('No se pudo crear el directorio: ' . $directory);
        $file = $directory . '/' . $class . '.php';
        if (file_exists($file)) throw new RuntimeException('El archivo ya existe: ' . $file);
        $stubFile = dirname(__DIR__) . '/Stubs/' . $definition['stub'] . '.stub';
        $stub = file_get_contents($stubFile);
        if ($stub === false) throw new RuntimeException('No se pudo leer la plantilla: ' . $stubFile);
        $source = str_replace(['{{namespace}}', '{{class}}'], [$namespace, $class], $stub);
        if (file_put_contents($file, $source, LOCK_EX) === false) throw new RuntimeException('No se pudo escribir: ' . $file);
        return $file;
    }
}
