<?php

namespace App\Livewire;

use App\Models\ConnectedDrive;
use App\Services\DriveService;
use Flux\Flux;
use Illuminate\View\View;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ArchiveUploadModal extends Component
{
    use WithFileUploads;

    public $drivesQuotas;

    #[Validate(['required', 'array'])]
    public array $files;

//    #[Validate('required', 'string', 'email')]
//    public $driveDestination;

    public function uploadFiles(DriveService $driveService)
    {
        $data = $this->validate();

        $connectedDrive = ConnectedDrive::first();

        $responses = $driveService->uploadFiles(
            files: $this->files,
            access_token: $connectedDrive->access_token,
            refresh_token: $connectedDrive->refresh_token
        );

        $success = collect($responses)->where('success', true)->count();
        $errors = collect($responses)->where('success', false)->count();

        if ($errors > 0) {
            Flux::toast(text: "{$success} arquivos enviados, {$errors} falharam.", variant: 'warning');
        }

        Flux::toast(text: "Todos os {$success} arquivos foram enviados com sucesso!", variant: 'success');

        Flux::modals()->close();
    }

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
