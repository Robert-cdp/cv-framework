<?php

declare(strict_types=1);

namespace CV\System\Vite;

use RuntimeException;

final class Vite
{
    private static string $buildPath = 'build';

    public static function render(string $entry): string
    {
        $root = dirname(__DIR__, 2);
        $publicPath = $root . '/public';
        $hotFile = $publicPath . '/hot';

        // Development
        if (is_file($hotFile)) {
            $server = rtrim(
                trim((string) file_get_contents($hotFile)),
                '/'
            );

            $entryPath = $server . '/' . ltrim($entry, '/');

            $html = sprintf(
                '<script type="module" src="%s/@vite/client"></script>',
                $server
            ) . PHP_EOL;

            // CSS entry
            if (str_ends_with($entry, '.css')) {
                $html .= sprintf(
                    '<link rel="stylesheet" href="%s">',
                    $entryPath
                );
            } else {
                $html .= sprintf(
                    '<script type="module" src="%s"></script>',
                    $entryPath
                );
            }

            return $html;
        }

        // Production
        $manifestPath = $publicPath . '/' . self::$buildPath . '/manifest.json';

        if (!is_file($manifestPath)) {
            throw new RuntimeException(
                'No se encontró el manifest de Vite: ' . $manifestPath
            );
        }

        $manifest = json_decode(
            (string) file_get_contents($manifestPath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!isset($manifest[$entry])) {
            throw new RuntimeException(
                "La entrada {$entry} no existe en el manifest de Vite."
            );
        }

        $chunk = $manifest[$entry];
        $html = '';

        // CSS dependencies
        foreach ($chunk['css'] ?? [] as $css) {
            $html .= sprintf(
                '<link rel="stylesheet" href="%s">',
                self::asset($css)
            ) . PHP_EOL;
        }

        // CSS entry
        if (str_ends_with($chunk['file'], '.css')) {
            $html .= sprintf(
                '<link rel="stylesheet" href="%s">',
                self::asset($chunk['file'])
            );
        } else {
            // JavaScript entry
            $html .= sprintf(
                '<script type="module" src="%s"></script>',
                self::asset($chunk['file'])
            );
        }

        return $html;
    }

    private static function asset(string $file): string
    {
        return '/' . self::$buildPath . '/' . ltrim($file, '/');
    }
}
