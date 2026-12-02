<?php

namespace App\Services;

final class CauseOnCueIntake
{
    public const APPLICATIONS_OPEN = false;
    public const CLOSED_MESSAGE = 'Cause on Cue 2027 applications are closed.';

    public static function rejectClosed(): never
    {
        http_response_code(403);
        header('Cache-Control: no-store');
        exit(self::CLOSED_MESSAGE);
    }
}
