<?php

declare(strict_types=1);

namespace CV\System\Loading\Cache;

use RuntimeException;

/** Stores generated PHP arrays in a local, application-controlled cache directory. */
final class FileCache
{
    public function __construct(private readonly string $directory)
    {
    }

    public function write(string $name, array $data): string
    {
        $this->assertSafeName($name);
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create the loading cache directory.');
        }

        $target = rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $name . '.php';
        $temporary = $target . '.' . bin2hex(random_bytes(6)) . '.tmp';
        $contents = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($data, true) . ";\n";

        if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the loading cache file.');
        }
        if (!rename($temporary, $target)) {
            @unlink($temporary);
            throw new RuntimeException('Unable to replace the loading cache file.');
        }

        return $target;
    }

    public function read(string $name): ?array
    {
        $this->assertSafeName($name);
        $file = rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $name . '.php';
        if (!is_file($file)) {
            return null;
        }

        $data = require $file;
        return is_array($data) ? $data : null;
    }

    public function delete(string $name): bool
    {
        $this->assertSafeName($name);
        $file = rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $name . '.php';
        return !is_file($file) || unlink($file);
    }

    private function assertSafeName(string $name): void
    {
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $name)) {
            throw new RuntimeException('Invalid loading cache name.');
        }
    }
}
