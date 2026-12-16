<?php

declare(strict_types=1);

namespace CV\System\Environment;

use CV\System\Environment\Exceptions\EnvironmentException;

/** Resolves ${NAME}, $NAME and ${NAME:-fallback} references in dotenv values. */
final class EnvironmentValueResolver
{
    /**
     * @param array<string, string> $values
     * @param callable(string): ?string $fallback
     * @return array<string, string>
     */
    public function resolve(array $values, callable $fallback): array
    {
        $resolved = [];
        $resolving = [];

        $resolveKey = function (string $key, int $depth = 0) use (&$resolveKey, &$resolved, &$resolving, $values, $fallback): string {
            if (array_key_exists($key, $resolved)) {
                return $resolved[$key];
            }

            $externalValue = $fallback($key);

            if ($externalValue !== null) {
                return $externalValue;
            }

            if (!array_key_exists($key, $values)) {
                return '';
            }

            if ($depth > 20) {
                throw new EnvironmentException('Environment variable interpolation exceeded the maximum depth.');
            }

            if (isset($resolving[$key])) {
                throw new EnvironmentException(sprintf('Circular environment variable reference detected for "%s".', $key));
            }

            $resolving[$key] = true;
            $value = preg_replace_callback(
                '/\$\{([A-Za-z_][A-Za-z0-9_]*)(?::-([^}]*))?\}|\$([A-Za-z_][A-Za-z0-9_]*)/',
                static function (array $matches) use (&$resolveKey, $depth): string {
                    $name = $matches[1] !== '' ? $matches[1] : $matches[3];
                    $replacement = $resolveKey($name, $depth + 1);

                    if ($replacement === '' && isset($matches[2])) {
                        return $matches[2];
                    }

                    return $replacement;
                },
                $values[$key]
            ) ?? $values[$key];

            unset($resolving[$key]);
            return $resolved[$key] = $value;
        };

        foreach (array_keys($values) as $key) {
            $resolveKey($key);
        }

        return $resolved;
    }
}
