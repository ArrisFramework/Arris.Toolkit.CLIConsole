<?php

declare(strict_types=1);

namespace Arris\Toolkit\Tests;

use Arris\Toolkit\CLI\Exceptions\MissingRequiredOptionException;
use Arris\Toolkit\CLI\OptionBuilder;
use Arris\Toolkit\CLI\OptionType;
use Arris\Toolkit\CLIRunner;
use Arris\Toolkit\CLIRunnerInterface;
use RuntimeException;
use Throwable;

final class CLIRunnerTest extends TestCase
{
    public function testImplementsInterfaceAndRegisterReturnsBuilder(): void
    {
        $reflection = new \ReflectionClass(CLIRunner::class);
        $this->assertTrue($reflection->implementsInterface(CLIRunnerInterface::class));

        $cli = new CLIRunner('Test');
        $builder = $cli->register('config', 'c', 'Config', OptionType::WithValue, 'default.ini');

        $this->assertInstanceOf(OptionBuilder::class, $builder);
    }

    public function testDefaultOptionIsNotProvidedAndHandlerNotRun(): void
    {
        $cli = new CLIRunner('Test');
        $log = [];

        $cli->register(
            option: 'withdef',
            description: 'With default',
            type: OptionType::WithValue,
            default: 'D',
            handler: function ($value) use (&$log): void {
                $log[] = "withdef={$value}";
            }
        );
        $cli->register(
            option: 'req',
            description: 'Provided',
            type: OptionType::WithValue,
            handler: function ($value) use (&$log): void {
                $log[] = "req={$value}";
            }
        );

        [$result] = $this->runCli($cli, ['--req=1']);

        $this->assertTrue($result);
        $this->assertSame(['req=1'], $log);
        $this->assertFalse($cli->has('withdef'));
        $this->assertSame('D', $cli->get('withdef'));
        $this->assertTrue($cli->has('req'));
        $this->assertSame('1', $cli->get('req'));
    }

    public function testFlagHandlerRunsWhenProvided(): void
    {
        $cli = new CLIRunner('Test');
        $called = false;
        $cli->register(
            option: 'make',
            description: 'Make',
            type: OptionType::Flag,
            handler: function () use (&$called): void {
                $called = true;
            }
        );

        [$result] = $this->runCli($cli, ['--make']);

        $this->assertTrue($result);
        $this->assertTrue($called);
    }

    public function testBeforeFalseSkipsHandlerButAfterRuns(): void
    {
        $cli = new CLIRunner('Test');
        $log = [];

        $cli->register(option: 'make', description: 'Make', type: OptionType::Flag)
            ->before(function () use (&$log) {
                $log[] = 'before';
                return false;
            })
            ->handler(function () use (&$log): void {
                $log[] = 'handler';
            })
            ->after(function () use (&$log): void {
                $log[] = 'after';
            });

        $this->runCli($cli, ['--make']);

        $this->assertSame(['before', 'after'], $log);
        $this->assertTrue($cli->isHandlerSkipped('make'));
    }

    public function testBeforeTruthyContinuesToHandler(): void
    {
        $cli = new CLIRunner('Test');
        $log = [];

        $cli->register(option: 'make', description: 'Make', type: OptionType::Flag)
            ->before(function () use (&$log) {
                $log[] = 'before';
                return true;
            })
            ->handler(function () use (&$log): void {
                $log[] = 'handler';
            })
            ->after(function () use (&$log): void {
                $log[] = 'after';
            });

        $this->runCli($cli, ['--make']);

        $this->assertSame(['before', 'handler', 'after'], $log);
        $this->assertFalse($cli->isHandlerSkipped('make'));
    }

    public function testRegisterClassDependencyInjection(): void
    {
        $cli = new CLIRunner('Test');
        $cli->registerClass(InjectedService::class, new InjectedService('INJECTED'));
        $cli->register(
            option: 'say',
            description: 'Say',
            type: OptionType::Flag,
            handler: [InjectedService::class, 'handle']
        );

        [, $output] = $this->runCli($cli, ['--say']);

        $this->assertContains('INJECTED:handled', $output);
    }

