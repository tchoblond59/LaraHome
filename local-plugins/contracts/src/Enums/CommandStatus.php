<?php

declare(strict_types=1);

namespace LaraHome\Contracts\Enums;

enum CommandStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Timeout = 'timeout';
}
