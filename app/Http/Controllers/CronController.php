<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/**
 * GET /cron/{token} – runs the scheduler for hosts that only offer URL-based
 * cron jobs. Disabled (404) unless MDVIEW_CRON_TOKEN is set.
 */
class CronController extends Controller
{
    public function __invoke(string $token): Response
    {
        $expected = (string) config('mdview.cron_token');
        abort_if($expected === '' || ! hash_equals($expected, $token), 404);

        ignore_user_abort(true);
        set_time_limit(0);
        Artisan::call('schedule:run');

        return response(Artisan::output(), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
