<?php

namespace App\Livewire;

use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Carbon\Carbon;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts::app')]
class Overview extends Component
{
    public int $totalStorageQuota;

    public int $totalStorageUsage;

    public int $totalStorageFree;

    public array $drivesQuotas = [];

    /** @var null|array{id: int, email: string} */
    public ?array $pendingDisconnect = null;

    private const TYPES = [
        'MP4' => 'Vídeos', 'MKV' => 'Vídeos', 'MOV' => 'Vídeos', 'AVI' => 'Vídeos', 'WEBM' => 'Vídeos', 'M4V' => 'Vídeos',
        'JPG' => 'Imagens', 'JPEG' => 'Imagens', 'PNG' => 'Imagens', 'GIF' => 'Imagens', 'WEBP' => 'Imagens', 'SVG' => 'Imagens', 'HEIC' => 'Imagens', 'BMP' => 'Imagens',
        'PDF' => 'Documentos', 'DOC' => 'Documentos', 'DOCX' => 'Documentos', 'TXT' => 'Documentos', 'MD' => 'Documentos', 'XLS' => 'Documentos', 'XLSX' => 'Documentos', 'CSV' => 'Documentos', 'PPT' => 'Documentos', 'PPTX' => 'Documentos',
        'MP3' => 'Áudio', 'WAV' => 'Áudio', 'FLAC' => 'Áudio', 'AAC' => 'Áudio', 'OGG' => 'Áudio', 'M4A' => 'Áudio',
        'ZIP' => 'Compactados', 'RAR' => 'Compactados', '7Z' => 'Compactados', 'TAR' => 'Compactados', 'GZ' => 'Compactados',
    ];

    private const TYPE_COLORS = [
        'Vídeos' => 'oklch(0.55 0.16 292)',
        'Imagens' => 'oklch(0.52 0.17 262)',
        'Documentos' => 'oklch(0.58 0.13 195)',
        'Áudio' => 'oklch(0.6 0.14 62)',
        'Compactados' => 'oklch(0.58 0.17 30)',
        'Outros' => 'oklch(0.675 0.01 262)',
    ];

    private const ACTIVITY_LIMIT = 6;

    public function mount(DriveService $driveService): void
    {
        $this->drivesQuotas = $driveService->getStorageTotals();

        $this->totalStorageQuota = $this->drivesQuotas['totals']['limit'];
        $this->totalStorageUsage = $this->drivesQuotas['totals']['usage'];
        $this->totalStorageFree = $this->totalStorageQuota - $this->totalStorageUsage;
    }

    #[On('uploads-finished')]
    public function refreshTotals(DriveService $driveService): void
    {
        $this->mount($driveService);
    }

    public function sync(DriveService $driveService): void
    {
        $driveService->forgetCache();

        $this->mount($driveService);
    }

    public function confirmDisconnect(int $driveId, string $email): void
    {
        $this->pendingDisconnect = ['id' => $driveId, 'email' => $email];

        $this->dispatch('disconnect-confirm');
    }

    public function disconnect(DriveService $driveService): void
    {
        if (! $this->pendingDisconnect) {
            return;
        }

        $drive = ConnectedDrive::find($this->pendingDisconnect['id']);

        $this->pendingDisconnect = null;

        if ($drive) {
            $driveService->revokeAccess($drive);
            $drive->delete();

            $this->sync($driveService);
        }

        $this->dispatch('disconnect-done');
    }

    public function render(DriveService $driveService): View
    {
        $files = $driveService->listFiles();

        return view('livewire.overview', [
            'usageByType' => $this->usageByType($files, $driveService),
            'recentActivity' => $this->recentActivity($files),
        ]);
    }

    /**
     * @return list<array{label: string, value: string, percent: float, color: string}>
     */
    private function usageByType(array $files, DriveService $driveService): array
    {
        $bytes = [];

        foreach ($files as $file) {
            $type = self::TYPES[$file['ext']] ?? 'Outros';
            $bytes[$type] = ($bytes[$type] ?? 0) + $file['size_bytes'];
        }

        $bytes = array_filter($bytes);
        arsort($bytes);

        $total = array_sum($bytes);

        return array_map(fn ($type, $size) => [
            'label' => $type,
            'value' => $driveService->formatBytes($size, 1),
            'percent' => round(($size / $total) * 100, 2),
            'color' => self::TYPE_COLORS[$type],
        ], array_keys($bytes), $bytes);
    }

    /**
     * @return list<array{text: string, time: string, color: string}>
     */
    private function recentActivity(array $files): array
    {
        return array_map(fn ($file) => [
            'text' => $file['name'],
            'time' => Carbon::createFromTimestamp($file['modified_at'])->locale('pt_BR')->diffForHumans(short: true),
            'color' => $file['color'],
        ], array_slice($files, 0, self::ACTIVITY_LIMIT));
    }
}
