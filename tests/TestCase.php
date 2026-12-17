<?php

declare(strict_types=1);

namespace Arris\Toolkit\Tests;

use Throwable;

abstract class TestCase
{
    public int $assertionCount = 0;

    public function setUp(): void
    {
    }

    public function tearDown(): void
    {
    }

    protected function fail(string $message, mixed $actual = null): never
    {
        if (func_num_args() > 1) {
            $message .= ' (actual: ' . $this->formatValue($actual) . ')';
        }
        throw new \RuntimeException($message);
    }

    protected function assertTrue(bool $condition, string $message = ''): void
    {
        $this->assertionCount++;
        if ($condition !== true) {
            $this->fail($message !== '' ? $message : 'Expected true', $condition);
        }
    }

    protected function assertFalse(bool $condition, string $message = ''): void
    {
        $this->assertionCount++;
        if ($condition !== false) {
            $this->fail($message !== '' ? $message : 'Expected false', $condition);
        }
    }

    protected function assertNull(mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($actual !== null) {
            $this->fail($message !== '' ? $message : 'Expected null', $actual);
        }
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if ($expected !== $actual) {
            $this->fail(
                ($message !== '' ? $message : 'Values are not identical')
                . '; expected ' . $this->formatValue($expected) . ', actual ' . $this->formatValue($actual)
            );
        }
    }

    protected function assertCount(int $expected, array $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if (count($actual) !== $expected) {
            $this->fail(
                ($message !== '' ? $message : 'Unexpected array count')
                . '; expected ' . $expected . ', actual ' . count($actual)
            );
        }
    }

    protected function assertContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;
        if (!str_contains($haystack, $needle)) {
            $this->fail(
                ($message !== '' ? $message : "String does not contain '{$needle}'")
                . '; haystack: ' . $this->formatValue($haystack)
            );
        }
    }

    protected function assertNotContains(string $needle, string $haystack, string $message = ''): void
    {
        $this->assertionCount++;
        if (str_contains($haystack, $needle)) {
            $this->fail(
                ($message !== '' ? $message : "String unexpectedly contains '{$needle}'")
                . '; haystack: ' . $this->formatValue($haystack)
            );
        }
    }

    protected function assertInstanceOf(string $class, mixed $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if (!($actual instanceof $class)) {
            $this->fail(
                ($message !== '' ? $message : "Expected instance of {$class}")
                . '; actual: ' . (is_object($actual) ? get_class($actual) : gettype($actual))
            );
        }
    }

    protected function assertGreaterThan(int|float $expected, int|float $actual, string $message = ''): void
    {
        $this->assertionCount++;
        if (!($actual > $expected)) {
            $this->fail(
                ($message !== '' ? $message : "Expected value greater than {$expected}")
                . '; actual: ' . $this->formatValue($actual)
            );
        }
    }

    protected function assertThrows(
        string $exceptionClass,
        callable $callback,
        ?string $messageContains = null
    ): Throwable {
        $this->assertionCount++;
        try {
            $callback();
        } catch (Throwable $e) {
            if (!($e instanceof $exceptionClass)) {
                $this->fail("Expected exception {$exceptionClass}, got " . get_class($e) . ': ' . $e->getMessage());
            }
            if ($messageContains !== null) {
                $this->assertContains($messageContains, $e->getMessage(), 'Exception message mismatch');
            }
            return $e;
        }

        $this->fail("Expected exception {$exceptionClass}, but none was thrown");
    }

    /**
     * @return array{code: int, stdout: string, stderr: string}
     */
    protected function runPhpScript(string $script, array $args = [], array $env = []): array
    {
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script);
        foreach ($args as $arg) {
            $command .= ' ' . escapeshellarg((string)$arg);
        }

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open(
            $command,
            $descriptors,
            $pipes,
            dirname(__DIR__),
            $env !== [] ? array_merge(getenv(), $env) : null
        );

        if (!is_resource($process)) {
            $this->fail('Failed to run process: ' . $command);
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]) ?: '';
        $stderr = stream_get_contents($pipes[2]) ?: '';
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($process);

        $this->assertionCount++;

        return ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
    }

    private function formatValue(mixed $value): string
    {
        if (is_string($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '"' . $value . '"';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if ($value === null) {
            return 'null';
        }
        if (is_scalar($value)) {
            return (string)$value;
        }
        return gettype($value);
    }
}
