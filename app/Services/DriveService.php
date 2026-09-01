<?php

namespace App\Services;

use App\Models\ConnectedDrive;
use Carbon\Carbon;
use Google\Client;
use Google\Service\Drive;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\StreamInterface;

class DriveService
{
    private function token(ConnectedDrive $drive): string
    {
        return Cache::remember("drive_token_{$drive->id}", 3300, function () use ($drive) {
            $client = new Client;
            $client->setClientId(config('services.google.client_id'));
            $client->setClientSecret(config('services.google.client_secret'));

            $token = $client->fetchAccessTokenWithRefreshToken($drive->refresh_token);

            if (isset($token['error'])) {
                throw new \RuntimeException("Falha ao renovar o token de {$drive->email}: {$token['error']}");
            }

            $drive->update(['access_token' => $token['access_token']]);

            return $token['access_token'];
        });
    }

    private function getGoogleService(ConnectedDrive $drive): Drive
    {
        $client = new Client;
        $client->setAccessToken($this->token($drive));

        return new Drive($client);
    }

    public function openUploadSession(ConnectedDrive $drive, string $name, int $size, string $mime): string
    {
        $response = Http::withToken($this->token($drive))
            ->withHeaders([
                'X-Upload-Content-Type' => $mime,
                'X-Upload-Content-Length' => $size,
                'Origin' => request()->getSchemeAndHttpHost(),
            ])
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable', [
                'name' => $name,
            ]);

        $response->throw();

        $uri = $response->header('Location');

        if (! $uri) {
            throw new \RuntimeException("O Google não devolveu a session URI para {$name}.");
        }

        return $uri;
    }

    public function getStorageTotals()
    {
        return Cache::remember('storageTotals', 3600, function () {
            $connectedDrives = ConnectedDrive::select(['id', 'email', 'access_token', 'refresh_token', 'color'])->get();

            $limit = $usage = 0;
            $drivesQuotas = [];

            foreach ($connectedDrives as $drive) {
                try {
                    $quota = $this->getDriveStorageQuota($drive);
                } catch (\Exception $e) {
                    Log::error("Erro ao buscar quota do drive {$drive->email}: ".$e->getMessage());

                    continue;
                }

                $driveLimit = $quota['limit'] ?? 0;
                $driveUsage = $quota['usage'] ?? 0;

                $limit += $driveLimit;
                $usage += $driveUsage;

                $drivesQuotas[$drive->email] = [
                    'id' => $drive->id,
                    'limit' => $driveLimit,
                    'usage' => $driveUsage,
                    'free' => $quota['free'],
                    'color' => $drive->color,
                    'formated' => [
                        'limit' => $this->formatBytes($driveLimit),
                        'usage' => $this->formatBytes($driveUsage),
                        'free' => $this->formatBytes($quota['free']),
                    ],
                ];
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
                    'free' => $limit - $usage,
                ],
                'drivesQuotas' => $drivesQuotas,
            ];
        });
    }

    public function getDriveStorageQuota(ConnectedDrive $drive): array
    {
        $service = $this->getGoogleService($drive);

        $about = $service->about->get(['fields' => 'storageQuota']);
        $quota = $about->getStorageQuota();

        $limit = $quota->getLimit();
        $usage = $quota->getUsage();

        return [
            'limit' => $limit,
            'usage' => $usage,
            'free' => $limit - $usage,
        ];
    }

    public function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];

        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= (1 << (10 * $pow));

        return number_format($bytes, $precision, ',', '.').' '.$units[$pow];
    }

    public function forgetCache(): void
    {
        Cache::forget('storageTotals');
        Cache::forget('driveFiles');
    }

    public function revokeAccess(ConnectedDrive $drive): void
    {
        try {
            Http::asForm()->post('https://oauth2.googleapis.com/revoke', ['token' => $drive->refresh_token]);
        } catch (\Exception $e) {
            Log::error("Erro ao revogar o acesso de {$drive->email}: ".$e->getMessage());
        }

        Cache::forget("drive_token_{$drive->id}");
    }

    public function trashFiles(array $files): array
    {
        $failed = [];

        foreach (array_chunk($files, 20, true) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn (string $fileId) => $pool->as($fileId)
                    ->withToken($this->token($chunk[$fileId]))
                    ->patch("https://www.googleapis.com/drive/v3/files/{$fileId}", ['trashed' => true]),
                array_keys($chunk),
            ));

            foreach ($responses as $fileId => $response) {
                if ($response instanceof Response && $response->successful()) {
                    continue;
                }

                $reason = $response instanceof Response ? $response->body() : $response->getMessage();
                Log::error("Erro ao excluir o arquivo {$fileId}: {$reason}");

                $failed[] = $fileId;
            }
        }

        Cache::forget('driveFiles');

        return $failed;
    }

    /**
     * @return array{name: string, mime: string, size: ?int, body: StreamInterface}
     */
    public function openFileStream(ConnectedDrive $drive, string $fileId): array
    {
        $file = $this->getGoogleService($drive)->files->get($fileId, ['fields' => 'name,mimeType,size']);

        $response = Http::withToken($this->token($drive))
            ->withOptions(['stream' => true])
            ->get("https://www.googleapis.com/drive/v3/files/{$fileId}", ['alt' => 'media'])
            ->throw();

        return [
            'name' => $file->getName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'body' => $response->toPsrResponse()->getBody(),
        ];
    }

    public function listFiles(int $maxPerDrive = 1000): array
    {
        return Cache::remember('driveFiles', 300, function () use ($maxPerDrive) {
            $files = [];

            $connectedDrives = ConnectedDrive::select(['id', 'email', 'access_token', 'refresh_token', 'color'])->get();

            foreach ($connectedDrives as $drive) {
                $pageToken = null;
                $fetched = 0;

                do {
                    try {
                        $response = $this->getGoogleService($drive)->files->listFiles([
                            'q' => "trashed = false and mimeType != 'application/vnd.google-apps.folder'",
                            'orderBy' => 'modifiedTime desc',
                            'pageSize' => min(1000, $maxPerDrive - $fetched),
                            'pageToken' => $pageToken,
                            'fields' => 'nextPageToken, files(id,name,size,modifiedTime,webViewLink,thumbnailLink,mimeType)',
                        ]);
                    } catch (\Exception $e) {
                        Log::error("Erro ao listar arquivos do drive {$drive->email}: ".$e->getMessage());
                        break;
                    }

                    foreach ($response->getFiles() as $file) {
                        $modifiedAt = Carbon::parse($file->getModifiedTime());

                        $files[] = [
                            'id' => $file->getId(),
                            'name' => $file->getName(),
                            'ext' => strtoupper(pathinfo($file->getName(), PATHINFO_EXTENSION)) ?: '—',
                            'size' => $file->getSize() ? $this->formatBytes($file->getSize(), 1) : '—',
                            'size_bytes' => (int) $file->getSize(),
                            'modified' => $modifiedAt->locale('pt_BR')->isoFormat('DD MMM YYYY'),
                            'modified_at' => $modifiedAt->getTimestamp(),
                            'link' => $file->getWebViewLink(),
                            'thumb' => $file->getThumbnailLink(),
                            'mime' => $file->getMimeType(),
                            'drive_id' => $drive->id,
                            'email' => $drive->email,
                            'color' => $drive->color,
                        ];

                        $fetched++;
                    }

                    $pageToken = $response->getNextPageToken();
                } while ($pageToken && $fetched < $maxPerDrive);
            }

            usort($files, fn ($a, $b) => $b['modified_at'] <=> $a['modified_at']);

            return $files;
        });
    }
}
