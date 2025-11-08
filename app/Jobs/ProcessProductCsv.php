<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Upload;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use League\Csv\Reader;
use League\Csv\Statement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessProductCsv implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $batchSize = 5000;

    public function __construct(public int $uploadId) {}

    public function handle(): void
    {
        $upload = Upload::find($this->uploadId);
        if (!$upload) return;

        $upload->update(['status' => 'processing']);

        $path = storage_path("app/{$upload->stored_path}");

        $csv = fopen($path, 'r');

        $headers = fgetcsv($csv);
        $batch = [];
        $processed = 0;
        $failed = 0;

        while (($row = fgetcsv($csv)) !== false) {

            $clean = [];
            foreach ($headers as $i => $header) {
                $value = $row[$i] ?? null;
                $value = $value !== null ? iconv("UTF-8", "UTF-8//IGNORE", $value) : null;
                $clean[$header] = trim($value);
            }

            $batch[] = [
                'unique_key' => $clean['UNIQUE_KEY'] ?? null,
                'product_title' => $clean['PRODUCT_TITLE'] ?? null,
                'product_description' => $clean['PRODUCT_DESCRIPTION'] ?? null,
                'style' => $clean['STYLE#'] ?? null,
                'sanmar_mainframe_color' => $clean['SANMAR_MAINFRAME_COLOR'] ?? null,
                'size' => $clean['SIZE'] ?? null,
                'color_name' => $clean['COLOR_NAME'] ?? null,
                'piece_price' => is_numeric($clean['PIECE_PRICE'] ?? null) ? $clean['PIECE_PRICE'] : null,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($batch) >= 1000) {
                Product::upsert($batch, ['unique_key']);
                $processed += count($batch);
                $batch = [];
            }
        }

        if (count($batch)) {
            Product::upsert($batch, ['unique_key']);
            $processed += count($batch);
        }

        fclose($csv);

        $upload->update([
            'status' => 'completed',
            'processed_rows' => $processed,
            'failed_rows' => $failed,
        ]);
    }


    private function commitBatch(array $rows): int
    {

        $rows = array_values(array_filter($rows, fn($r) => !empty($r['unique_key'])));

        if (empty($rows)) return 0;

        DB::transaction(function () use (&$rows) {
            Product::upsert(
                $rows,
                ['unique_key'],
                [
                    'product_title','product_description','style',
                    'sanmar_mainframe_color','size','color_name',
                    'piece_price','updated_at'
                ]
            );
        });

        Log::info("UPSERT BATCH: ".count($rows));
        return count($rows);
    }

    public function failed(Throwable $e): void
    {
        Log::error("JOB FAILED upload_id={$this->uploadId}: {$e->getMessage()}");
        if ($upload = Upload::find($this->uploadId)) {
            $upload->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
