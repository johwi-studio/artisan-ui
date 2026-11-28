<?php

namespace JohwiStudio\ArtisanUi\Http\Controllers;

use JohwiStudio\ArtisanUi\CommandRegistry;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

class ArtisanUiController extends Controller
{
    public function index(CommandRegistry $registry)
    {
        return view('artisan-ui::index', [
            'title' => config('artisan-ui.title', 'Artisan UI'),
            'groups' => $registry->grouped(),
            'runUrl' => route('artisan-ui.run'),
            'environment' => app()->environment(),
        ]);
    }

    public function run(Request $request, CommandRegistry $registry, Kernel $kernel): JsonResponse
    {
        $request->validate([
            'command' => ['required', 'string'],
            'arguments' => ['sometimes', 'array'],
            'options' => ['sometimes', 'array'],
            'confirmed' => ['sometimes', 'boolean'],
        ]);

        $command = $registry->find($request->input('command'));

        if (! $command) {
            return response()->json(['message' => 'This command does not exist or is not allowed.'], 404);
        }

        if ($registry->isDangerous($command->getName()) && ! $request->boolean('confirmed')) {
            return response()->json(['message' => 'This command is marked as dangerous and must be confirmed.'], 422);
        }

        $parameters = $registry->buildParameters(
            $command,
            (array) $request->input('arguments', []),
            (array) $request->input('options', []),
        );

        $timeLimit = config('artisan-ui.time_limit');
        if ($timeLimit !== null) {
            @set_time_limit((int) $timeLimit);
        }

        $output = new BufferedOutput(OutputInterface::VERBOSITY_NORMAL, true);
        $started = microtime(true);

        try {
            $exitCode = $kernel->call($command->getName(), $parameters, $output);
        } catch (Throwable $e) {
            $exitCode = 1;
            $output->writeln('<error>'.OutputFormatter::escape(get_class($e).': '.$e->getMessage()).'</error>');
        }

        $durationMs = (int) round((microtime(true) - $started) * 1000);

        if (config('artisan-ui.log.enabled', true)) {
            Log::channel(config('artisan-ui.log.channel'))->info('Artisan UI executed a command.', [
                'command' => $command->getName(),
                'parameters' => $this->redact($parameters),
                'exit_code' => $exitCode,
                'duration_ms' => $durationMs,
                'user_id' => $request->user()?->getAuthIdentifier(),
                'ip' => $request->ip(),
            ]);
        }

        return response()->json([
            'command' => $command->getName(),
            'exit_code' => $exitCode,
            'output' => $output->fetch(),
            'duration_ms' => $durationMs,
        ]);
    }

    /**
     * Hide values of sensitive parameters (keys, passwords, tokens) in the log.
     *
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    protected function redact(array $parameters): array
    {
        $patterns = (array) config('artisan-ui.log.redact', []);

        foreach ($parameters as $name => $value) {
            if ($value !== true && $patterns !== [] && Str::is($patterns, ltrim((string) $name, '-'))) {
                $parameters[$name] = '********';
            }
        }

        return $parameters;
    }
}
