<?php

namespace App\Http\Controllers;

use App\Models\ContactSubmission;
use App\Notifications\ContactSubmissionNotification;
use App\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('marketing.contact');
    }

    public function store(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:160'],
            'topic' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['nullable', 'max:0'],
        ]);

        if (! $turnstile->isConfigured() && app()->environment('production')) {
            abort(503, 'Contact verification is not configured. Please try again later.');
        }

        if ($turnstile->isConfigured()) {
            $token = $request->validate(['cf-turnstile-response' => ['required', 'string', 'max:2048']])['cf-turnstile-response'];

            if (! $turnstile->verify($token, $request->ip())) {
                throw ValidationException::withMessages(['cf-turnstile-response' => 'Please complete the human verification and try again.']);
            }
        }

        $key = 'contact:'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 3), 429, 'Please wait before sending another message.');
        RateLimiter::hit($key, 3600);

        $submission = ContactSubmission::create(collect($validated)->only(['name', 'email', 'company', 'topic', 'message'])->all());

        $inbox = config('services.contact.inbox') ?: config('qevanto.admin_emails.0');

        if (filled($inbox)) {
            try {
                Notification::route('mail', $inbox)->notify(new ContactSubmissionNotification($submission));
            } catch (Throwable $exception) {
                Log::warning('Qevanto contact notification delivery failed.', [
                    'submission_id' => $submission->id,
                    'exception' => $exception::class,
                ]);
            }
        }

        return back()->with('status', 'Thanks for reaching out. Your message is in our queue.');
    }
}
