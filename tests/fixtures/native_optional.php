<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Arris\Toolkit\CLI\Option;
use Arris\Toolkit\CLI\OptionType;
use Arris\Toolkit\CLI\ParserNative;

$parser = new ParserNative();
$parser->add(new Option('log', 'l', '', OptionType::WithOptionalValue, 'info'));
$parser->add(new Option('bare', 'b', '', OptionType::WithOptionalValue, null));

echo json_encode($parser->parse($argv), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
