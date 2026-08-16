<?php

namespace App\Livewire;

use App\Models\ConnectedDrive;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use App\Services\DriveService;

#[Layout('layouts::app')]
class Overview extends Component
{
    public int $totalAccounts;
    public int $totalStorageQuota;
    public int $totalStorageUsage;
    public int $totalStorageFree;
    public array $drivesQuotas = [];

    public function mount(DriveService $driveService): void
    {
        $connectedDrives = ConnectedDrive::select(['email', 'access_token', 'refresh_token', 'color'])->get();
        $this->totalAccounts = $connectedDrives->count();

        $limit = $usage = 0;

        foreach ($connectedDrives as $drive) {
            $quota = $driveService->getDriveStorageQuota($drive->access_token, $drive->refresh_token);

            $limit += $quota['limit'];
            $usage += $quota['usage'];
            $this->drivesQuotas[$drive->email] = $quota;
            $this->drivesQuotas[$drive->email]['color'] = $drive['color'];
        }

        foreach ($this->drivesQuotas as $email => $quota) {
            $percentUsedTotal = $limit > 0 ? ($quota['usage'] / $limit) * 100 : 0;
            $percentUsedIndividually = $quota['limit'] > 0 ? ($quota['usage'] / $quota['limit']) * 100 : 0;

            $this->drivesQuotas[$email]['percent_used_total'] = round($percentUsedTotal, 2);
            $this->drivesQuotas[$email]['percent_used_individually'] = round($percentUsedIndividually, 2);
        }

        $this->totalStorageQuota = $limit;
        $this->totalStorageUsage = $usage;
        $this->totalStorageFree = $limit - $usage;
    }

    public function render(): View
    {
        return view('livewire.overview');
    }
}
