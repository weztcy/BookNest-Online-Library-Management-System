<?php

// Read-only business-data fingerprint. Run inside the backend container.
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tables = ['roles', 'users', 'authors', 'categories', 'publishers', 'books', 'book_author', 'book_category', 'book_copies', 'inventory_events', 'reservations', 'loans', 'loan_items', 'renewals', 'fines', 'fine_payments', 'book_incidents', 'app_notifications', 'library_settings', 'audit_logs'];
$snapshot = [];
foreach ($tables as $table) {
    $fingerprint = function ($rows) use (&$snapshot, $table) {
        foreach ($rows as $row) {
            $data = (array) $row;
            $key = isset($data['id']) ? $data['id'] : implode(':', array_values($data));
            $snapshot[$table][$key] = hash('sha256', json_encode($data));
        }
    };
    if (in_array($table, ['book_author', 'book_category'])) {
        $fingerprint(Illuminate\Support\Facades\DB::table($table)->get());
    } else {
        Illuminate\Support\Facades\DB::table($table)->chunkById(250, $fingerprint);
    }
    $snapshot[$table] ??= [];
}
if (($argv[1] ?? '') === 'capture') {
    file_put_contents('/app/storage/app/dummy-original-state.json', json_encode($snapshot));
    echo json_encode(array_map('count', $snapshot), JSON_PRETTY_PRINT).PHP_EOL;
} else {
    $original = json_decode(file_get_contents('/app/storage/app/dummy-original-state.json'), true, flags: JSON_THROW_ON_ERROR);
    $changed = [];
    foreach ($original as $table => $rows) {
        foreach ($rows as $key => $hash) {
            if (($snapshot[$table][$key] ?? null) !== $hash) {
                $changed[] = $table.':'.$key;
            }
        }
    }
    echo json_encode(['original_rows' => array_sum(array_map('count', $original)), 'original_changes' => $changed, 'counts' => array_map('count', $snapshot)], JSON_PRETTY_PRINT).PHP_EOL;
    exit($changed ? 1 : 0);
}
