<?php

namespace App\Http\Controllers;

use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    public function __invoke(ConnectedDrive $drive, string $fileId, DriveService $driveService): StreamedResponse
    {
        $file = $driveService->openFileStream($drive, $fileId);

        return response()->streamDownload(
            function () use ($file) {
                while (! $file['body']->eof()) {
                    echo $file['body']->read(1024 * 1024);
                }
            },
            $file['name'],
            array_filter([
                'Content-Type' => $file['mime'],
                'Content-Length' => $file['size'],
            ])
        );
    }
}
