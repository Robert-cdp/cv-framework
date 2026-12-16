<?php

declare(strict_types=1);

/*
 * Loads the standalone Loading subsystem before its coordinator is instantiated.
 * This file is required once from the application's bootstrap.
 */

$loadingFiles = [
    'Exceptions/LoadingException.php',
    'Exceptions/InvalidNamespaceException.php',
    'Exceptions/InvalidClassMapException.php',
    'Diagnostics/NamespaceConflict.php',
    'Diagnostics/LoaderStatistics.php',
    'Validation/ClassDeclarationInspector.php',
    'Validation/ClassNameValidator.php',
    'Contracts/ResolverInterface.php',
    'Mapping/NamespaceMap.php',
    'Mapping/ClassMap.php',
    'Mapping/MappingRegistry.php',
    'Resolution/PathNormalizer.php',
    'Resolution/FileResolver.php',
    'Loaders/Psr4Loader.php',
    'Loaders/ClassMapLoader.php',
    'Cache/ResolvedClassCache.php',
    'Cache/FileCache.php',
    'Resolution/ClassResolver.php',
    'Diagnostics/LoaderDiagnostics.php',
    'Optimization/ClassMapGenerator.php',
    'Optimization/ClassMapOptimizer.php',
    'ClassLoader.php',
];

foreach ($loadingFiles as $loadingFile) {
    require_once __DIR__ . DIRECTORY_SEPARATOR . $loadingFile;
}

unset($loadingFiles, $loadingFile);
