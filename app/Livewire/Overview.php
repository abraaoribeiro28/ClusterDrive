<?php

namespace App\Livewire;

use App\Services\DriveService;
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

    public function render(): View
    {
        return view('livewire.overview');
    }
}
