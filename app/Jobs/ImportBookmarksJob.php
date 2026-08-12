<?php

namespace App\Jobs;

use App\Services\ImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class ImportBookmarksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $userId, public string $filePath, public string $extension) {}

    public function handle(ImportService $service): void
    {
        $result = $service->import($this->userId, $this->filePath, $this->extension);

        Cache::put("import-result:{$this->userId}", [
            'imported' => $result->imported,
            'errors' => $result->errors,
            'messages' => $result->messages,
        ], now()->addHours(1));

        File::delete($this->filePath);
    }
}
