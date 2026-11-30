<?php

namespace App\Http\Controllers;

use App\Models\ContactSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('marketing.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:160'],
            'topic' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['nullable', 'max:0'],
        ]);

        $key = 'contact:'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 3), 429, 'Please wait before sending another message.');
        RateLimiter::hit($key, 3600);

        ContactSubmission::create($request->only(['name', 'email', 'company', 'topic', 'message']));

        return back()->with('status', 'Thanks for reaching out. Your message is in our queue.');
    }
}
