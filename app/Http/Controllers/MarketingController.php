<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Testimonial;
use Illuminate\View\View;

class MarketingController extends Controller
{
    public function home(): View
    {
        return view('marketing.home', ['testimonials' => Testimonial::query()->where('approved', true)->where('published', true)->orderBy('position')->limit(3)->get()]);
    }

    public function product(): View
    {
        return view('marketing.product');
    }

    public function pricing(): View
    {
        return view('marketing.pricing');
    }

    public function useCases(): View
    {
        return view('marketing.use-cases');
    }

    public function blog(): View
    {
        return view('marketing.blog', ['posts' => BlogPost::query()->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at')->paginate(9)]);
    }

    public function article(string $slug): View
    {
        $post = BlogPost::query()->with('author:id,name')->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->where('slug', $slug)->firstOrFail();

        return view('marketing.article', compact('post'));
    }

    public function privacy(): View
    {
        return view('marketing.legal', ['title' => 'Privacy notice', 'intro' => 'This notice summarizes the account, workspace, contact, and assistant data handled by the current Qevanto early-access service.']);
    }

    public function terms(): View
    {
        return view('marketing.legal', ['title' => 'Terms of use', 'intro' => 'These use terms describe the current early-access product. Paid checkout is not available; full commercial terms will be provided before paid subscriptions are offered.']);
    }

    public function cookiePreferences(): View
    {
        return view('marketing.cookie-preferences');
    }
}
