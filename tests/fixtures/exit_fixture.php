<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Arris\Toolkit\CLI\OptionType;
use Arris\Toolkit\CLIRunner;

$cli = new CLIRunner('Exit fixture');
$cli->register(
    option: 'req',
    short: 'r',
    description: 'Required option',
    type: OptionType::WithValue,
    required: true,
);
$cli->run();
