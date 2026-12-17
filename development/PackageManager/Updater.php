<?php

declare(strict_types=1);

/**
 * Updates the CV Framework-managed files from GitHub Releases.
 * Application-owned directories are deliberately never touched.
 */
final class CVFrameworkUpdater
{
    private string $root;
    private array $config;

    public function __construct(string $root)
    {
        $this->root = rtrim($root, DIRECTORY_SEPARATOR);
        $file = $this->root . '/cv-framework.json';
        if (!is_file($file)) {
            throw new RuntimeException('No se encontró cv-framework.json.');
        }

        $config = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($config) || empty($config['repository']) || empty($config['managed_paths'])) {
            throw new RuntimeException('La configuración cv-framework.json no es válida.');
        }
        $this->config = $config;
    }

    public function currentVersion(): string
    {
        return (string) ($this->config['version'] ?? '0.0.0');
    }

    public function latestRelease(): array
    {
        $repo = rtrim((string) $this->config['repository'], '/');
        if (!preg_match('~^https://github\.com/[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$~', $repo)) {
            throw new RuntimeException('La URL del repositorio no es válida.');
        }

        $api = preg_replace('~^https://github\.com/~', 'https://api.github.com/repos/', $repo);
        $release = $this->httpGet($api . '/releases/latest', true);
        $data = json_decode($release, true, 512, JSON_THROW_ON_ERROR);
        if (empty($data['tag_name']) || empty($data['zipball_url'])) {
            throw new RuntimeException('GitHub no devolvió una release válida. Publica una release para habilitar actualizaciones.');
        }

        return [
            'version' => ltrim((string) $data['tag_name'], 'vV'),
            'tag' => (string) $data['tag_name'],
            'archive_url' => (string) $data['zipball_url'],
            'html_url' => (string) ($data['html_url'] ?? $repo . '/releases'),
        ];
    }

    public function downloadAndInstall(?string $requestedVersion = null): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP zip (ZipArchive) es obligatoria para actualizar.');
        }
        if (!function_exists('proc_open')) {
            // Not required; retained as an explicit environment sanity check for restricted hosts.
        }

        $release = $requestedVersion === null
            ? $this->latestRelease()
            : $this->releaseByTag($requestedVersion);

        if (version_compare($release['version'], $this->currentVersion(), '<=')) {
            throw new RuntimeException('La versión solicitada no es más reciente que la instalada (' . $this->currentVersion() . ').');
        }

        $tmp = sys_get_temp_dir() . '/cv-framework-update-' . bin2hex(random_bytes(8));
        $archive = $tmp . '.zip';
        $extract = $tmp . '-extract';
        $backup = $this->root . '/var/backups/framework-' . date('Ymd-His');

        try {
            $bytes = $this->httpGet($release['archive_url']);
            if (strlen($bytes) < 100) {
                throw new RuntimeException('El archivo descargado está vacío o incompleto.');
            }
            if (file_put_contents($archive, $bytes, LOCK_EX) === false) {
                throw new RuntimeException('No se pudo guardar el archivo temporal.');
            }
            if (!mkdir($extract, 0700, true) && !is_dir($extract)) {
                throw new RuntimeException('No se pudo crear el directorio temporal.');
            }

            $zip = new ZipArchive();
            if ($zip->open($archive) !== true) {
                throw new RuntimeException('El archivo de actualización no es un ZIP válido.');
            }
            $prefix = $this->findArchivePrefix($zip);
            $allowed = $this->normalizedManagedPaths();
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false || str_contains($name, "\0")) {
                    throw new RuntimeException('El ZIP contiene una entrada inválida.');
                }
                $relative = substr($name, strlen($prefix));
                if ($relative === '' || str_ends_with($relative, '/')) {
                    continue;
                }
                $relative = str_replace('\\', '/', $relative);
                if (str_starts_with($relative, '/') || preg_match('~(^|/)\.\.(/|$)~', $relative)) {
                    throw new RuntimeException('El ZIP contiene una ruta insegura.');
                }
                if (!$this->isManagedPath($relative, $allowed)) {
                    continue;
                }
                $destination = $extract . '/' . $relative;
                $parent = dirname($destination);
                if (!is_dir($parent) && !mkdir($parent, 0700, true) && !is_dir($parent)) {
                    throw new RuntimeException('No se pudo preparar la extracción.');
                }
                $stream = $zip->getStream($name);
                if ($stream === false) {
                    throw new RuntimeException('No se pudo leer una entrada del ZIP.');
                }
                $out = fopen($destination, 'wb');
                if ($out === false) {
                    fclose($stream);
                    throw new RuntimeException('No se pudo escribir un archivo extraído.');
                }
                stream_copy_to_stream($stream, $out);
                fclose($stream);
                fclose($out);
            }
            $zip->close();

            $files = $this->collectManagedFiles($extract, $allowed);
            if ($files === []) {
                throw new RuntimeException('La release no contiene archivos administrados del framework.');
            }

            $this->createBackup($backup, $allowed);
            $this->installFiles($extract, $files);

            $this->config['version'] = $release['version'];
            $configPath = $this->root . '/cv-framework.json';
            $encoded = json_encode($this->config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
            if (file_put_contents($configPath, $encoded, LOCK_EX) === false) {
                throw new RuntimeException('No se pudo actualizar el registro de versión.');
            }

            return ['version' => $release['version'], 'backup' => $backup, 'files' => count($files)];
        } catch (Throwable $e) {
            if (is_dir($backup)) {
                $this->restoreBackup($backup);
            }
            throw $e;
        } finally {
            @unlink($archive);
            $this->removeDirectory($extract);
        }
    }

    private function releaseByTag(string $tag): array
    {
        $repo = preg_replace('~^https://github\.com/~', 'https://api.github.com/repos/', rtrim((string) $this->config['repository'], '/'));
        $data = json_decode($this->httpGet($repo . '/releases/tags/' . rawurlencode($tag), true), true, 512, JSON_THROW_ON_ERROR);
        if (empty($data['tag_name']) || empty($data['zipball_url'])) {
            throw new RuntimeException('No se encontró la release ' . $tag . '.');
        }
        return ['version' => ltrim((string) $data['tag_name'], 'vV'), 'tag' => $data['tag_name'], 'archive_url' => $data['zipball_url']];
    }

    private function httpGet(string $url, bool $json = false): string
    {
        $headers = "User-Agent: CV-Framework-Updater\r\n" . ($json ? "Accept: application/vnd.github+json\r\n" : "Accept: application/vnd.github+json\r\n");
        $context = stream_context_create(['http' => ['method' => 'GET', 'header' => $headers, 'timeout' => 30, 'follow_location' => 1, 'max_redirects' => 5, 'ignore_errors' => true], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $body = @file_get_contents($url, false, $context);
        $status = $http_response_header[0] ?? '';
        if ($body === false || !preg_match('~\s200\s~', $status)) {
            throw new RuntimeException('Error descargando desde GitHub (' . ($status ?: 'sin respuesta') . ').');
        }
        return $body;
    }

    private function findArchivePrefix(ZipArchive $zip): string
    {
        $first = $zip->getNameIndex(0);
        if (!is_string($first) || !preg_match('~^[^/]+/~', $first, $m)) {
            throw new RuntimeException('Estructura de ZIP de GitHub desconocida.');
        }
        return $m[0];
    }

    private function normalizedManagedPaths(): array
    {
        return array_values(array_filter(array_map(static function ($path) {
            $path = trim(str_replace('\\', '/', (string) $path), '/');
            return $path !== '' && !str_contains($path, '..') ? $path : null;
        }, $this->config['managed_paths'])));
    }

    private function isManagedPath(string $path, array $allowed): bool
    {
        foreach ($allowed as $base) {
            if ($path === $base || str_starts_with($path, $base . '/')) {
                return true;
            }
        }
        return false;
    }

    private function collectManagedFiles(string $source, array $allowed): array
    {
        $files = [];
        foreach ($allowed as $path) {
            $candidate = $source . '/' . $path;
            if (is_file($candidate)) {
                $files[] = $path;
            } elseif (is_dir($candidate)) {
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($candidate, FilesystemIterator::SKIP_DOTS));
                foreach ($it as $file) {
                    if ($file->isFile() && !$file->isLink()) {
                        $files[] = substr($file->getPathname(), strlen($source) + 1);
                    }
                }
            }
        }
        return array_values(array_unique($files));
    }

    private function createBackup(string $backup, array $allowed): void
    {
        if (!mkdir($backup, 0750, true) && !is_dir($backup)) {
            throw new RuntimeException('No se pudo crear el respaldo previo.');
        }
        foreach ($allowed as $path) {
            $source = $this->root . '/' . $path;
            if (!file_exists($source)) continue;
            $target = $backup . '/' . $path;
            $this->copyPath($source, $target);
        }
        copy($this->root . '/cv-framework.json', $backup . '/cv-framework.json');
    }

    private function installFiles(string $source, array $files): void
    {
        foreach ($files as $relative) {
            $from = $source . '/' . $relative;
            $to = $this->root . '/' . $relative;
            $dir = dirname($to);
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                throw new RuntimeException('No se pudo crear ' . $dir);
            }
            if (!copy($from, $to)) {
                throw new RuntimeException('No se pudo instalar ' . $relative);
            }
        }
    }

    private function restoreBackup(string $backup): void
    {
        foreach ($this->normalizedManagedPaths() as $path) {
            $saved = $backup . '/' . $path;
            $target = $this->root . '/' . $path;
            if (file_exists($target)) $this->removePath($target);
            if (file_exists($saved)) {
                $this->copyPath($saved, $target);
            }
        }
        if (is_file($backup . '/cv-framework.json')) copy($backup . '/cv-framework.json', $this->root . '/cv-framework.json');
    }

    private function copyPath(string $source, string $target): void
    {
        if (is_dir($source)) {
            if (!is_dir($target)) mkdir($target, 0755, true);
            foreach (new FilesystemIterator($source) as $item) {
                $this->copyPath($item->getPathname(), $target . '/' . $item->getFilename());
            }
        } elseif (is_file($source) && !is_link($source)) {
            if (!is_dir(dirname($target))) mkdir(dirname($target), 0755, true);
            copy($source, $target);
        }
    }

    private function removePath(string $path): void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach (new FilesystemIterator($path) as $item) $this->removePath($item->getPathname());
            @rmdir($path);
        } else {
            @unlink($path);
        }
    }

    private function removeDirectory(string $path): void
    {
        if (is_dir($path)) $this->removePath($path);
    }
}
