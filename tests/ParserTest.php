<?php

declare(strict_types=1);

namespace Arris\Toolkit\Tests;

use Arris\Toolkit\CLI\Exceptions\MissingRequiredOptionException;
use Arris\Toolkit\CLI\Option;
use Arris\Toolkit\CLI\OptionType;
use Arris\Toolkit\CLI\Parser;
use RuntimeException;

final class ParserTest extends TestCase
{
    public function testAddRejectsDuplicateLongName(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', null, '', OptionType::Flag, null));

        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('config', 'c', '', OptionType::Flag, null)),
            "Option 'config' already registered"
        );
    }

    public function testAddRejectsDuplicateShort(): void
    {
        $parser = new Parser();
        $parser->add(new Option('one', 'c', '', OptionType::Flag, null));

        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('two', 'c', '', OptionType::Flag, null)),
            "Short option '-c' already registered for option 'one'"
        );
    }

    public function testAddRejectsMultiCharShort(): void
    {
        $parser = new Parser();

        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->add(new Option('one', 'cc', '', OptionType::Flag, null)),
            'must be a single character'
        );
    }

    public function testAddRejectsReservedVerboseNameAndShort(): void
    {
        $parser = new Parser();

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
        $parser = new Parser();
        $parser->add(new Option('help', 'h', '', OptionType::Flag, null));

        $this->assertCount(1, $parser->getOptions());
    }

    public function testParseLongFlag(): void
    {
        $parser = new Parser();
        $parser->add(new Option('flag', null, '', OptionType::Flag, null));

        $result = $parser->parse(['script', '--flag']);

        $this->assertSame([
            'values' => ['flag' => true],
            'provided' => ['flag' => true],
            'help' => false,
            'verbose' => false,
        ], $result);
    }

    public function testParseLongValue(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', 'c', '', OptionType::WithValue, null));

        $result = $parser->parse(['script', '--config=file.ini']);

        $this->assertSame(
            ['values' => ['config' => 'file.ini'], 'provided' => ['config' => true], 'help' => false, 'verbose' => false],
            $result
        );
    }

    public function testParseLongValueMissingThrowsCustomMessage(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', 'c', '', OptionType::WithValue, null));

        $e = $this->assertThrows(
            MissingRequiredOptionException::class,
            fn() => $parser->parse(['script', '--config']),
            'value for option --config (-c) REQUIRED, default value is not set'
        );
        $this->assertSame('config', $e->optionName);
        $this->assertSame('c', $e->shortName);

        $this->assertThrows(
            MissingRequiredOptionException::class,
            fn() => $parser->parse(['script', '--config=']),
            'value for option --config (-c) REQUIRED, default value is not set'
        );
    }

    public function testParseLongValueEmptyWithDefault(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', null, '', OptionType::WithValue, 'default.ini'));

        $result = $parser->parse(['script', '--config=']);

        $this->assertSame('default.ini', $result['values']['config']);
        $this->assertSame(['config' => true], $result['provided']);
    }

    public function testParseLongExplicitEmptyQuotes(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', null, '', OptionType::WithValue, null));

        $result = $parser->parse(['script', '--config=""']);

        $this->assertSame('', $result['values']['config']);
        $this->assertSame(['config' => true], $result['provided']);
    }

    public function testParseShortValue(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', 'c', '', OptionType::WithValue, null));

        $result = $parser->parse(['script', '-c', 'file.ini']);

        $this->assertSame('file.ini', $result['values']['config']);
        $this->assertSame(['config' => true], $result['provided']);
    }

    public function testParseShortValueMissingWithAndWithoutDefault(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', 'c', '', OptionType::WithValue, null));

        $this->assertThrows(
            MissingRequiredOptionException::class,
            fn() => $parser->parse(['script', '-c']),
            'value for option --config (-c) REQUIRED, default value is not set'
        );

        $parserWithDefault = new Parser();
        $parserWithDefault->add(new Option('config', 'c', '', OptionType::WithValue, 'default.ini'));
        $result = $parserWithDefault->parse(['script', '-c']);

        $this->assertSame('default.ini', $result['values']['config']);
        $this->assertSame(['config' => true], $result['provided']);
    }

    public function testParseCombinedShortFlags(): void
    {
        $parser = new Parser();
        $parser->add(new Option('alpha', 'a', '', OptionType::Flag, null));
        $parser->add(new Option('beta', 'b', '', OptionType::Flag, null));

        $result = $parser->parse(['script', '-ab']);

        $this->assertSame(['alpha' => true, 'beta' => true], $result['values']);
        $this->assertSame(['alpha' => true, 'beta' => true], $result['provided']);
    }

    public function testParseCombinedNonFlagThrows(): void
    {
        $parser = new Parser();
        $parser->add(new Option('alpha', 'a', '', OptionType::Flag, null));
        $parser->add(new Option('config', 'c', '', OptionType::WithValue, null));

        $this->assertThrows(
            RuntimeException::class,
            fn() => $parser->parse(['script', '-ac']),
            "Option '-c' cannot be combined"
        );
    }

    public function testUnknownOptionsAndPositionalsAreIgnored(): void
    {
        $parser = new Parser();
        $parser->add(new Option('flag', 'f', '', OptionType::Flag, null));

        $result = $parser->parse(['script', '--unknown=1', '-z', 'positional', '-']);

        $this->assertSame(['values' => [], 'provided' => [], 'help' => false, 'verbose' => false], $result);
    }

    public function testDefaultsAreInValuesButNotProvided(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', null, '', OptionType::WithValue, 'default.ini'));

        $result = $parser->parse(['script']);

        $this->assertSame(['config' => 'default.ini'], $result['values']);
        $this->assertSame([], $result['provided']);
    }

    public function testRequiredMissingThrows(): void
    {
        $parser = new Parser();
        $parser->add(new Option('req', 'r', '', OptionType::WithValue, null, true));

        $e = $this->assertThrows(
            MissingRequiredOptionException::class,
            fn() => $parser->parse(['script']),
            'Missing required value for option --req (-r)'
        );
        $this->assertSame('req', $e->optionName);
    }

    public function testRequiredPresentPasses(): void
    {
        $parser = new Parser();
        $parser->add(new Option('req', 'r', '', OptionType::WithValue, null, true));

        $result = $parser->parse(['script', '-r', 'value']);

        $this->assertSame('value', $result['values']['req']);
        $this->assertSame(['req' => true], $result['provided']);
    }

    public function testBuiltInHelpAndVerbose(): void
    {
        $parser = new Parser();
        $parser->add(new Option('flag', 'f', '', OptionType::Flag, null));

        $helpShort = $parser->parse(['script', '-h']);
        $helpLong = $parser->parse(['script', '--help']);
        $verboseShort = $parser->parse(['script', '-v']);
        $verboseLong = $parser->parse(['script', '--verbose']);

        $this->assertTrue($helpShort['help']);
        $this->assertTrue($helpLong['help']);
        $this->assertTrue($verboseShort['verbose']);
        $this->assertTrue($verboseLong['verbose']);
        $this->assertSame([], $verboseShort['values']);
        $this->assertSame([], $verboseShort['provided']);
    }

    public function testHelpOverrideLong(): void
    {
        $parser = new Parser();
        $parser->add(new Option('help', null, 'Custom help', OptionType::Flag, null));

        $custom = $parser->parse(['script', '--help']);
        $builtin = $parser->parse(['script', '-h']);

        $this->assertFalse($custom['help']);
        $this->assertSame(['help' => true], $custom['values']);
        $this->assertSame(['help' => true], $custom['provided']);
        $this->assertTrue($builtin['help']);
        $this->assertSame([], $builtin['values']);
    }

    public function testHelpOverrideShort(): void
    {
        $parser = new Parser();
        $parser->add(new Option('custom', 'h', 'Custom help', OptionType::Flag, null));

        $custom = $parser->parse(['script', '-h']);
        $builtin = $parser->parse(['script', '--help']);

        $this->assertFalse($custom['help']);
        $this->assertSame(['custom' => true], $custom['values']);
        $this->assertSame(['custom' => true], $custom['provided']);
        $this->assertTrue($builtin['help']);
        $this->assertSame([], $builtin['values']);
    }

    public function testDoubleDashStopsOptionParsing(): void
    {
        $parser = new Parser();
        $parser->add(new Option('flag', 'f', '', OptionType::Flag, null));

        $result = $parser->parse(['script', '--', '--flag', '-v']);

        $this->assertSame([], $result['values']);
        $this->assertSame([], $result['provided']);
        $this->assertFalse($result['verbose']);
    }

    public function testOptionalValueWithEquals(): void
    {
        $parser = new Parser();
        $parser->add(new Option('log', 'l', '', OptionType::WithOptionalValue, 'info'));

        $result = $parser->parse(['script', '--log=debug']);

        $this->assertSame('debug', $result['values']['log']);
        $this->assertSame(['log' => true], $result['provided']);
    }

    public function testOptionalValueWithoutValueUsesDefault(): void
    {
        foreach ([['--log'], ['--log='], ['-l']] as $args) {
            $parser = new Parser();
            $parser->add(new Option('log', 'l', '', OptionType::WithOptionalValue, 'info'));

            $result = $parser->parse(array_merge(['script'], $args));

            $this->assertSame('info', $result['values']['log']);
            $this->assertSame(['log' => true], $result['provided']);
        }
    }

    public function testOptionalValueWithoutDefaultUsesNull(): void
    {
        foreach ([['--log'], ['--log='], ['-l']] as $args) {
            $parser = new Parser();
            $parser->add(new Option('log', 'l', '', OptionType::WithOptionalValue, null));

            $result = $parser->parse(array_merge(['script'], $args));

            $this->assertTrue(array_key_exists('log', $result['values']));
            $this->assertNull($result['values']['log']);
            $this->assertSame(['log' => true], $result['provided']);
        }
    }

    public function testWithValueLongWithoutEqualsAndDefault(): void
    {
        $parser = new Parser();
        $parser->add(new Option('config', 'c', '', OptionType::WithValue, 'default.ini'));

        $result = $parser->parse(['script', '--config']);

        $this->assertSame('default.ini', $result['values']['config']);
        $this->assertSame(['config' => true], $result['provided']);
    }
}
