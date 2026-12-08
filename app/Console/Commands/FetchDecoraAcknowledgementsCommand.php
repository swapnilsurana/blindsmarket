<?php

namespace App\Console\Commands;

use App\Services\DecoraOrderAcknowledgementService;
use Illuminate\Console\Command;

class FetchDecoraAcknowledgementsCommand extends Command
{
    protected $signature = 'decora:fetch-acknowledgements
        {--force : Re-download and re-parse acknowledgement files already stored locally}';

    protected $description = 'Download and import Decora EDI order acknowledgements from SFTP (/orderAcknowledgements).';

    public function handle(DecoraOrderAcknowledgementService $service): int
    {
        $summary = $service->sync(force: (bool) $this->option('force'));

        $this->info(
            "Decora acknowledgements sync complete: checked={$summary['checked']}, downloaded={$summary['downloaded']}, matched={$summary['matched']}, skipped={$summary['skipped']}."
        );

        foreach ($summary['errors'] as $error) {
            $this->error($error);
        }

        return $summary['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
