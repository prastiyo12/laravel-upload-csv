<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Queue;
use App\Jobs\ProcessProductCsv;

Route::get('/', [UploadController::class,'index'])->name('uploads.index');

// debug helper (opsional saat setup)
Route::get('/debug/db', function () {
    return [
        'db_path' => config('database.connections.sqlite.database'),
        'upload_rows' => \App\Models\Upload::count(),
        'product_rows' => \App\Models\Product::count(),
    ];
});


Route::get('/test-push', function () {
    Queue::push(new ProcessProductCsv(999));
    return 'pushed';
});

Route::get('/queue-check', function () {
    return [
        'queue' => config('queue.default'),
        'redis_client' => config('database.redis.client'),
        'connection' => Queue::getConnectionName()
    ];
});
