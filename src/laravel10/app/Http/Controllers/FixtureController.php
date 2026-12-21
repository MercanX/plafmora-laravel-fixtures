<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

// Home page of the Laravel 10 fixture (L15): release, versions, database.
class FixtureController extends Controller
{
    public function index(): View
    {
        $db = 'reachable';
        try {
            DB::select('select 1');
        } catch (Throwable $e) {
            $db = 'NOT reachable ('.class_basename($e).')';
        }

        return view('fixture', [
            'release' => config('fixture.release'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'db' => $db,
        ]);
    }
}
