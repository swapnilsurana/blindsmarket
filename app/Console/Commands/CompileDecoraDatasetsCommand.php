<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CompileDecoraDatasetsCommand extends Command
{
    protected $signature = 'decora:compile-datasets {--source=dataset : Path relative to base_path containing Decora CSV datasets}';

    protected $description = 'Compile Decora blind-type CSV datasets into resources/data/decora_catalog.json.';

    public function handle(): int
    {
        $sourceDir = base_path((string) $this->option('source'));
        $files = glob($sourceDir . '/*.csv') ?: [];
        sort($files);

        if ($files === []) {
            $this->error("No CSV files found in {$sourceDir}.");

            return self::FAILURE;
        }

        $clean = static fn (string $value): string => trim(
            mb_convert_encoding($value, 'UTF-8', 'UTF-8,Windows-1252,ISO-8859-1')
        );

        $catalog = [];

        foreach ($files as $file) {
            $handle = fopen($file, 'r');
            if (! $handle) {
                continue;
            }

            fgetcsv($handle, 0, ',', '"', '\\');

            while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                if (count($row) < 5) {
                    continue;
                }

                $blindTypeCode = strtoupper($clean((string) $row[0]));
                $blindTypeDescription = $clean((string) $row[1]);
                $code = $clean((string) $row[2]);
                $description = $clean((string) $row[3]);
                $optionName = $clean((string) $row[4]);
                $isDefault = strtolower($clean((string) ($row[6] ?? ''))) === 'default';

                if ($blindTypeCode === '' || $code === '') {
                    continue;
                }

                if (! isset($catalog[$blindTypeCode])) {
                    $catalog[$blindTypeCode] = [
                        'description' => $blindTypeDescription,
                        'options' => [],
                        'fabrics' => [],
                    ];
                }

                if (strcasecmp($optionName, 'Fabric') === 0) {
                    $fabricKey = strtolower((string) preg_replace('/\s+/', ' ', $description));
                    $catalog[$blindTypeCode]['fabrics'][$fabricKey] = $code;
                } elseif ($optionName !== '') {
                    if (! isset($catalog[$blindTypeCode]['options'][$optionName])) {
                        $catalog[$blindTypeCode]['options'][$optionName] = [
                            'choices' => [],
                            'default' => null,
                        ];
                    }

                    $catalog[$blindTypeCode]['options'][$optionName]['choices'][$code] = $description;
                    if ($isDefault) {
                        $catalog[$blindTypeCode]['options'][$optionName]['default'] = $code;
                    }
                }
            }

            fclose($handle);
        }

        $targetDir = resource_path('data');
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $json = json_encode($catalog, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $this->error('Failed to encode catalog JSON: ' . json_last_error_msg());

            return self::FAILURE;
        }

        $outputPath = $targetDir . '/decora_catalog.json';
        file_put_contents($outputPath, $json);

        $this->info('Compiled ' . count($catalog) . " blind types into {$outputPath}.");

        return self::SUCCESS;
    }
}
