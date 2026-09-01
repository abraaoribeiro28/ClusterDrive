<?php

namespace App\Livewire;

use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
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

    #[Url(as: 'ordem', except: 'modified')]
    public string $sort = 'modified';

    #[Url(as: 'dir', except: 'desc')]
    public string $direction = 'desc';

    public ?array $pendingTrash = null;

    public ?array $previewing = null;

    /** @var array<string, int> id do arquivo => id do drive */
    public array $selected = [];

    public int $perPage = self::PAGE_SIZE;

    private const PAGE_SIZE = 50;

    public function sortBy(string $column): void
    {
        if (! in_array($column, ['name', 'size', 'modified'])) {
            return;
        }

        $this->direction = $this->sort === $column
            ? ($this->direction === 'asc' ? 'desc' : 'asc')
            : ($column === 'name' ? 'asc' : 'desc');
        $this->sort = $column;
        $this->perPage = self::PAGE_SIZE;
    }

    public function filterBy(string $email = ''): void
    {
        $this->account = ($email !== '' && $this->account === $email) ? '' : $email;
        $this->perPage = self::PAGE_SIZE;
    }

    public function toggleSelect(string $fileId, int $driveId): void
    {
        if (isset($this->selected[$fileId])) {
            unset($this->selected[$fileId]);

            return;
        }

        $this->selected[$fileId] = $driveId;
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    public function preview(string $fileId): void
    {
        $file = collect(app(DriveService::class)->listFiles())->firstWhere('id', $fileId);

        if (! $file) {
            return;
        }

        $this->previewing = $file;

        $this->dispatch('preview-open');
    }

    public function loadMore(): void
    {
        $this->perPage += self::PAGE_SIZE;
    }

    public function updatedSearch(): void
    {
        $this->perPage = self::PAGE_SIZE;
    }

    #[On('uploads-finished')]
    public function refreshFiles(): void {}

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

        usort($filtered, function ($a, $b) {
            $order = match ($this->sort) {
                'name' => strnatcasecmp($a['name'], $b['name']),
                'size' => $a['size_bytes'] <=> $b['size_bytes'],
                default => $a['modified_at'] <=> $b['modified_at'],
            };

            return $this->direction === 'desc' ? -$order : $order;
        });

        return view('livewire.files', [
            'files' => array_slice($filtered, 0, $this->perPage),
            'matchingFiles' => count($filtered),
            'remainingFiles' => max(count($filtered) - $this->perPage, 0),
            'totalFiles' => count($files),
            'accounts' => $driveService->getStorageTotals()['drivesQuotas'],
        ]);
    }
}
