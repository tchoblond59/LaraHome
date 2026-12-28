<?php

namespace App\Devices;

use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use LaraHome\Contracts\Actions\ActionInterface;
use LaraHome\Contracts\Actions\ProvidesActions;
use LaraHome\Contracts\Devices\DeviceInterface;
use LogicException;

final class DeviceActions
{
    /** @return array<string, ActionInterface> */
    public static function forDevice(DeviceInterface $device): array
    {
        $actions = [];
        if ($device instanceof ProvidesActions) {
            foreach ($device->actions() as $action) {
                $id = $action->definition()->id;
                if (isset($actions[$id])) {
                    throw new LogicException("Duplicate action: $id");
                }
                $actions[$id] = $action;
            }
        }

        return $actions;
    }

    public static function validated(DeviceInterface $device, string $id, array $parameters): ActionInterface
    {
        $action = self::forDevice($device)[$id] ?? null;
        if (! $action) {
            throw ValidationException::withMessages(['action' => 'Action inconnue.']);
        }
        try {
            $action->definition()->validate($parameters);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['parameters' => $exception->getMessage()]);
        }

        return $action;
    }
}
