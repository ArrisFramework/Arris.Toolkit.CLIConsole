<?php

namespace Arris\Toolkit\CLI;

use Arris\Toolkit\CLI\Exceptions\MissingRequiredOptionException;
use RuntimeException;

/**
 * Парсер CLI-опций на основе getopt() (legacy)
 */
final class ParserNative
{
    /** @var array<string, Option> */
    private array $options = [];

    public function add(Option $option): self
    {
        if (isset($this->options[$option->name])) {
            throw new RuntimeException("Option '{$option->name}' already registered");
        }

        if ($option->name === 'verbose' || $option->short === 'v') {
            throw new RuntimeException(
                "Option name 'verbose' or short 'v' is reserved for built-in verbose mode"
            );
        }

        if ($option->short !== null) {
            if (strlen($option->short) !== 1) {
                throw new RuntimeException("Short option '{$option->short}' must be a single character");
            }
            foreach ($this->options as $existing) {
                if ($existing->short === $option->short) {
                    throw new RuntimeException(
                        "Short option '-{$option->short}' already registered for option '{$existing->name}'"
                    );
                }
            }
        }

        $this->options[$option->name] = $option;
        return $this;
    }

    /**
     * @return array{values: array<string, mixed>, provided: array<string, bool>, help: bool, verbose: bool}
     * @throws MissingRequiredOptionException
     */
    public function parse(array $argv): array
    {
        $helpLongOverridden = isset($this->options['help']);
        $helpShortOverridden = false;
        foreach ($this->options as $option) {
            if ($option->short === 'h') {
                $helpShortOverridden = true;
                break;
            }
        }

        $short = 'v' . ($helpShortOverridden ? '' : 'h');
        $long = ['verbose'];
        if (!$helpLongOverridden) {
            $long[] = 'help';
        }

        foreach ($this->options as $option) {
            $short .= $option->getShortPattern();
            $long[] = $option->getLongPattern();
        }

        $this->detectMissingValueOnGetoptFailure($argv);

        $parsed = @getopt($short, $long);

        if ($parsed === false) {
            throw new RuntimeException('Failed to parse CLI options');
        }

        $help = (!$helpLongOverridden && array_key_exists('help', $parsed))
            || (!$helpShortOverridden && array_key_exists('h', $parsed));
        $verbose = array_key_exists('v', $parsed) || array_key_exists('verbose', $parsed);

        $values = [];
        $provided = [];
        foreach ($this->options as $name => $option) {
            if (array_key_exists($name, $parsed)) {
                $provided[$name] = true;
                if ($option->isFlag()) {
                    $values[$name] = true;
                } else {
                    $rawValue = $parsed[$name];
                    if ($rawValue === false) {
                        if ($option->default !== null) {
                            $values[$name] = $option->default;
                            continue;
                        }
                        if ($option->type === OptionType::WithOptionalValue) {
                            $values[$name] = null;
                            continue;
                        }
                        $shortLabel = $option->short ? " (-{$option->short})" : '';
                        throw new MissingRequiredOptionException(
                            $option->name,
                            $option->short,
                            "value for option --{$option->name}{$shortLabel} REQUIRED, default value is not set"
                        );
                    }
                    if ($rawValue === '') {
                        if ($option->default !== null) {
                            $values[$name] = $option->default;
                            continue;
                        }
                        if ($option->type === OptionType::WithOptionalValue) {
                            $values[$name] = null;
                            continue;
                        }
                        $shortLabel = $option->short ? " (-{$option->short})" : '';
                        throw new MissingRequiredOptionException(
                            $option->name,
                            $option->short,
                            "value for option --{$option->name}{$shortLabel} REQUIRED, default value is not set"
                        );
                    }
                    $values[$name] = $rawValue;
                }
            } elseif ($option->short !== null && array_key_exists($option->short, $parsed)) {
                $provided[$name] = true;
                if ($option->isFlag()) {
                    $values[$name] = true;
                } else {
                    $rawValue = $parsed[$option->short];
                    if ($rawValue === false) {
                        if ($option->default !== null) {
                            $values[$name] = $option->default;
                            continue;
                        }
                        if ($option->type === OptionType::WithOptionalValue) {
                            $values[$name] = null;
                            continue;
                        }
                        $shortLabel = $option->short ? " (-{$option->short})" : '';
                        throw new MissingRequiredOptionException(
                            $option->name,
                            $option->short,
                            "value for option --{$option->name}{$shortLabel} REQUIRED, default value is not set"
                        );
                    }
                    if ($rawValue === '') {
                        if ($option->default !== null) {
                            $values[$name] = $option->default;
                            continue;
                        }
                        if ($option->type === OptionType::WithOptionalValue) {
                            $values[$name] = null;
                            continue;
                        }
                        $shortLabel = $option->short ? " (-{$option->short})" : '';
                        throw new MissingRequiredOptionException(
                            $option->name,
                            $option->short,
                            "value for option --{$option->name}{$shortLabel} REQUIRED, default value is not set"
                        );
                    }
                    $values[$name] = $rawValue;
                }
            } elseif ($option->default !== null) {
                $values[$name] = $option->default;
            }
        }

        if (!$help) {
            foreach ($this->options as $option) {
                if ($option->required && !array_key_exists($option->name, $values)) {
                    throw new MissingRequiredOptionException($option->name, $option->short);
                }
            }
        }

        return [
            'values' => $values,
            'provided' => $provided,
            'help' => $help,
            'verbose' => $verbose,
        ];
    }

    private function detectMissingValueOnGetoptFailure(array $argv): void
    {
        if (count($argv) === 0) {
            return;
        }

        foreach ($this->options as $option) {
            if ($option->isFlag() || $option->type === OptionType::WithOptionalValue) {
                continue;
            }

            $longName = '--' . $option->name;
            $shortName = $option->short !== null ? '-' . $option->short : null;

            foreach ($argv as $index => $arg) {
                if (!is_string($arg)) {
                    continue;
                }
                if ($arg === $longName || ($shortName !== null && $arg === $shortName)) {
                    if ($option->default !== null) {
                        continue;
                    }
                    $nextArg = $argv[$index + 1] ?? null;
                    if (is_string($nextArg) && $nextArg !== '' && !str_starts_with($nextArg, '-')) {
                        continue;
                    }
                    $shortLabel = $option->short ? " (-{$option->short})" : '';
                    throw new MissingRequiredOptionException(
                        $option->name,
                        $option->short,
                        "value for option --{$option->name}{$shortLabel} REQUIRED, default value is not set"
                    );
                }
                if (str_starts_with($arg, $longName . '=')) {
                    $value = substr($arg, strlen($longName) + 1);
                    if ($value === '' && $option->default !== null) {
                        continue;
                    }
                    if ($value === '' && $option->default === null) {
                        $shortLabel = $option->short ? " (-{$option->short})" : '';
                        throw new MissingRequiredOptionException(
                            $option->name,
                            $option->short,
                            "value for option --{$option->name}{$shortLabel} REQUIRED, default value is not set"
                        );
                    }
                }
            }
        }
    }

    /** @return array<string, Option> */
    public function getOptions(): array
    {
        return $this->options;
    }
}
