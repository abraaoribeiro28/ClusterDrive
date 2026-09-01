<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Component;

class ArchiveUploadModal extends Component
{
    public $drivesQuotas;

    public function render(): View
    {
        return view('livewire.archive-upload-modal', [
            'drives' => $this->drivesQuotas['drivesQuotas'],
            'totals' => $this->drivesQuotas['totals'],
        ]);
    }
}
