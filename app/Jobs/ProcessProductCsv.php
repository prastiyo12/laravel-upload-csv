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
        Log::info("JOB STARTED: upload_id={$this->uploadId}");

        $upload = Upload::find($this->uploadId);
        if (!$upload) {
            Log::warning("JOB SKIPPED: Upload not found: {$this->uploadId}");
            return;
        }

        $upload->update(['status' => 'processing']);
        $path = storage_path('app/'.$upload->stored_path);

        $csv = Reader::createFromPath($path, 'r');
        $csv->setHeaderOffset(0);
        $records = (new Statement())->process($csv);

        $processed = 0; $failed = 0; $batch = [];

        foreach ($records as $row) {
            try {

                $clean = [];
                foreach ($row as $k => $v) {
                    $v = $v !== null ? iconv('UTF-8','UTF-8//IGNORE',$v) : null;
                    $clean[$k] = trim((string)$v);
                }


                $normalize = function ($header) {
                    $h = strtolower(trim($header));
                    $h = str_replace([' ', '-', '#'], ['', '_', '#'], $h);
                    return match (true) {
                        str_contains($h,'unique')   => 'UNIQUE_KEY',
                        str_contains($h,'title')    => 'PRODUCT_TITLE',
                        str_contains($h,'desc')     => 'PRODUCT_DESCRIPTION',
                        str_contains($h,'style')    => 'STYLE#',
                        str_contains($h,'mainframe')=> 'SANMAR_MAINFRAME_COLOR',
                        str_contains($h,'size')     => 'SIZE',
                        str_contains($h,'color')    => 'COLOR_NAME',
                        str_contains($h,'price')    => 'PIECE_PRICE',
                        default => strtoupper($header),
                    };
                };

                $get = function ($key) use ($clean,$normalize) {
                    foreach ($clean as $header => $value) {
                        if ($normalize($header) === $key) return $value;
                    }
                    return null;
                };

                $batch[] = [
                    'unique_key'             => (string)$get('UNIQUE_KEY'),
                    'product_title'          => $get('PRODUCT_TITLE'),
                    'product_description'    => $get('PRODUCT_DESCRIPTION'),
                    'style'                  => $get('STYLE#'),
                    'sanmar_mainframe_color' => $get('SANMAR_MAINFRAME_COLOR'),
                    'size'                   => $get('SIZE'),
                    'color_name'             => $get('COLOR_NAME'),
                    'piece_price'            => is_numeric($get('PIECE_PRICE')) ? $get('PIECE_PRICE') : null,
                    'created_at'             => now(),
                    'updated_at'             => now(),
                ];

                if (count($batch) >= $this->batchSize) {
                    $processed += $this->commitBatch($batch);
                    $batch = [];
                }
            } catch (Throwable $e) {
                $failed++;
                Log::error("ROW FAILED: ".$e->getMessage());
            }
        }

        if ($batch) {
            $processed += $this->commitBatch($batch);
        }

        $upload->update([
            'status' => 'completed',
            'processed_rows' => $processed,
            'failed_rows' => $failed,
        ]);

        Log::info("JOB COMPLETED: upload_id={$this->uploadId}, total={$processed}, failed={$failed}");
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
