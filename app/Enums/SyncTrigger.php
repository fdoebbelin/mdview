<?php

namespace App\Enums;

enum SyncTrigger: string
{
    case Cli = 'cli';
    case Hook = 'hook';
    case Webhook = 'webhook';
    case Manual = 'manual';
    case Schedule = 'schedule';
}
