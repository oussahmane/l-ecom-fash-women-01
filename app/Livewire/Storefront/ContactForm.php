<?php

namespace App\Livewire\Storefront;

use App\Actions\Messages\StoreContactMessage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class ContactForm extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $subject = '';

    public string $body = '';

    public string $preferredContact = '';

    public string $website = '';

    public bool $sent = false;

    public function submit(StoreContactMessage $action): void
    {
        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:5', 'max:5000'],
            'preferredContact' => ['nullable', 'in:phone,email'],
            'website' => ['prohibited'],
        ]);

        try {
            $action->handle([
                'name' => $this->name,
                'phone' => $this->phone,
                'email' => $this->email,
                'subject' => $this->subject,
                'body' => $this->body,
                'preferred_contact' => $this->preferredContact,
                'locale' => app()->getLocale(),
                'ip' => (string) request()->ip(),
                'user_agent' => (string) request()->userAgent(),
                'honeypot' => $this->website,
            ]);
        } catch (ValidationException $exception) {
            $mapped = [];

            foreach ($exception->errors() as $key => $messages) {
                $mapped[$key === 'message' ? 'body' : $key] = $messages;
            }

            throw ValidationException::withMessages($mapped);
        }

        $this->reset(['name', 'phone', 'email', 'subject', 'body', 'preferredContact']);
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.storefront.contact-form');
    }
}
