<?php

namespace App\Livewire;

use App\Enums\ContactStatus;
use App\Enums\ContactTopic;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ContactForm extends Component
{
    #[Validate('required|string|min:2|max:120')]
    public string $name = '';

    #[Validate('required|email|max:160')]
    public string $email = '';

    #[Validate('required|string')]
    public string $topic = 'Product & Seaweed Sachet';

    #[Validate('required|string|min:10|max:1000')]
    public string $message = '';

    public bool $submitted = false;

    public function mount(): void
    {
        $this->prefillFromAuth();
    }

    public function submit(): void
    {
        $rateKey = 'contact-form:'.(Auth::id() ? 'u:'.Auth::id() : 'ip:'.request()->ip());

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = max(1, RateLimiter::availableIn($rateKey));
            $this->addError('message', __('seduh.contact.rate_limited', ['seconds' => $seconds]));

            return;
        }

        $this->validate();
        RateLimiter::hit($rateKey, 60);

        $mappedTopic = match (strtolower(trim($this->topic))) {
            'product', 'product & seaweed sachet', 'produk & sachet rumput laut' => ContactTopic::Product,
            'pickup', 'campus pick-up / bifest booth', 'ambil di kampus / booth bifest' => ContactTopic::Pickup,
            'partnership', 'partnership & bulk orders', 'kemitraan & pesanan grosir' => ContactTopic::Partnership,
            default => ContactTopic::Other,
        };

        ContactMessage::create([
            'user_id' => Auth::id(),
            'name' => trim($this->name),
            'email' => trim($this->email),
            'topic' => $mappedTopic,
            'message' => trim($this->message),
            'status' => ContactStatus::New,
        ]);

        $this->submitted = true;
        $this->reset(['name', 'email', 'message']);
        $this->topic = 'Product & Seaweed Sachet';
        $this->prefillFromAuth();
    }

    public function resetForm(): void
    {
        $this->submitted = false;
        $this->prefillFromAuth();
    }

    private function prefillFromAuth(): void
    {
        $user = Auth::user();

        if (! $user) {
            return;
        }

        if ($this->name === '') {
            $this->name = (string) $user->name;
        }

        if ($this->email === '') {
            $this->email = (string) $user->email;
        }
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}