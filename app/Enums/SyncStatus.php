<?php

namespace App\Enums;

enum SyncStatus: string
{
    case Running = 'running';
    case Success = 'success';
    case Unchanged = 'unchanged';
    case Skipped = 'skipped';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => __('running'),
            self::Success => __('updated'),
            self::Unchanged => __('unchanged'),
            self::Skipped => __('skipped'),
            self::Failed => __('failed'),
        };
    }

    public function isFinal(): bool
    {
        return $this !== self::Running;
    }
}
