<?php

declare(strict_types=1);

namespace Arris\Toolkit\Tests;

use Arris\Toolkit\CLIConsole;
use Arris\Toolkit\CLIConsoleInterface;

final class CLIConsoleTest extends TestCase
{
    public function setUp(): void
    {
        CLIConsole::setOptions(CLIConsoleInterface::OPTION_DEFAULTS);
    }

    public function tearDown(): void
    {
        CLIConsole::setOptions(CLIConsoleInterface::OPTION_DEFAULTS);
    }

    public function testFontColorFormatting(): void
    {
        $this->assertSame("\033[0;31mred\033[0m", CLIConsole::format("<font color='red'>red</font>", false));
        $this->assertSame("\033[1;32mgreen\033[0m", CLIConsole::format('<font color="lgreen">green</font>', false));
    }

    public function testUnknownFontColorFallsBackToWhite(): void
    {
        $this->assertSame("\033[1;37mtext\033[0m", CLIConsole::format("<font color='unknown'>text</font>", false));
    }

    public function testStrongAndBrFormatting(): void
    {
        $this->assertSame("\033[1;37mbold\033[0m", CLIConsole::format('<strong>bold</strong>', false));
        $this->assertSame('a' . PHP_EOL . 'b', CLIConsole::format('a<br>b', false));
        $this->assertSame('a' . PHP_EOL . 'b', CLIConsole::format('a<br/>b', false));
    }

    public function testHrWithoutAttributesUsesHrLength(): void
    {
        CLIConsole::setOptions([
            'hr_length' => 5,
            'newline_before_hr' => false,
            'newline_after_hr' => false,
        ]);

        $this->assertSame("\033[1;37m-----\033[0m", CLIConsole::format('<hr>', false));
        $this->assertSame("\033[1;37m-----\033[0m", CLIConsole::format('<hr/>', false));
        $this->assertSame("\033[1;37m-----\033[0m", CLIConsole::format('<hr />', false));
    }

    public function testHrAttributesAndAttributeOrder(): void
    {
        CLIConsole::setOptions([
            'hr_length' => 10,
            'newline_before_hr' => false,
            'newline_after_hr' => false,
        ]);

        $this->assertSame("\033[0;31m---\033[0m", CLIConsole::format('<hr color="red" width="3">', false));
        $this->assertSame("\033[0;36m---\033[0m", CLIConsole::format("<hr width='3' color='cyan'>", false));
        $this->assertSame("\033[0;32m----\033[0m", CLIConsole::format('<hr color="green" width="4" data-x="1">', false));
    }

    public function testHrNewlineOptions(): void
    {
        CLIConsole::setOptions([
            'hr_length' => 2,
            'newline_before_hr' => true,
            'newline_after_hr' => true,
        ]);

        $this->assertSame(
            PHP_EOL . "\033[1;37m--\033[0m" . PHP_EOL,
            CLIConsole::format('<hr>', false)
        );
    }

    public function testBreakLineOption(): void
    {
        $this->assertSame("line\n", CLIConsole::format('line', true));
        $this->assertSame('line', CLIConsole::format('line', false));
    }

    public function testStripTagsOption(): void
    {
        CLIConsole::setOption('strip_tags', true);

        $this->assertSame('text', CLIConsole::format('<b>text</b>', false));
    }

    public function testDecodeEntitiesOption(): void
    {
        CLIConsole::setOption('decode_entities', true);

        $this->assertSame('&', CLIConsole::format('&amp;', false));
    }

    public function testGetMessageInCli(): void
    {
        $this->assertSame(CLIConsole::format('abc', false), CLIConsole::get_message('abc', false));
    }

    public function testSaySupportsSprintfArray(): void
    {
        ob_start();
        CLIConsole::say(['Hello %s', 'world'], false);
        $output = ob_get_clean();

        $this->assertSame('Hello world', $output);
    }
}
