<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Plafmora fixture {{ $release }}</title>
    <style>body{font-family:sans-serif;margin:2rem}td{padding:.2rem 1rem .2rem 0}code{background:#eee;padding:0 .3rem}</style>
</head>
<body>
    <h1>Plafmora Laravel fixture</h1>
    <p id="release">Release: <code>{{ $release }}</code></p>
    <table>
        <tr><td>APP_NAME</td><td id="app-name">{{ $appName }}</td></tr>
        <tr><td>PHP</td><td>{{ $php }}</td></tr>
        <tr><td>Laravel</td><td>{{ $laravel }}</td></tr>
        <tr><td>Database connection</td><td>{{ $db['connection'] }}: {{ $db['ok'] ? 'reachable' : 'NOT reachable ('.$db['error'].')' }}</td></tr>
        <tr><td>Fixture events</td><td>{{ $db['events'] ?? '-' }}</td></tr>
        <tr><td>Configuration cached</td><td>{{ $configCached ? 'yes' : 'no' }}</td></tr>
        <tr><td>Routes cached</td><td>{{ $routesCached ? 'yes' : 'no' }}</td></tr>
    </table>
    <p>
        <a href="/fixture/storage-write">write to the permanent storage</a> ·
        <a href="/storage/fixture-hits.txt">read it</a> ·
        <a href="/fixture/dispatch">queue a job</a> ·
        <a href="/fixture/events">events</a> ·
        <a href="/up">/up</a>
    </p>
</body>
</html>
