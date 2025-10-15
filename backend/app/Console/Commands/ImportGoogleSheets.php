<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Google\Client as GoogleClient;
use Google\Service\Sheets as GoogleSheets;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\OutboundMap;
use App\Models\Hub;
use App\Models\Dispatch;

class ImportGoogleSheets extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sheets:import {sheet? : Sheet name to import (default: all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import data from Google Sheets into MySQL tables';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $spreadsheetId = config('services.google.sheets_id', env('GOOGLE_SHEETS_SPREADSHEET_ID'));
        if (!$spreadsheetId) {
            $this->error('GOOGLE_SHEETS_SPREADSHEET_ID not set.');
            return self::FAILURE;
        }

        $credentialsPath = env('GOOGLE_APPLICATION_CREDENTIALS');
        if ($credentialsPath) {
            putenv('GOOGLE_APPLICATION_CREDENTIALS='.$credentialsPath);
        }

        $client = new GoogleClient();
        $client->setApplicationName('SOC Outbound Importer');
        $client->setScopes([GoogleSheets::SPREADSHEETS_READONLY]);
        $client->useApplicationDefaultCredentials();

        $service = new GoogleSheets($client);

        $which = $this->argument('sheet');
        $sheetsToImport = $which ? [$which] : [
            'outbound map',
            'Hubs',
            'User',
        ];

        foreach ($sheetsToImport as $sheetName) {
            $this->info("Importing {$sheetName}...");
            switch (strtolower($sheetName)) {
                case 'outbound map':
                    $this->importOutboundMap($service, $spreadsheetId, $sheetName);
                    break;
                case 'hubs':
                    $this->importHubs($service, $spreadsheetId, $sheetName);
                    break;
                case 'user':
                    $this->importUsers($service, $spreadsheetId, $sheetName);
                    break;
                default:
                    $this->warn("Unknown sheet: {$sheetName}");
            }
        }

        $this->info('Import finished.');
        return self::SUCCESS;
    }

    private function getSheetValues(GoogleSheets $service, string $spreadsheetId, string $sheetName): array
    {
        $range = $sheetName.'!A1:Z10000';
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        return $response->getValues() ?? [];
    }

    private function importOutboundMap(GoogleSheets $service, string $spreadsheetId, string $sheetName): void
    {
        $rows = $this->getSheetValues($service, $spreadsheetId, $sheetName);
        if (count($rows) <= 1) {
            $this->warn('No outbound map rows.');
            return;
        }
        $header = array_map('strtolower', array_map('trim', $rows[0]));
        $colIndex = array_flip($header); // cluster | hub name | region | dock #

        DB::transaction(function () use ($rows, $colIndex) {
            DB::table('outbound_maps')->truncate();
            foreach (array_slice($rows, 1) as $row) {
                if (count($row) < 3) continue;
                OutboundMap::create([
                    'cluster' => $row[$colIndex['cluster']] ?? '',
                    'hub_name' => $row[$colIndex['hub name']] ?? '',
                    'region' => $row[$colIndex['region']] ?? '',
                    'dock_number' => $row[$colIndex['dock #']] ?? null,
                ]);
            }
        });
    }

    private function importHubs(GoogleSheets $service, string $spreadsheetId, string $sheetName): void
    {
        $rows = $this->getSheetValues($service, $spreadsheetId, $sheetName);
        if (count($rows) <= 1) {
            $this->warn('No hubs rows.');
            return;
        }
        $header = array_map('strtolower', array_map('trim', $rows[0]));
        $colIndex = array_flip($header);

        DB::transaction(function () use ($rows, $colIndex) {
            foreach (array_slice($rows, 1) as $row) {
                if (empty($row)) continue;
                Hub::updateOrCreate(
                    ['hub_name' => $row[$colIndex['hub name']] ?? null],
                    [
                        'hub_id' => Str::uuid()->toString(),
                        'region' => $row[$colIndex['region']] ?? '',
                        'dock_number' => $row[$colIndex['dock #']] ?? null,
                        'active' => true,
                    ]
                );
            }
        });
    }

    private function importUsers(GoogleSheets $service, string $spreadsheetId, string $sheetName): void
    {
        $rows = $this->getSheetValues($service, $spreadsheetId, $sheetName);
        if (count($rows) <= 1) {
            $this->warn('No user rows.');
            return;
        }
        $header = array_map('strtolower', array_map('trim', $rows[0]));
        $colIndex = array_flip($header); // Ops ID | Name | Role

        DB::transaction(function () use ($rows, $colIndex) {
            foreach (array_slice($rows, 1) as $row) {
                if (empty($row)) continue;
                $opsId = $row[$colIndex['ops id']] ?? null;
                $name = $row[$colIndex['name']] ?? '';
                $role = $row[$colIndex['role']] ?? 'Backroom';
                if (!$opsId) continue;

                DB::table('users')->updateOrInsert(
                    ['ops_id' => $opsId],
                    [
                        'name' => $name,
                        'role' => $role,
                        'must_change_password' => true,
                        'password' => null,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });
    }
}
