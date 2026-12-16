<?php

declare(strict_types=1);

namespace CV\System\Configuration\Loaders;

use CV\System\Configuration\Exceptions\ConfigurationException;

final class PhpFileLoader
{
    public function load(string $file): array
    {
        if (!is_file($file) || !is_readable($file)) {
            throw new ConfigurationException('Configuration file is missing or unreadable: ' . $file);
        }

        $data = require $file;
        if (!is_array($data)) {
            throw new ConfigurationException('Configuration file must return an array: ' . $file);
        }

        return $data;
    }
}
