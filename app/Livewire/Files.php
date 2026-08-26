<?php

namespace App\Livewire;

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

    public function filterBy(string $email): void
    {
        $this->account = $this->account === $email ? '' : $email;
    }

    public function render(DriveService $driveService): View
    {
        $files = $driveService->listFiles();
        $search = mb_strtolower(trim($this->search));

        $filtered = array_values(array_filter($files, fn ($file) => ($this->account === '' || $file['email'] === $this->account)
            && ($search === '' || str_contains(mb_strtolower($file['name']), $search))));

        return view('livewire.files', [
            'files' => $filtered,
            'totalFiles' => count($files),
            'accounts' => $driveService->getStorageTotals()['drivesQuotas'],
        ]);
    }
}
