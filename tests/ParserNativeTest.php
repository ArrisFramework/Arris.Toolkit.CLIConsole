<?php

declare(strict_types=1);

namespace Arris\Toolkit\Tests;

use Arris\Toolkit\CLI\Option;
use Arris\Toolkit\CLI\OptionType;
use Arris\Toolkit\CLI\ParserNative;
use RuntimeException;

final class ParserNativeTest extends TestCase
{
    public function testAddValidationMatchesParser(): void
    {
        $parser = new ParserNative();
        $parser->add(new Option('one', 'c', '', OptionType::Flag, null));

        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('one', null, '', OptionType::Flag, null)),
            "Option 'one' already registered"
        );
        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('two', 'c', '', OptionType::Flag, null)),
            "Short option '-c' already registered for option 'one'"
        );
        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('two', 'cc', '', OptionType::Flag, null)),
            'must be a single character'
        );
        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('verbose', null, '', OptionType::Flag, null)),
            "Option name 'verbose' or short 'v' is reserved"
        );
        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('other', 'v', '', OptionType::Flag, null)),
            "Option name 'verbose' or short 'v' is reserved"
        );
    }

    public function testAddAllowsHelpOverride(): void
    {
        $parser = new ParserNative();
        $parser->add(new Option('help', 'h', '', OptionType::Flag, null));

        $this->assertCount(1, $parser->getOptions());
    }

    public function testParsesLongAndShortOptions(): void
    {
        $fixture = __DIR__ . '/fixtures/native_parser.php';

        $long = $this->runNativeFixture($fixture, ['--config=file.ini']);
        $this->assertSame('file.ini', $long['values']['config']);
        $this->assertSame(['config' => true], $long['provided']);

        $short = $this->runNativeFixture($fixture, ['-c', 'file.ini']);
        $this->assertSame('file.ini', $short['values']['config']);
        $this->assertSame(['config' => true], $short['provided']);

        $longSpace = $this->runNativeFixture($fixture, ['--config', 'file.ini']);
        $this->assertSame('file.ini', $longSpace['values']['config']);
        $this->assertSame(['config' => true], $longSpace['provided']);
    }

    public function testDefaultsAreInValuesButNotProvided(): void
    {
        $result = $this->runNativeFixture(__DIR__ . '/fixtures/native_parser.php', []);

        $this->assertSame(['delete' => 'default-delete'], $result['values']);
        $this->assertSame([], $result['provided']);
    }

    public function testDefaultWithExplicitOptionIsProvided(): void
    {
        $result = $this->runNativeFixture(__DIR__ . '/fixtures/native_parser.php', ['--delete=custom']);

        $this->assertSame('custom', $result['values']['delete']);
        $this->assertSame(['delete' => true], $result['provided']);
    }

    public function testFlagsAndVerbose(): void
    {
        $fixture = __DIR__ . '/fixtures/native_parser.php';

        $flag = $this->runNativeFixture($fixture, ['-f']);
        $this->assertTrue($flag['values']['flag']);
        $this->assertSame(['flag' => true], $flag['provided']);

        $verbose = $this->runNativeFixture($fixture, ['--verbose']);
        $this->assertTrue($verbose['verbose']);
        $this->assertSame([], $verbose['provided']);
    }

    public function testHelpOverrideLong(): void
    {
        $fixture = __DIR__ . '/fixtures/native_help_long.php';

        $custom = $this->runNativeFixture($fixture, ['--help']);
        $this->assertFalse($custom['help']);
        $this->assertSame(['help' => true], $custom['values']);
        $this->assertSame(['help' => true], $custom['provided']);

        $builtin = $this->runNativeFixture($fixture, ['-h']);
        $this->assertTrue($builtin['help']);
        $this->assertSame([], $builtin['values']);
    }

    public function testHelpOverrideShort(): void
    {
        $fixture = __DIR__ . '/fixtures/native_help_short.php';

        $custom = $this->runNativeFixture($fixture, ['-h']);
        $this->assertFalse($custom['help']);
        $this->assertSame(['custom' => true], $custom['values']);
        $this->assertSame(['custom' => true], $custom['provided']);

        $builtin = $this->runNativeFixture($fixture, ['--help']);
        $this->assertTrue($builtin['help']);
        $this->assertSame([], $builtin['values']);
    }

    public function testMissingValueUsesCustomMessage(): void
    {
        $fixture = __DIR__ . '/fixtures/native_missing_value.php';

        $result = $this->runPhpScript($fixture, ['--config']);
        $this->assertSame(0, $result['code']);
        $this->assertSame(
            'value for option --config (-c) REQUIRED, default value is not set',
            trim($result['stdout'])
        );

        $short = $this->runPhpScript($fixture, ['-c']);
        $this->assertSame(
            'value for option --config (-c) REQUIRED, default value is not set',
            trim($short['stdout'])
        );
    }

    public function testOptionalValueWithoutValueUsesDefaultOrNull(): void
    {
        $fixture = __DIR__ . '/fixtures/native_optional.php';

        $default = $this->runNativeFixture($fixture, ['--log']);
        $this->assertSame(['log' => 'info'], $default['values']);
        $this->assertSame(['log' => true], $default['provided']);

        $short = $this->runNativeFixture($fixture, ['-l']);
        $this->assertSame(['log' => 'info'], $short['values']);
        $this->assertSame(['log' => true], $short['provided']);

        $withValue = $this->runNativeFixture($fixture, ['--log=debug']);
        $this->assertSame(['log' => 'debug'], $withValue['values']);
        $this->assertSame(['log' => true], $withValue['provided']);

        $bare = $this->runNativeFixture($fixture, ['--bare']);
        $this->assertSame(['log' => 'info', 'bare' => null], $bare['values']);
        $this->assertSame(['bare' => true], $bare['provided']);
    }

    /**
     * @return array<string, mixed>
     */
    private function runNativeFixture(string $fixture, array $args): array
    {
        $result = $this->runPhpScript($fixture, $args);
        $this->assertSame(0, $result['code'], 'Fixture failed: ' . $result['stderr']);
        $decoded = json_decode(trim($result['stdout']), true);
        $this->assertTrue(is_array($decoded), 'Fixture output is not valid JSON: ' . $result['stdout']);

        return $decoded;
    }
}
