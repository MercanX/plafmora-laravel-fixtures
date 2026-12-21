<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

// A queued job of the acceptance fixture: one row and one line of output.
// With $printSecret it also prints FIXTURE_SECRET (a made-up value) on stdout
// and stderr, so that the masking of the process log can be seen (B3, P2).
// With $sleep it first waits that many seconds (W12: longer than the timeout).
class FixtureJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $dispatchedBy, public bool $printSecret = false, public int $sleep = 0) {}

    public function handle(): void
    {
        if ($this->sleep > 0) {
            echo 'fixture job sleeps '.$this->sleep.' s'.PHP_EOL;
            sleep($this->sleep);
        }
        DB::table('fixture_events')->insert([
            'source' => 'job',
            'release' => config('fixture.release'),
            'created_at' => now(),
        ]);
        echo 'fixture job ran in release '.config('fixture.release').' (queued by '.$this->dispatchedBy.')'.PHP_EOL;
        if ($this->printSecret) {
            echo 'fixture secret on stdout: '.config('fixture.secret').PHP_EOL;
            fwrite(STDERR, 'fixture secret on stderr: '.config('fixture.secret').PHP_EOL);
        }
    }
}
