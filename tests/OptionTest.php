<?php

declare(strict_types=1);

namespace Arris\Toolkit\Tests;

use Arris\Toolkit\CLI\Option;
use Arris\Toolkit\CLI\OptionType;

final class OptionTest extends TestCase
{
    public function testFlagOptionPatterns(): void
    {
        $option = new Option('verbose-test', 'x', 'Description', OptionType::Flag, null);

        $this->assertTrue($option->isFlag());
        $this->assertSame('verbose-test', $option->getLongPattern());
        $this->assertSame('x', $option->getShortPattern());
        $this->assertFalse($option->required);
        $this->assertSame([], $option->before);
        $this->assertSame([], $option->after);
    }

    public function testValueOptionPatterns(): void
    {
        $option = new Option('config', 'c', 'Config', OptionType::WithValue, null);

        $this->assertFalse($option->isFlag());
        $this->assertSame('config:', $option->getLongPattern());
        $this->assertSame('c:', $option->getShortPattern());
    }

    public function testOptionalValueOptionPatterns(): void
    {
        $option = new Option('log', 'l', 'Log', OptionType::WithOptionalValue, null);

        $this->assertFalse($option->isFlag());
        $this->assertSame('log::', $option->getLongPattern());
        $this->assertSame('l::', $option->getShortPattern());
    }

    public function testEmptyShortIsNormalizedToNull(): void
    {
        $option = new Option('name', '', 'Description', OptionType::Flag, null);

        $this->assertNull($option->short);
        $this->assertSame('', $option->getShortPattern());
    }

    public function testExplicitRequiredIsPreserved(): void
    {
        $option = new Option('name', null, '', OptionType::WithValue, null, true);

        $this->assertTrue($option->required);
    }
}
