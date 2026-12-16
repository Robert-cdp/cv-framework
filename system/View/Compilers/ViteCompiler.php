<?php

declare(strict_types=1);

namespace CV\System\View\Compilers;

final class ViteCompiler extends AbstractCompiler
{
    protected function syntaxPattern(): string
    {
        return '/@vite\b/';
    }

    public function compile(string $source): string
    {
        $source = preg_replace_callback(
            '/@vite\s*\(\s*([\'"])(.*?)\1\s*\)/',
            static function (array $matches): string {
                $entry = $matches[2];

                return "<?= \\CV\\System\\Vite\\Vite::render("
                    . var_export($entry, true)
                    . ") ?>";
            },
            $source
        );

        if ($source === null) {
            throw new \RuntimeException(
                'Error al compilar directiva Vite: ' . preg_last_error_msg()
            );
        }

        return $source;
    }
}