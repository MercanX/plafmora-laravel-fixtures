<?php

namespace App\Http\Controllers;

use App\Jobs\FixtureJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

// Pages of the acceptance fixture. They write only test rows and one small
// test file; they never show a setting value.
class FixtureController extends Controller
{
    private const HITS = 'fixture-hits.txt';

    private const MAX_HITS = 1048576;

    public function index(): View
    {
        $db = ['ok' => false, 'connection' => config('database.default'), 'error' => null, 'events' => null];
        try {
            DB::select('select 1');
            $db['ok'] = true;
            $db['events'] = DB::table('fixture_events')->count();
        } catch (Throwable $e) {
            $db['error'] = class_basename($e);
        }

        return view('fixture', [
            'release' => config('fixture.release'),
            'appName' => config('app.name'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'db' => $db,
            'configCached' => app()->configurationIsCached(),
            'routesCached' => app()->routesAreCached(),
        ]);
    }

    // Appends one line to a file in the permanent storage (storage/app/public);
    // the file must stay across releases.
    public function storageWrite(): JsonResponse
    {
        $disk = Storage::disk('public');
        if ($disk->exists(self::HITS) && $disk->size(self::HITS) > self::MAX_HITS) {
            $disk->delete(self::HITS);
        }
        $disk->append(self::HITS, now()->toIso8601String().' '.config('fixture.release'));

        return response()->json(['file' => '/storage/'.self::HITS, 'lines' => count(explode("\n", trim($disk->get(self::HITS))))]);
    }

    // Puts one job into the database queue; the worker runs it.
    // ?secret=1 makes the job print FIXTURE_SECRET (B3); ?sleep=N makes it run
    // N seconds (at most 600), longer than the worker timeout for W12.
    public function dispatchJob(Request $request): JsonResponse
    {
        $sleep = max(0, min(600, (int) $request->query('sleep', 0)));
        FixtureJob::dispatch(config('fixture.release'), $request->boolean('secret'), $sleep);

        return response()->json(['queued' => true, 'sleep' => $sleep]);
    }

    // W11: the application asks the workers to restart (queue:restart).
    public function queueRestart(): JsonResponse
    {
        Artisan::call('queue:restart');

        return response()->json(['queue_restart' => true]);
    }

    // The last 20 events written by the web, the worker and the scheduler.
    public function events(): JsonResponse
    {
        return response()->json(DB::table('fixture_events')->orderByDesc('id')->limit(20)->get());
    }
}
