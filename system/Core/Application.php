<?php

declare(strict_types=1);

namespace CV\System\Core;

use CV\System\Container\Container;
use CV\System\Configuration\Config as ConfigFacade;
use CV\System\Configuration\Configuration;
use CV\System\Configuration\Contracts\ConfigurationInterface;
use CV\System\Container\Contracts\ContainerInterface;
use CV\System\Environment\Env;
use CV\System\Environment\Environment;
use CV\System\Facades\Route as RouteFacade;
use CV\System\Environment\Contracts\EnvironmentInterface;
use CV\System\Error\ErrorHandler;
use CV\System\Error\ExceptionHandler;
use CV\System\Http\Kernel;
use CV\System\Http\Request;
use CV\System\Http\Response;
use CV\System\Loading\ClassLoader;
use CV\System\Routing\Router;
use CV\System\Database\Connections\ConnectionManager;
use CV\System\Database\ORM\Model;
use RuntimeException;

/**
 * Main application object and lifecycle coordinator for CV Framework.
 *
 * The Loading bootstrap must be required before this class can be autoloaded.
 * Application then owns the environment, container, routing and error lifecycle.
 */
final class Application
{
    private readonly string $basePath;
    private readonly array $config;
    private readonly Container $container;
    private readonly Environment $environment;
    private readonly Configuration $configuration;
    private readonly ConnectionManager $database;
    private readonly Router $router;
    private readonly Kernel $kernel;
    private readonly ExceptionHandler $exceptionHandler;
    private readonly ErrorHandler $errorHandler;
    private ?ClassLoader $classLoader;
    private bool $booted = false;
    private bool $routesLoaded = false;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        string $basePath,
        array $config = [],
        ?ClassLoader $classLoader = null
    ) {
        $this->basePath = $this->normalizeBasePath($basePath);
        $this->config = $config;
        $this->classLoader = $classLoader;

        if (!defined('CV_BASE_PATH')) {
            define('CV_BASE_PATH', $this->basePath);
        }
        require_once dirname(__DIR__) . '/Helpers/functions.php';

        $this->container = new Container();
        $this->environment = new Environment();

        $envFile = $this->environmentFile();
        if ($this->environment->load($envFile) === false) {
            // A missing .env is valid: server/environment variables remain available.
        }

        Env::use($this->environment);

        $this->configuration = new Configuration();
        $configDirectory = $this->configurationDirectory();
        if (is_dir($configDirectory)) {
            $this->configuration->load($configDirectory);
        }
        ConfigFacade::use($this->configuration);
        $this->database = new ConnectionManager($this->configuration);
        Model::setConnectionManager($this->database);

        $this->router = new Router($this->container);
        $this->exceptionHandler = ExceptionHandler::forApplication($this->basePath);
        $this->errorHandler = new ErrorHandler($this->exceptionHandler);
        $this->kernel = new Kernel($this->router, $this->exceptionHandler);

        $this->registerBaseServices();
    }

    /**
     * Create and initialize an application instance.
     * Loading/bootstrap.php must have been required by the public entry point.
     *
     * @param array<string, mixed> $config
     */
    public static function create(
        string $basePath,
        array $config = [],
        ?ClassLoader $classLoader = null
    ): self {
        return (new self($basePath, $config, $classLoader))->boot();
    }

    /** Initialize error handling and load the application's routes once. */
    public function boot(): self
    {
        if ($this->booted) {
            return $this;
        }

        $this->errorHandler->register();
        $this->loadRoutes();
        $this->booted = true;

        return $this;
    }

    /** Register framework services and their public contracts. */
    private function registerBaseServices(): void
    {
        $this->container->instance(self::class, $this);
        $this->container->instance(Container::class, $this->container);
        $this->container->instance(ContainerInterface::class, $this->container);

        $this->container->instance(Environment::class, $this->environment);
        $this->container->instance(EnvironmentInterface::class, $this->environment);

        $this->container->instance(Configuration::class, $this->configuration);
        $this->container->instance(ConfigurationInterface::class, $this->configuration);
        $this->container->instance(ConnectionManager::class, $this->database);

        $this->container->instance(Router::class, $this->router);
        RouteFacade::setRouter($this->router);
        $this->container->instance(Kernel::class, $this->kernel);
        $this->container->instance(ExceptionHandler::class, $this->exceptionHandler);
        $this->container->instance(ErrorHandler::class, $this->errorHandler);

        if ($this->classLoader !== null) {
            $this->container->instance(ClassLoader::class, $this->classLoader);
        }
    }

    /** Load the configured route file once. */
    public function loadRoutes(): void
    {
        if ($this->routesLoaded) {
            return;
        }

        $routeFiles = $this->config['routes'] ?? [
            $this->basePath . '/routes/web.php',
            $this->basePath . '/app/Routes/web.php',
        ];

        foreach ((array) $routeFiles as $routeFile) {
            $file = $this->isAbsolutePath((string) $routeFile)
                ? (string) $routeFile
                : $this->basePath . '/' . ltrim((string) $routeFile, '/\\');

            if (!is_file($file)) {
                continue;
            }

            $router = $this->router;
            require $file;
        }

        $this->routesLoaded = true;
    }

    /** Handle an HTTP request and return its response without sending it. */
    public function handle(?Request $request = null): Response
    {
        $this->boot();

        try {
            return $this->kernel->handle($request ?? Request::capture());
        } finally {
            $this->terminateRequest();
        }
    }

    /** Run the application for the current HTTP request. */
    public function run(): void
    {
        $this->handle()->send();
    }

    /** End request-scoped services. */
    public function terminateRequest(): void
    {
        $this->container->flushScoped();
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function environment(): Environment
    {
        return $this->environment;
    }

    public function configuration(): Configuration
    {
        return $this->configuration;
    }

    public function database(): ConnectionManager
    {
        return $this->database;
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function kernel(): Kernel
    {
        return $this->kernel;
    }

    public function classLoader(): ?ClassLoader
    {
        return $this->classLoader;
    }

    public function exceptionHandler(): ExceptionHandler
    {
        return $this->exceptionHandler;
    }

    public function isBooted(): bool
    {
        return $this->booted;
    }

    public function basePath(string $path = ''): string
    {
        if ($path === '') {
            return $this->basePath;
        }

        return $this->basePath . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
    }

    /** @return array<string, mixed> */
    public function config(): array
    {
        return $this->config;
    }

    private function configurationDirectory(): string
    {
        $configured = $this->config['config_path'] ?? 'config';
        return $this->isAbsolutePath((string) $configured)
            ? (string) $configured
            : $this->basePath . DIRECTORY_SEPARATOR . ltrim((string) $configured, '/\\');
    }

    private function environmentFile(): string
    {
        $configured = $this->config['env_file'] ?? '.env';
        return $this->isAbsolutePath((string) $configured)
            ? (string) $configured
            : $this->basePath . DIRECTORY_SEPARATOR . ltrim((string) $configured, '/\\');
    }

    private function normalizeBasePath(string $path): string
    {
        $real = realpath($path);
        if ($real === false || !is_dir($real)) {
            throw new RuntimeException('Application base path does not exist: ' . $path);
        }

        return rtrim($real, '/\\');
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\\\')
            || (bool) preg_match('/^[A-Za-z]:[\\\\\/]/', $path);
    }
}
