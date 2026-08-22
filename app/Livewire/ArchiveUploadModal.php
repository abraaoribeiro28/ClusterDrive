<?php

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Component;

class ArchiveUploadModal extends Component
{
    public $drivesQuotas;

    public function render(): View
    {
        $drives = $this->drivesQuotas['drivesQuotas'];
        $suggestedEmail = $drives ? array_keys($drives, collect($drives)->sortByDesc('free')->first())[0] : null;
        $suggested = $suggestedEmail ? $drives[$suggestedEmail] : null;

        return view('livewire.archive-upload-modal', [
            'drives' => $drives,
            'suggestedEmail' => $suggestedEmail,
            'suggested' => $suggested,
        ]);
    }
}
