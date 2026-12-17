<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';
require __DIR__ . '/TestCase.php';

$testFiles = glob(__DIR__ . '/*Test.php') ?: [];
sort($testFiles);

if ($testFiles === []) {
    fwrite(STDERR, "No test files found in " . __DIR__ . "\n");
    exit(1);
}

$totalTests = 0;
$totalAssertions = 0;
$failures = [];

foreach ($testFiles as $testFile) {
    $classesBefore = get_declared_classes();
    require_once $testFile;
    $newClasses = array_diff(get_declared_classes(), $classesBefore);

    foreach ($newClasses as $className) {
        if (!is_subclass_of($className, \Arris\Toolkit\Tests\TestCase::class)) {
            continue;
        }

        $reflection = new ReflectionClass($className);
        if ($reflection->isAbstract()) {
            continue;
        }

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if (!str_starts_with($method->getName(), 'test')) {
                continue;
            }
            if ($method->getDeclaringClass()->getName() !== $className) {
                continue;
            }

            $totalTests++;
            /** @var \Arris\Toolkit\Tests\TestCase $instance */
            $instance = new $className();
            $instance->assertionCount = 0;

            try {
                $instance->setUp();
                $method->invoke($instance);
                $instance->tearDown();
                $totalAssertions += $instance->assertionCount;
                echo "PASS {$className}::{$method->getName()} ({$instance->assertionCount})\n";
            } catch (Throwable $e) {
                try {
                    $instance->tearDown();
                } catch (Throwable) {
                }
                $totalAssertions += $instance->assertionCount;
                $failures[] = "{$className}::{$method->getName()}";
                echo "FAIL {$className}::{$method->getName()}\n";
                echo "  {$e->getMessage()}\n";
                echo "  at {$e->getFile()}:{$e->getLine()}\n";
            }
        }
    }
}

echo "\nTests: {$totalTests}, Assertions: {$totalAssertions}, Failures: " . count($failures) . "\n";

exit($failures === [] ? 0 : 1);
