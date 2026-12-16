<?php

declare(strict_types=1);

namespace CV\System\Environment;

use CV\System\Environment\Exceptions\EnvironmentException;

final class DotenvLoader
{
    public function __construct(
        private readonly DotenvParser $parser = new DotenvParser(),
        private readonly EnvironmentValueResolver $resolver = new EnvironmentValueResolver()
    ) {
    }

    /**
     * Load and parse a dotenv file.
     *
     * Returns false when the file does not exist.
     *
     * @return array<string, string>
     */
    public function load(string $path, bool $overrideExisting = false): array|false
    {
        if (!is_file($path)) {
            return false;
        }

        if (!is_readable($path)) {
            throw new EnvironmentException(sprintf('Environment file is not readable: %s', $path));
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new EnvironmentException(sprintf('Unable to read environment file: %s', $path));
        }

        // Remove an optional UTF-8 BOM before parsing the first key.
        $contents = str_starts_with($contents, "\xEF\xBB\xBF")
            ? substr($contents, 3)
            : $contents;

        $values = $this->parser->parse($contents);

        return $this->resolver->resolve(
            $values,
            static function (string $key) use ($overrideExisting): ?string {
                if ($overrideExisting) {
                    return null;
                }

                $value = getenv($key);

                if ($value !== false) {
                    return (string) $value;
                }

                if (isset($_ENV[$key])) {
                    return (string) $_ENV[$key];
                }

                if (isset($_SERVER[$key])) {
                    return (string) $_SERVER[$key];
                }

                return null;
            }
        );
    }
}
