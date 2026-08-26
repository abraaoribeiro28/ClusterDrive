<?php

namespace App\Livewire;

use App\Services\DriveService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::app')]
class Files extends Component
{
    public array $files = [];

    public int $totalAccounts = 0;

    public function mount(DriveService $driveService): void
    {
        $this->files = $driveService->listFiles();
        $this->totalAccounts = $driveService->getStorageTotals()['totalAccounts'];
    }

    public function render(): View
    {
        return view('livewire.files');
    }
}
