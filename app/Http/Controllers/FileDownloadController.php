<?php

namespace App\Http\Controllers;

use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileDownloadController extends Controller
{
    private const INLINE_MIMES = ['image/', 'video/', 'audio/', 'text/', 'application/pdf'];

    public function __invoke(ConnectedDrive $drive, string $fileId, DriveService $driveService, Request $request): StreamedResponse
    {
        $file = $driveService->openFileStream($drive, $fileId);

        $fallbackName = preg_replace('/[^\x20-\x7e]|[%\/\\\\"]/', '_', $file['name']);

        $inline = $request->boolean('inline') && $this->isInlineSafe($file['mime']);

        return response()->stream(
            function () use ($file) {
                while (! $file['body']->eof()) {
                    echo $file['body']->read(1024 * 1024);
                }
            },
            200,
            array_filter([
                'Content-Type' => $file['mime'],
                'Content-Length' => $file['size'],
                'Content-Disposition' => HeaderUtils::makeDisposition(
                    $inline ? 'inline' : 'attachment',
                    $file['name'],
                    $fallbackName,
                ),
                'Content-Security-Policy' => $inline ? 'sandbox allow-scripts' : 'sandbox',
                'X-Content-Type-Options' => 'nosniff',
            ])
        );
    }

    private function isInlineSafe(string $mime): bool
    {
        foreach (self::INLINE_MIMES as $allowed) {
            if (str_starts_with($mime, $allowed)) {
                return true;
            }
        }

        return false;
    }
}
