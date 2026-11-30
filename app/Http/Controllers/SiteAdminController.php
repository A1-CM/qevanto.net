<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\ContactSubmission;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SiteAdminController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeSiteAdmin($request);

        return view('admin.content', [
            'posts' => BlogPost::with('author')->latest()->limit(30)->get(),
            'testimonials' => Testimonial::orderBy('position')->latest()->limit(30)->get(),
            'submissions' => ContactSubmission::latest()->limit(50)->get(),
        ]);
    }

    public function storePost(Request $request): RedirectResponse
    {
        $this->authorizeSiteAdmin($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'alpha_dash', 'max:180', 'unique:blog_posts,slug'],
            'excerpt' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:50000'],
            'category' => ['required', 'string', 'max:80'],
            'tags' => ['nullable', 'string', 'max:500'],
            'cover_image_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ]);
        $data['tags'] = $this->parseTags($data['tags'] ?? null);
        BlogPost::create([
            ...$data,
            'author_id' => $request->user()->id,
            'published_at' => $data['status'] === 'published' ? ($data['published_at'] ?? now()) : null,
        ]);

        return back()->with('status', 'Blog post saved.');
    }

    public function updatePost(Request $request, BlogPost $post): RedirectResponse
    {
        $this->authorizeSiteAdmin($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['required', 'alpha_dash', 'max:180', Rule::unique('blog_posts', 'slug')->ignore($post)],
            'excerpt' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:50000'],
            'category' => ['required', 'string', 'max:80'],
            'tags' => ['nullable', 'string', 'max:500'],
            'cover_image_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ]);
        $data['tags'] = $this->parseTags($data['tags'] ?? null);
        $post->update([
            ...$data,
            'published_at' => $data['status'] === 'published' ? ($data['published_at'] ?? $post->published_at ?? now()) : null,
        ]);

        return back()->with('status', 'Blog post saved.');
    }

    public function storeTestimonial(Request $request): RedirectResponse
    {
        $this->authorizeSiteAdmin($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:160'],
            'quote' => ['required', 'string', 'max:1200'],
            'photo_url' => ['nullable', 'url', 'max:2048'],
            'approved' => ['nullable', 'boolean'],
            'published' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('published') && ! $request->boolean('approved')) {
            throw ValidationException::withMessages(['approved' => 'Approve the testimonial before publishing it.']);
        }

        Testimonial::create([
            ...$data,
            'approved' => $request->boolean('approved'),
            'published' => $request->boolean('published'),
        ]);

        return back()->with('status', 'Testimonial saved with the selected approval state.');
    }

    public function updateTestimonial(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $this->authorizeSiteAdmin($request);
        $data = $request->validate([
            'approved' => ['required', 'boolean'],
            'published' => ['required', 'boolean'],
        ]);

        if ($data['published'] && ! $data['approved']) {
            throw ValidationException::withMessages(['published' => 'A testimonial must be approved before it can be published.']);
        }

        $testimonial->update($data);

        return back()->with('status', 'Testimonial approval updated.');
    }

    public function updateContact(Request $request, ContactSubmission $submission): RedirectResponse
    {
        $this->authorizeSiteAdmin($request);
        $data = $request->validate(['status' => ['required', Rule::in(['new', 'in_progress', 'closed'])]]);
        $submission->update($data);

        return back()->with('status', 'Contact submission status updated.');
    }

    private function authorizeSiteAdmin(Request $request): void
    {
        abort_unless($request->user()?->isSiteAdmin(), 403);
    }

    /** @return array<int, string> */
    private function parseTags(?string $tags): array
    {
        $normalized = array_values(array_unique(array_filter(array_map(
            static fn (string $tag): string => trim($tag),
            explode(',', (string) $tags),
        ))));

        return Validator::make(['tags' => $normalized], [
            'tags' => ['array', 'max:12'],
            'tags.*' => ['string', 'max:40'],
        ])->validate()['tags'];
    }
}
