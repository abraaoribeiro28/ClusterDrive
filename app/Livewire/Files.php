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

    /** @var null|array{files: array<string, int>, label: string} */
    public ?array $pendingTrash = null;

    public string $trashError = '';

    public ?array $previewing = null;

    /** @var array<string, int> id do arquivo => id do drive */
    public array $selected = [];

    public string $lastSelected = '';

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

    public function toggleSelect(string $fileId, int $driveId, bool $range = false): void
    {
        if ($range && $this->lastSelected !== '' && $this->selectRange($fileId)) {
            return;
        }

        $this->lastSelected = $fileId;

        if (isset($this->selected[$fileId])) {
            unset($this->selected[$fileId]);

            return;
        }

        $this->selected[$fileId] = $driveId;
    }

    private function selectRange(string $fileId): bool
    {
        $visible = array_slice($this->filteredFiles(), 0, $this->perPage);
        $ids = array_column($visible, 'id');

        $from = array_search($this->lastSelected, $ids, true);
        $to = array_search($fileId, $ids, true);

        if ($from === false || $to === false) {
            return false;
        }

        foreach (array_slice($visible, min($from, $to), abs($to - $from) + 1) as $file) {
            $this->selected[$file['id']] = $file['drive_id'];
        }

        $this->lastSelected = $fileId;

        return true;
    }

    public function clearSelection(): void
    {
        $this->selected = [];
        $this->lastSelected = '';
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
        $this->pendingTrash = ['files' => [$fileId => $driveId], 'label' => $name];

        $this->dispatch('trash-confirm');
    }

    public function confirmTrashSelected(): void
    {
        if (! $this->selected) {
            return;
        }

        $this->pendingTrash = [
            'files' => $this->selected,
            'label' => count($this->selected).' arquivos',
        ];

        $this->dispatch('trash-confirm');
    }

    public function trash(): void
    {
        if (! $this->pendingTrash) {
            return;
        }

        $drives = ConnectedDrive::findMany(array_unique($this->pendingTrash['files']))->keyBy('id');

        $files = [];

        foreach ($this->pendingTrash['files'] as $fileId => $driveId) {
            if ($drive = $drives->get($driveId)) {
                $files[$fileId] = $drive;
            }
        }

        $failed = app(DriveService::class)->trashFiles($files);

        foreach (array_keys($files) as $fileId) {
            if (! in_array($fileId, $failed, true)) {
                unset($this->selected[$fileId]);
            }
        }

        $failedCount = count($failed) + count($this->pendingTrash['files']) - count($files);

        $this->trashError = $failedCount
            ? $failedCount.($failedCount === 1 ? ' arquivo não pôde ser excluído.' : ' arquivos não puderam ser excluídos.')
            : '';

        $this->pendingTrash = null;

        $this->dispatch('trash-done');
    }

    private function filteredFiles(): array
    {
        $search = mb_strtolower(trim($this->search));

        $filtered = array_values(array_filter(
            app(DriveService::class)->listFiles(),
            fn ($file) => ($this->account === '' || $file['email'] === $this->account)
                && ($search === '' || str_contains(mb_strtolower($file['name']), $search)),
        ));

        usort($filtered, function ($a, $b) {
            $order = match ($this->sort) {
                'name' => strnatcasecmp($a['name'], $b['name']),
                'size' => $a['size_bytes'] <=> $b['size_bytes'],
                default => $a['modified_at'] <=> $b['modified_at'],
            };

            return $this->direction === 'desc' ? -$order : $order;
        });

        return $filtered;
    }

    public function render(DriveService $driveService): View
    {
        $filtered = $this->filteredFiles();

        return view('livewire.files', [
            'files' => array_slice($filtered, 0, $this->perPage),
            'matchingFiles' => count($filtered),
            'remainingFiles' => max(count($filtered) - $this->perPage, 0),
            'totalFiles' => count($driveService->listFiles()),
            'accounts' => $driveService->getStorageTotals()['drivesQuotas'],
        ]);
    }
}
