<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Arris\Toolkit\CLI\Option;
use Arris\Toolkit\CLI\OptionType;
use Arris\Toolkit\CLI\ParserNative;

$parser = new ParserNative();
$parser->add(new Option('config', 'c', '', OptionType::WithValue, null));
$parser->add(new Option('delete', 'd', '', OptionType::WithValue, 'default-delete'));
$parser->add(new Option('flag', 'f', '', OptionType::Flag, null));

echo json_encode($parser->parse($argv), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
