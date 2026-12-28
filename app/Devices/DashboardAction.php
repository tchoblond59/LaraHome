<?php

namespace App\Devices;

use App\Plugin;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LaraHome\Contracts\Actions\SupportsPreview;
use LaraHome\Contracts\Data\ActionDefinition;
use LaraHome\Contracts\Data\CommandResult;
use LaraHome\Contracts\Enums\CommandStatus;

/** A plugin supplies separate callbacks for local preview and live execution. */
final readonly class DashboardAction implements SupportsPreview
{
    public function __construct(
        private string $package,
        private ActionDefinition $definition,
        private Closure $simulate,
        private Closure $run,
        private array $choices = [],
    ) {}

    public function definition(): ActionDefinition
    {
        return $this->definition;
    }

    private function validate(array $parameters): void
    {
        $this->definition->validate($parameters);
        foreach ($this->choices as $key => $allowed) {
            if (! in_array($parameters[$key] ?? null, $allowed, true)) {
                throw ValidationException::withMessages([$key => 'Valeur non autorisée.']);
            }
        }
    }

    public function preview(array $parameters = []): array
    {
        $this->validate($parameters);

        return ($this->simulate)($parameters);
    }

    public function execute(array $parameters = []): CommandResult
    {
        $this->validate($parameters);
        abort_if(config('plugins.preview') || ! Plugin::isEnabled($this->package), 403);
        $status = ($this->run)($parameters);

        return new CommandResult((string) Str::uuid(), $status ?? CommandStatus::Sent);
    }
}
