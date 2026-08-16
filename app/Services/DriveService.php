<?php

namespace App\Services;

use App\Models\ConnectedDrive;

class DriveService
{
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
