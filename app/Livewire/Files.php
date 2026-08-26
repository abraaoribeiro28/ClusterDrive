<?php

namespace App\Livewire;

use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app')]
class Files extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'conta', except: '')]
    public string $account = '';

    #[Url(as: 'visao', except: 'lista')]
    public string $view = 'lista';

    public ?array $pendingTrash = null;

    public int $perPage = self::PAGE_SIZE;

    private const PAGE_SIZE = 50;

    public function filterBy(string $email = ''): void
    {
        $this->account = ($email !== '' && $this->account === $email) ? '' : $email;
        $this->perPage = self::PAGE_SIZE;
    }

    public function loadMore(): void
    {
        $this->perPage += self::PAGE_SIZE;
    }

    public function updatedSearch(): void
    {
        $this->perPage = self::PAGE_SIZE;
    }

    public function confirmTrash(int $driveId, string $fileId, string $name): void
    {
        $this->pendingTrash = ['drive_id' => $driveId, 'file_id' => $fileId, 'name' => $name];

        $this->dispatch('trash-confirm');
    }

    public function trash(): void
    {
        if (! $this->pendingTrash) {
            return;
        }

        app(DriveService::class)->trashFile(
            ConnectedDrive::findOrFail($this->pendingTrash['drive_id']),
            $this->pendingTrash['file_id'],
        );

        $this->pendingTrash = null;

        $this->dispatch('trash-done');
    }

    public function render(DriveService $driveService): View
    {
        $files = $driveService->listFiles();
        $search = mb_strtolower(trim($this->search));

        $filtered = array_values(array_filter($files, fn ($file) => ($this->account === '' || $file['email'] === $this->account)
            && ($search === '' || str_contains(mb_strtolower($file['name']), $search))));

        return view('livewire.files', [
            'files' => array_slice($filtered, 0, $this->perPage),
            'matchingFiles' => count($filtered),
            'remainingFiles' => max(count($filtered) - $this->perPage, 0),
            'totalFiles' => count($files),
            'accounts' => $driveService->getStorageTotals()['drivesQuotas'],
        ]);
    }
}
