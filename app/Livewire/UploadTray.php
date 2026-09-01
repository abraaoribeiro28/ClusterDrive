<?php

namespace App\Livewire;

use App\Models\ConnectedDrive;
use App\Models\Upload;
use App\Services\DriveService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Livewire\Component;

class UploadTray extends Component
{
    public function openSession(string $name, int $size, string $mime, string $email, DriveService $driveService): array
    {
        $drive = ConnectedDrive::where('email', $email)->firstOrFail();

        $uri = $driveService->openUploadSession($drive, $name, $size, $mime);

        $upload = Upload::create([
            'connected_drive_id' => $drive->id,
            'name' => $name,
            'size' => $size,
            'session_uri' => $uri,
        ]);

        return ['id' => $upload->id, 'uri' => $uri];
    }

    public function confirm(int $id, string $driveFileId): void
    {
        Upload::whereKey($id)->update([
            'status' => 'done',
            'drive_file_id' => $driveFileId,
        ]);

        Cache::forget('storageTotals');
        Cache::forget('driveFiles');
    }

    public function fail(int $id, string $error = ''): void
    {
        Upload::whereKey($id)->update(['status' => 'failed']);

        Log::error("Upload {$id} falhou: {$error}");
    }

    public function render(): View
    {
        return view('livewire.upload-tray', [
            'driveColors' => ConnectedDrive::pluck('color', 'email'),
        ]);
    }
}