    public function testAutoInstantiateServiceWithoutConstructorArgs(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'simple',
            description: 'Simple',
            type: OptionType::Flag,
            handler: [SimpleService::class, 'handle']
        );

        [, $output] = $this->runCli($cli, ['--simple']);

        $this->assertContains('simple:handled', $output);
    }

    public function testObjectHandlerIsCalledDirectly(): void
    {
        $cli = new CLIRunner('Test');
        $service = new InjectedService('OBJECT');
        $cli->register(
            option: 'say',
            description: 'Say',
            type: OptionType::Flag,
            handler: [$service, 'handle']
        );

        [, $output] = $this->runCli($cli, ['--say']);

        $this->assertContains('OBJECT:handled', $output);
    }

    public function testStaticMethodHandler(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'static',
            description: 'Static',
            type: OptionType::Flag,
            handler: [StaticService::class, 'handle']
        );

        [, $output] = $this->runCli($cli, ['--static']);

        $this->assertContains('static:handled', $output);
    }

    public function testCannotInstantiateServiceWithConstructorArgs(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'fail',
            description: 'Fail',
            type: OptionType::Flag,
            handler: [NeedsArgService::class, 'handle']
        );

        $this->assertThrows(
            RuntimeException::class,
            fn() => $this->runCli($cli, ['--fail']),
            'Cannot instantiate ' . NeedsArgService::class
        );
    }

    public function testInvalidHandlerFormatThrows(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'bad',
            description: 'Bad',
            type: OptionType::Flag,
            handler: ['too-short']
        );

        $this->assertThrows(
            RuntimeException::class,
            fn() => $this->runCli($cli, ['--bad']),
            'Handler must be a Closure or [class/object, method]'
        );
    }

    public function testUnknownHandlerMethodThrows(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'missing',
            description: 'Missing',
            type: OptionType::Flag,
            handler: [StaticService::class, 'unknownMethod']
        );

        $this->assertThrows(
            RuntimeException::class,
            fn() => $this->runCli($cli, ['--missing']),
            'does not exist'
        );
    }

    public function testHelpOutputContainsBuiltInsAndRegisteredOptions(): void
    {
        $cli = new CLIRunner('My description');
        $cli->register(
            option: 'config',
            short: 'c',
            description: 'Config file',
            type: OptionType::WithValue,
            required: true
        );

        [$result, $output] = $this->runCli($cli, ['--help']);

        $this->assertFalse($result);
        $this->assertContains('My description', $output);
        $this->assertContains('Available options:', $output);
        $this->assertContains('-h, --help', $output);
        $this->assertContains('-v, --verbose', $output);
        $this->assertContains('-c, --config=<value>', $output);
        $this->assertContains('Config file', $output);
        $this->assertContains('[required]', $output);
    }

    public function testNoOptionsShowsHelpEvenWhenDefaultsExist(): void
    {
        $cli = new CLIRunner('My description');
        $cli->register(
            option: 'config',
            description: 'Config file',
            type: OptionType::WithValue,
            default: 'config.ini'
        );

        [$result, $output] = $this->runCli($cli, []);

        $this->assertFalse($result);
        $this->assertContains('Available options:', $output);
    }

    public function testCustomHelpLongHandlerRunsAndHelpLabelIsAdjusted(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'help',
            description: 'Custom help description',
            type: OptionType::Flag,
            handler: function (): void {
                echo 'CUSTOM HELP';
            }
        );

        [$result, $output] = $this->runCli($cli, ['--help']);
        $this->assertTrue($result);
        $this->assertContains('CUSTOM HELP', $output);

        ob_start();
        $cli->showHelp();
        $helpOutput = ob_get_clean();
        $plainHelp = preg_replace('/\033\[[0-9;]*m/', '', $helpOutput) ?? $helpOutput;

        $this->assertNotContains('-h, --help', $plainHelp);
        $this->assertContains('Custom help description', $plainHelp);
        $this->assertContains('  -h ', $plainHelp);
    }

    public function testCustomHelpShortHandlerRunsAndHelpLabelIsAdjusted(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'custom',
            short: 'h',
            description: 'Custom short help description',
            type: OptionType::Flag,
            handler: function (): void {
                echo 'CUSTOM SHORT HELP';
            }
        );

        [$result, $output] = $this->runCli($cli, ['-h']);
        $this->assertTrue($result);
        $this->assertContains('CUSTOM SHORT HELP', $output);

        ob_start();
        $cli->showHelp();
        $helpOutput = ob_get_clean();
        $plainHelp = preg_replace('/\033\[[0-9;]*m/', '', $helpOutput) ?? $helpOutput;

        $this->assertNotContains('-h, --help', $plainHelp);
        $this->assertContains('Custom short help description', $plainHelp);
        $this->assertContains('--help', $plainHelp);
    }

    public function testVerboseSayOutput(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'go',
            description: 'Go',
            type: OptionType::Flag,
            handler: function ($value, CLIRunner $runner): void {
                $runner->say('verbose-only-message');
            }
        );

        [, $quietOutput] = $this->runCli($cli, ['--go']);
        $this->assertNotContains('verbose-only-message', $quietOutput);

        [$result, $verboseOutput] = $this->runCli($cli, ['--go', '--verbose']);
        $this->assertTrue($result);
        $this->assertContains('verbose-only-message', $verboseOutput);
    }

    public function testHelpGroupOrder(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(option: 'alpha', description: 'Alpha', group: 'First');
        $cli->register(option: 'beta', description: 'Beta', group: 'Second');
        $cli->setHelpGroupOrder([
            'Second' => 'Second group description',
            'First' => null,
        ]);

        ob_start();
        $cli->showHelp();
        $output = ob_get_clean();

        $secondPos = strpos($output, 'Second:');
        $firstPos = strpos($output, 'First:');
        $this->assertTrue(is_int($secondPos) && is_int($firstPos) && $secondPos < $firstPos);
        $this->assertContains('Second group description', $output);
    }

    public function testOptionalValueHandlerRunsWithDefaultWhenPassedWithoutValue(): void
    {
        $cli = new CLIRunner('Test');
        $log = [];
        $cli->register(
            option: 'log',
            short: 'l',
            description: 'Log level',
            type: OptionType::WithOptionalValue,
            default: 'info',
            handler: function ($value) use (&$log): void {
                $log[] = $value;
            }
        );

        $this->runCli($cli, ['--log']);
        $this->runCli($cli, ['--log=debug']);

        $this->assertSame(['info', 'debug'], $log);
    }

    public function testParsePopulatesStateWithoutExecutingHandlersOrOutput(): void
    {
        $cli = new CLIRunner('Test');
        $called = false;
        $cli->register(
            option: 'make',
            description: 'Make',
            type: OptionType::Flag,
            handler: function () use (&$called): void {
                $called = true;
            }
        );
        $cli->register(
            option: 'config',
            description: 'Config',
            type: OptionType::WithValue,
            default: 'default.ini'
        );

        ob_start();
        $result = $cli->parse(['script', '--make', '--verbose']);
        $output = ob_get_clean();

        $this->assertFalse($called);
        $this->assertSame('', $output);
        $this->assertSame(['make' => true, 'config' => 'default.ini'], $result['values']);
        $this->assertSame(['make' => true], $result['provided']);
        $this->assertFalse($result['help']);
        $this->assertTrue($result['verbose']);
        $this->assertTrue($cli->has('make'));
        $this->assertFalse($cli->has('config'));
        $this->assertSame('default.ini', $cli->get('config'));
        $this->assertTrue($cli->isVerbose());
    }

    public function testParseHelpDoesNotPrintHelp(): void
    {
        $cli = new CLIRunner('Test');

        ob_start();
        $result = $cli->parse(['script', '--help']);
        $output = ob_get_clean();

        $this->assertTrue($result['help']);
        $this->assertSame('', $output);
    }

    public function testParseThrowsMissingRequiredOptionWithoutExit(): void
    {
        $cli = new CLIRunner('Test');
        $cli->register(
            option: 'req',
            short: 'r',
            description: 'Required',
            type: OptionType::WithValue,
            required: true
        );

        ob_start();
        $this->assertThrows(
            MissingRequiredOptionException::class,
            fn() => $cli->parse(['script']),
            'Missing required value for option --req (-r)'
        );
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }

    public function testDispatchExecutesHandlersAfterParse(): void
    {
        $cli = new CLIRunner('Test');
        $log = [];
        $cli->register(
            option: 'make',
            description: 'Make',
            type: OptionType::Flag,
            handler: function () use (&$log): void {
                $log[] = 'handler';
            }
        );

        $cli->parse(['script', '--make']);
        $this->assertSame([], $log);

        $cli->dispatch();
        $this->assertSame(['handler'], $log);
    }

    public function testRunAcceptsExplicitArgv(): void
    {
        $cli = new CLIRunner('Test');
        $called = false;
        $cli->register(
            option: 'make',
            description: 'Make',
            type: OptionType::Flag,
            handler: function () use (&$called): void {
                $called = true;
            }
        );

        ob_start();
        $result = $cli->run(['script', '--make']);
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertTrue($called);
        $this->assertSame('', $output);
    }

    public function testExitCodesAndErrorOutput(): void
    {
        $fixture = __DIR__ . '/fixtures/exit_fixture.php';

        $missing = $this->runPhpScript($fixture);
        $this->assertSame(2, $missing['code']);
        $this->assertContains('Missing required value for option --req (-r)', $missing['stdout']);
        $this->assertContains('Use --help for available options', $missing['stdout']);

        $missingValue = $this->runPhpScript($fixture, ['-r']);
        $this->assertSame(2, $missingValue['code']);
        $this->assertContains(
            'value for option --req (-r) REQUIRED, default value is not set',
            $missingValue['stdout']
        );

        $help = $this->runPhpScript($fixture, ['--help']);
        $this->assertSame(0, $help['code']);
        $this->assertContains('Available options:', $help['stdout']);

        $ok = $this->runPhpScript($fixture, ['--req=value']);
        $this->assertSame(0, $ok['code']);
    }

    /**
     * @return array{0: bool, 1: string}
     */
    private function runCli(CLIRunner $cli, array $args): array
    {
        $hadArgv = array_key_exists('argv', $GLOBALS);
        $oldArgv = $GLOBALS['argv'] ?? null;
        $GLOBALS['argv'] = array_merge(['script'], $args);

        ob_start();
        try {
            $result = $cli->run();
            $output = ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            if ($hadArgv) {
                $GLOBALS['argv'] = $oldArgv;
            } else {
                unset($GLOBALS['argv']);
            }
            throw $e;
        }

        if ($hadArgv) {
            $GLOBALS['argv'] = $oldArgv;
        } else {
            unset($GLOBALS['argv']);
        }

        return [$result, $output];
    }
}

final class InjectedService
{
    public function __construct(private string $prefix)
    {
    }

    public function handle(mixed $value, CLIRunner $runner): void
    {
        echo "{$this->prefix}:handled";
    }
}

final class SimpleService
{
    public function handle(mixed $value, CLIRunner $runner): void
    {
        echo 'simple:handled';
    }
}

final class NeedsArgService
{
    public function __construct(private string $required)
    {
    }

    public function handle(mixed $value, CLIRunner $runner): void
    {
        echo 'never';
    }
}

final class StaticService
{
    public static function handle(mixed $value, CLIRunner $runner): void
    {
        echo 'static:handled';
    }
}
