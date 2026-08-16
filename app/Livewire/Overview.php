<?php

namespace App\Livewire;

use App\Models\ConnectedDrive;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use App\Services\DriveService;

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

    public function render(): View
    {
        return view('livewire.overview');
    }
}
