<?php

namespace Arris\Toolkit\CLI;

use Arris\Toolkit\CLIRunner;
use Closure;

final class OptionBuilder
{
    public function __construct(
        private CLIRunner $runner,
        private Option $option
    ) {
    }

    public function before(Closure|array $callback): self
    {
        $this->option->before[] = $callback;
        return $this;
    }

    public function handler(Closure|array|null $callback): self
    {
        $this->option->handler = $callback;
        return $this;
    }

    public function after(Closure|array $callback): self
    {
        $this->option->after[] = $callback;
        return $this;
    }
}
