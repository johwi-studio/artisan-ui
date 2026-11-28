<?php

namespace JohwiStudio\ArtisanUi;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Str;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

class CommandRegistry
{
    /**
     * Options every Symfony command inherits from the application. They are
     * not useful in the UI, so they are hidden from the forms.
     */
    public const GLOBAL_OPTIONS = ['help', 'quiet', 'verbose', 'version', 'ansi', 'no-ansi', 'no-interaction', 'env', 'silent'];

    /** @var array<string, Command>|null */
    protected ?array $commands = null;

    public function __construct(protected Kernel $kernel)
    {
    }

    /**
     * All runnable commands, keyed by name and sorted alphabetically.
     *
     * @return array<string, Command>
     */
    public function commands(): array
    {
        if ($this->commands !== null) {
            return $this->commands;
        }

        $commands = [];

        foreach ($this->kernel->all() as $name => $command) {
            if ($command->isHidden() || $command->getName() !== $name || ! $this->isAllowed($name)) {
                continue; // skip hidden commands, aliases and filtered commands
            }

            $commands[$name] = $command;
        }

        ksort($commands);

        return $this->commands = $commands;
    }

    public function find(?string $name): ?Command
    {
        if ($name === null || ! $this->isAllowed($name)) {
            return null; // re-check filters in case config changed after the list was cached
        }

        return $this->commands()[$name] ?? null;
    }

    public function isAllowed(string $name): bool
    {
        $only = (array) config('artisan-ui.commands.only', []);

        if ($only !== [] && ! Str::is($only, $name)) {
            return false;
        }

        return ! Str::is((array) config('artisan-ui.commands.exclude', []), $name);
    }

    public function isDangerous(string $name): bool
    {
        return Str::is((array) config('artisan-ui.commands.dangerous', []), $name);
    }

    public function groupFor(string $name): string
    {
        foreach ((array) config('artisan-ui.groups', []) as $group => $patterns) {
            if (Str::is((array) $patterns, $name)) {
                return $group;
            }
        }

        if (config('artisan-ui.fallback_to_namespace', true) && str_contains($name, ':')) {
            return Str::ucfirst(Str::before($name, ':'));
        }

        return config('artisan-ui.fallback_group', 'Other');
    }

    /**
     * Commands grouped by purpose, in the order the groups are configured.
     *
     * @return array<int, array{name: string, commands: array<int, array<string, mixed>>}>
     */
    public function grouped(): array
    {
        $groups = array_fill_keys(array_keys((array) config('artisan-ui.groups', [])), []);

        foreach ($this->commands() as $name => $command) {
            $groups[$this->groupFor($name)][] = $this->describe($command);
        }

        $result = [];
        $fallback = config('artisan-ui.fallback_group', 'Other');
        $tail = null;

        foreach ($groups as $group => $commands) {
            if ($commands === []) {
                continue;
            }

            $entry = ['name' => (string) $group, 'commands' => $commands];

            $group === $fallback ? $tail = $entry : $result[] = $entry;
        }

        if ($tail) {
            $result[] = $tail; // keep "Other" at the bottom
        }

        return $result;
    }

    /**
     * A JSON-friendly description of a command and its inputs.
     *
     * @return array<string, mixed>
     */
    public function describe(Command $command): array
    {
        $definition = $command->getDefinition();

        $arguments = array_map(fn (InputArgument $argument) => [
            'name' => $argument->getName(),
            'description' => $argument->getDescription(),
            'required' => $argument->isRequired(),
            'array' => $argument->isArray(),
            'default' => $this->normalizeDefault($argument->getDefault()),
        ], array_values($definition->getArguments()));

        $options = [];
        foreach ($definition->getOptions() as $option) {
            if (in_array($option->getName(), self::GLOBAL_OPTIONS, true)) {
                continue;
            }

            $options[] = [
                'name' => $option->getName(),
                'shortcut' => $option->getShortcut(),
                'description' => $option->getDescription(),
                'accepts_value' => $option->acceptValue(),
                'value_required' => $option->isValueRequired(),
                'array' => $option->isArray(),
                'default' => $option->acceptValue() ? $this->normalizeDefault($option->getDefault()) : null,
            ];
        }

        return [
            'name' => $command->getName(),
            'description' => $command->getDescription(),
            'help' => $command->getHelp() !== $command->getDescription() ? $command->getHelp() : '',
            'aliases' => $command->getAliases(),
            'dangerous' => $this->isDangerous($command->getName()),
            'arguments' => $arguments,
            'options' => $options,
        ];
    }

    /**
     * Turn submitted form values into parameters for Artisan::call().
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function buildParameters(Command $command, array $arguments, array $options): array
    {
        $definition = $command->getDefinition();
        $parameters = [];

        foreach ($definition->getArguments() as $name => $argument) {
            $value = $arguments[$name] ?? null;

            if ($argument->isArray()) {
                $value = $this->splitList($value);
                if ($value !== []) {
                    $parameters[$name] = $value;
                }
            } elseif (is_scalar($value) && trim((string) $value) !== '') {
                $parameters[$name] = trim((string) $value);
            }
        }

        foreach ($definition->getOptions() as $name => $option) {
            if (in_array($name, self::GLOBAL_OPTIONS, true) || ! array_key_exists($name, $options)) {
                continue;
            }

            $value = $options[$name];

            if (! $option->acceptValue()) {
                if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                    $parameters['--'.$name] = true;
                }
            } elseif ($option->isArray()) {
                $value = $this->splitList($value);
                if ($value !== []) {
                    $parameters['--'.$name] = $value;
                }
            } elseif (is_scalar($value) && trim((string) $value) !== '') {
                $parameters['--'.$name] = trim((string) $value);
            }
        }

        // Never let a command wait for keyboard input inside a web request.
        $parameters['--no-interaction'] = true;

        return $parameters;
    }

    /**
     * @return array<int, string>
     */
    protected function splitList(mixed $value): array
    {
        if (is_array($value)) {
            $items = $value;
        } elseif (is_scalar($value)) {
            $items = preg_split('/\R/', (string) $value) ?: []; // one value per line
        } else {
            return [];
        }

        return array_values(array_filter(array_map(fn ($item) => trim((string) $item), $items), fn ($item) => $item !== ''));
    }

    protected function normalizeDefault(mixed $default): mixed
    {
        if (is_array($default)) {
            return implode(', ', array_map('strval', $default));
        }

        return is_bool($default) || $default === null ? null : $default;
    }
}
