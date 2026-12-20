<?php

declare(strict_types=1);

namespace Kalyx\Console\Commands;

use Kalyx\Console\Attribute\Command;
use Kalyx\Console\Attribute\Option;
use Kalyx\Console\Output;
use Kalyx\Core\Config\Config;

/**
 * Settings hold secrets, so this lists keys and types only. Read a value in code.
 */
#[Command('config', 'List the setting keys and their types (never their values)')]
final readonly class ConfigCommand
{
    public function __construct(private Config $config)
    {
    }

    public function __invoke(Output $output, #[Option('Print JSON for tools')] bool $json = false): void
    {
        $keys = self::flatten($this->config->all());

        if ($json) {
            $output->json(['schema' => AboutCommand::SCHEMA, 'config' => $keys]);

            return;
        }

        $rows = [];

        foreach ($keys as $key => $type) {
            $rows[] = [$key, $type];
        }

        $output->table(['Key', 'Type'], $rows);
    }

    /**
     * Dot-notation keys with the type of their value. Lists stay one key.
     *
     * @param array<mixed> $items
     * @return array<string, string>
     */
    private static function flatten(array $items, string $prefix = ''): array
    {
        $keys = [];

        foreach ($items as $key => $value) {
            $name = $prefix . $key;

            if (is_array($value) && $value !== [] && !array_is_list($value)) {
                $keys = [...$keys, ...self::flatten($value, $name . '.')];
                continue;
            }

            $keys[$name] = is_array($value) ? 'list' : get_debug_type($value);
        }

        ksort($keys);

        return $keys;
    }
}
