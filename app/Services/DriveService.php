<?php

namespace App\Services;

use App\Models\ConnectedDrive;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DriveService
{
    public function getStorageTotals()
    {
        return Cache::remember('storageTotals', 60, function () {
            $connectedDrives = ConnectedDrive::select(['email', 'access_token', 'refresh_token', 'color'])->get();

            $limit = $usage = 0;
            $drivesQuotas = [];

            try {
                foreach ($connectedDrives as $drive) {
                    $quota = $this->getDriveStorageQuota($drive->access_token, $drive->refresh_token);

                    $driveLimit = $quota['limit'] ?? 0;
                    $driveUsage = $quota['usage'] ?? 0;

                    $limit += $driveLimit;
                    $usage += $driveUsage;

                    $drivesQuotas[$drive['email']] = [
                        'limit' => $driveLimit,
                        'usage' => $driveUsage,
                        'free' => $quota['free'],
                        'color' => $drive['color'],
                        'formated' => [
                            'limit' => $this->formatBytes($driveLimit),
                            'usage' => $this->formatBytes($driveUsage),
                            'free' => $this->formatBytes($quota['free']),
                        ]
                    ];
                    $drivesQuotas[$drive->email]['color'] = $drive['color'];
                }
            } catch (\Exception $e) {
                Log::error("Erro ao buscar quota do drive {$drive->email}: " . $e->getMessage());
            }

            foreach ($drivesQuotas as $email => $quota) {
                $percentUsedTotal = $limit > 0 ? ($quota['usage'] / $limit) * 100 : 0;
                $percentUsedIndividually = $quota['limit'] > 0 ? ($quota['usage'] / $quota['limit']) * 100 : 0;

                $drivesQuotas[$email]['percent_used_total'] = round($percentUsedTotal, 2);
                $drivesQuotas[$email]['percent_used_individually'] = round($percentUsedIndividually, 2);
            }

            return [
                'totalAccounts' => $connectedDrives->count(),
                'totals' => [
                    'limit' => $limit,
                    'usage' => $usage,
                    'free'  => $limit - $usage,
                ],
                'drivesQuotas' => $drivesQuotas
            ];
        });
    }

    public function getDriveStorageQuota(string $access_token, string $refresh_token): array
    {
        $client = new \Google\Client();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setAccessToken($access_token);

        if ($client->isAccessTokenExpired()) {
            $client->fetchAccessTokenWithRefreshToken($refresh_token);
            $newToken = $client->getAccessToken();
            ConnectedDrive::where('access_token', $access_token)->update(['access_token' => $newToken]);
        }

        $service = new \Google\Service\Drive($client);
        $about = $service->about->get(['fields' => 'storageQuota']);
        $quota = $about->getStorageQuota();

        $limit = $quota->getLimit();
        $usage = $quota->getUsage();

        return [
            'limit' => $limit,
            'usage' => $usage,
            'free' => $limit - $usage
        ];
    }

    public function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return number_format($bytes, $precision, ',', '.') . ' ' . $units[$pow];
    }
}
