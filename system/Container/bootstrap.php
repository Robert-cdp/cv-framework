<?php

declare(strict_types=1);

$containerFiles = [
    'Exceptions/ContainerException.php',
    'Exceptions/BindingResolutionException.php',
    'Exceptions/CircularDependencyException.php',
    'Exceptions/BindingNotFoundException.php',
    'Definitions/Binding.php',
    'Contracts/ContainerInterface.php',
    'Resolution/ParameterResolver.php',
    'Resolution/ConcreteResolver.php',
    'Container.php',
];

foreach ($containerFiles as $containerFile) {
    require_once __DIR__ . DIRECTORY_SEPARATOR . $containerFile;
}

unset($containerFiles, $containerFile);
