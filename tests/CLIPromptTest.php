<?php

declare(strict_types=1);

namespace Arris\Toolkit\Tests;

use Arris\Toolkit\CLIPrompt;
use Arris\Toolkit\CLIPromptInterface;


final class CLIPromptTest extends TestCase
{
    public function testImplementsInterface(): void
    {
        $reflection = new \ReflectionClass(CLIPrompt::class);

        $this->assertTrue($reflection->implementsInterface(CLIPromptInterface::class));
    }

    public function testReadlineRejectsNonStrictPatternWithoutDelimiters(): void
    {
        $this->assertFalse(CLIPrompt::readline('Prompt: ', 'invalid', true));
    }

    public function testReadlineRejectsInvalidRegex(): void
    {
        $this->assertFalse(CLIPrompt::readline('Prompt: ', '/[/', true));
    }
}
