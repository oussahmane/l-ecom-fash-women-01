<?php

namespace App\Actions\Messages;

use App\Models\Message;
use App\Models\User;
use App\Notifications\MessageReceived;
use App\Support\AlgerianMobile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

final class StoreContactMessage
{
    /**
     * @param  array{name: string, phone?: string|null, email?: string|null, subject?: string|null, body: string, preferred_contact?: string|null, locale: string, ip: string, user_agent?: string|null, honeypot?: string|null}  $input
     */
    public function handle(array $input): Message
    {
        if (filled($input['honeypot'] ?? null)) {
            throw ValidationException::withMessages([
                'message' => __('store.contact.rejected'),
            ]);
        }

        $phone = filled($input['phone'] ?? null) ? AlgerianMobile::normalize((string) $input['phone']) : null;
        $email = filled($input['email'] ?? null) ? mb_strtolower(trim((string) $input['email'])) : null;

        if ($phone === null && $email === null) {
            throw ValidationException::withMessages([
                'phone' => __('store.contact.phone_or_email'),
            ]);
        }

        if (filled($input['phone'] ?? null) && $phone === null) {
            throw ValidationException::withMessages([
                'phone' => __('orders.validation.phone'),
            ]);
        }

        $key = 'messages-ip:'.$input['ip'];

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages([
                'message' => __('orders.validation.rate'),
            ]);
        }

        RateLimiter::hit($key, 600);

        $preferred = in_array($input['preferred_contact'] ?? null, ['phone', 'email'], true)
            ? $input['preferred_contact']
            : null;

        $message = Message::query()->create([
            'name' => trim($input['name']),
            'phone' => $phone,
            'email' => $email,
            'subject' => filled($input['subject'] ?? null) ? trim((string) $input['subject']) : null,
            'body' => trim($input['body']),
            'preferred_contact' => $preferred,
            'status' => 'unread',
            'locale' => in_array($input['locale'], ['fr', 'ar'], true) ? $input['locale'] : 'fr',
            'ip_address' => $input['ip'],
            'user_agent' => isset($input['user_agent']) ? mb_substr((string) $input['user_agent'], 0, 255) : null,
        ]);

        try {
            $users = User::query()->permission('messages.manage')->where('is_active', true)->get();
            Notification::send($users, new MessageReceived($message));
        } catch (Throwable $exception) {
            report($exception);
        }

        return $message;
    }
}
