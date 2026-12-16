<?php

declare(strict_types=1);

namespace CV\System\Environment;

use CV\System\Environment\Exceptions\EnvironmentException;

/** Parses dotenv assignments without executing or evaluating PHP code. */
final class DotenvParser
{
    /** @return array<string, string> */
    public function parse(string $contents): array
    {
        $lines = preg_split('/\r\n|\n|\r/', $contents) ?: [];
        $values = [];
        $count = count($lines);

        for ($index = 0; $index < $count; $index++) {
            $line = trim($lines[$index]);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = ltrim(substr($line, 7));
            }

            $separator = strpos($line, '=');

            if ($separator === false) {
                continue;
            }

            $key = trim(substr($line, 0, $separator));

            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) !== 1) {
                throw new EnvironmentException(sprintf('Invalid environment variable name "%s".', $key));
            }

            $raw = ltrim(substr($line, $separator + 1));
            $values[$key] = $this->parseValue($raw, $lines, $index);
        }

        return $values;
    }

    /** @param list<string> $lines */
    private function parseValue(string $raw, array $lines, int &$index): string
    {
        if ($raw === '') {
            return '';
        }

        $quote = $raw[0];

        if ($quote !== '"' && $quote !== "'") {
            return trim((string) preg_replace('/\s+#.*$/', '', $raw));
        }

        $buffer = substr($raw, 1);

        while (true) {
            $closing = $this->findClosingQuote($buffer, $quote);

            if ($closing !== null) {
                $value = substr($buffer, 0, $closing);
                $trailing = trim(substr($buffer, $closing + 1));

                if ($trailing !== '' && !str_starts_with($trailing, '#')) {
                    throw new EnvironmentException('Unexpected characters after a quoted environment value.');
                }

                return $quote === '"'
                    ? stripcslashes($value)
                    : str_replace(["\\'", '\\\\'], ["'", '\\'], $value);
            }

            $index++;

            if (!array_key_exists($index, $lines)) {
                throw new EnvironmentException('Unterminated quoted environment value.');
            }

            $buffer .= "\n" . $lines[$index];
        }
    }

    private function findClosingQuote(string $value, string $quote): ?int
    {
        $length = strlen($value);

        for ($index = 0; $index < $length; $index++) {
            if ($value[$index] !== $quote) {
                continue;
            }

            $slashes = 0;

            for ($cursor = $index - 1; $cursor >= 0 && $value[$cursor] === '\\'; $cursor--) {
                $slashes++;
            }

            if ($slashes % 2 === 0) {
                return $index;
            }
        }

        return null;
    }
}
