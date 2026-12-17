<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Arris\Toolkit\CLI\Exceptions\MissingRequiredOptionException;
use Arris\Toolkit\CLI\Option;
use Arris\Toolkit\CLI\OptionType;
use Arris\Toolkit\CLI\ParserNative;

$parser = new ParserNative();
$parser->add(new Option('config', 'c', '', OptionType::WithValue, null));

try {
    $parser->parse($argv);
    echo 'NO_ERROR';
} catch (MissingRequiredOptionException $e) {
    echo $e->getMessage();
}
