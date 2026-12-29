<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

return new Configuration()
    // optional package, SchemaValidator throws when it is missing
    ->ignoreErrorsOnPackage('opis/json-schema', [ErrorType::DEV_DEPENDENCY_IN_PROD]);
