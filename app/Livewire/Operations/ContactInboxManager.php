<?php

namespace App\Livewire\Operations;

use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ContactInboxManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public ?int $selectedMessageId = null;

    public ?string $statusMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage('inboxPage');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage('inboxPage');
    }

    public function viewMessage(int $messageId): void
    {
        $message = ContactMessage::findOrFail($messageId);

        if ($message->status === ContactStatus::New) {
            $message->update([
                'status' => ContactStatus::Read,
                'handled_by' => Auth::id(),
                'handled_at' => now(),
            ]);
        }

        $this->selectedMessageId = $message->id;
    }

    public function closeMessage(): void
    {
        $this->selectedMessageId = null;
    }

    public function updateStatus(int $messageId, string $status): void
    {
        $newStatus = ContactStatus::tryFrom($status);
        if (! $newStatus) {
            return;
        }

        $message = ContactMessage::findOrFail($messageId);
        $message->update([
            'status' => $newStatus,
            'handled_by' => Auth::id(),
            'handled_at' => now(),
        ]);

        $this->statusMessage = "Inquiry from {$message->name} marked as {$newStatus->value}.";
    }

    public function render()
    {
        $messages = ContactMessage::query()
            ->with(['user', 'handler'])
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('message', 'like', $term));
            })
            ->latest('id')
            ->paginate(10, ['*'], 'inboxPage');

        $selectedMessage = $this->selectedMessageId
            ? ContactMessage::with(['user', 'handler'])->find($this->selectedMessageId)
            : null;

        return view('livewire.operations.contact-inbox-manager', [
            'messages' => $messages,
            'selectedMessage' => $selectedMessage,
            'statuses' => ContactStatus::cases(),
        ]);
    }
}
