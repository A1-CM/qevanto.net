@extends('layouts.app', ['title' => 'Site content — Qevanto'])
@section('app-content')
<h1>Site content</h1>
<p class="subhead">Publish product writing, manage consented testimonials, and triage contact requests. Access is limited to configured site admin emails.</p>

<div class="panel-grid" style="margin-top:24px;align-items:start">
    <section class="panel">
        <h2>Write a blog post</h2>
        <form method="post" action="{{ route('admin.content.posts.store') }}">
            @csrf
            <div class="field"><label for="title">Title</label><input id="title" name="title" required></div>
            <div class="field"><label for="slug">URL slug</label><input id="slug" name="slug" required placeholder="agent-operations-basics"></div>
            <div class="field"><label for="excerpt">Summary</label><textarea id="excerpt" name="excerpt" required></textarea></div>
            <div class="field"><label for="body">Article body</label><textarea id="body" name="body" required style="min-height:220px"></textarea></div>
            <div class="field"><label for="category">Category</label><input id="category" name="category" value="Product" required></div>
            <div class="field"><label for="tags">Tags (comma-separated)</label><input id="tags" name="tags" placeholder="AgentOps, Evaluation"></div>
            <div class="field"><label for="cover-image">Cover image URL (HTTPS)</label><input id="cover-image" name="cover_image_url" type="url" placeholder="https://example.com/image.jpg"></div>
            <div class="field"><label for="meta-title">SEO title (optional)</label><input id="meta-title" name="meta_title"></div>
            <div class="field"><label for="meta-description">SEO description (optional)</label><textarea id="meta-description" name="meta_description"></textarea></div>
            <div class="field"><label for="published-at">Publication date (optional)</label><input id="published-at" name="published_at" type="datetime-local"></div>
            <div class="field"><label for="post-status">Publishing</label><select id="post-status" name="status"><option value="draft">Save draft</option><option value="published">Publish now</option></select></div>
            <button class="button button-dark">Save post →</button>
        </form>
    </section>
    <section class="panel">
        <h2>Posts · {{ $posts->count() }}</h2>
        @forelse($posts as $post)
            <article style="padding:14px 0;border-top:1px solid #dce6ed">
                <div><strong>{{ $post->title }}</strong><small style="display:block;color:#687d8f;margin-top:4px">/blog/{{ $post->slug }} · {{ $post->author?->name ?? 'Qevanto' }} · {{ ucfirst($post->status) }}</small></div>
                <details style="margin-top:10px">
                    <summary style="font-size:10px;color:#117d79;cursor:pointer">Edit post and SEO details</summary>
                    <form method="post" action="{{ route('admin.content.posts.status', $post) }}" style="padding-top:8px">
                        @csrf @method('PATCH')
                        <div class="field"><label>Title</label><input name="title" value="{{ $post->title }}" required></div>
                        <div class="field"><label>URL slug</label><input name="slug" value="{{ $post->slug }}" required></div>
                        <div class="field"><label>Summary</label><textarea name="excerpt" required>{{ $post->excerpt }}</textarea></div>
                        <div class="field"><label>Article body</label><textarea name="body" required style="min-height:180px">{{ $post->body }}</textarea></div>
                        <div class="field"><label>Category</label><input name="category" value="{{ $post->category }}" required></div>
                        <div class="field"><label>Tags (comma-separated)</label><input name="tags" value="{{ implode(', ', $post->tags ?? []) }}"></div>
                        <div class="field"><label>Cover image URL (HTTPS)</label><input name="cover_image_url" type="url" value="{{ $post->cover_image_url }}"></div>
                        <div class="field"><label>SEO title</label><input name="meta_title" value="{{ $post->meta_title }}"></div>
                        <div class="field"><label>SEO description</label><textarea name="meta_description">{{ $post->meta_description }}</textarea></div>
                        <div class="field"><label>Publication date</label><input name="published_at" type="datetime-local" value="{{ $post->published_at?->format('Y-m-d\TH:i') }}"></div>
                        <div class="field"><label>Publishing</label><select name="status"><option value="draft" @selected($post->status === 'draft')>Draft</option><option value="published" @selected($post->status === 'published')>Published</option></select></div>
                        <button class="button button-light button-sm">Save post</button>
                    </form>
                </details>
            </article>
        @empty
            <p>No posts yet.</p>
        @endforelse
    </section>
</div>

<div class="panel-grid" style="margin-top:14px;align-items:start">
    <section class="panel">
        <h2>Add a testimonial</h2>
        <p>Only add a real quote with explicit permission to publish it. New testimonials stay hidden by default.</p>
        <form method="post" action="{{ route('admin.content.testimonials.store') }}">
            @csrf
            <div class="field"><label for="person-name">Person's name</label><input id="person-name" name="name" required></div>
            <div class="field"><label for="person-role">Role (optional)</label><input id="person-role" name="role"></div>
            <div class="field"><label for="company">Company (optional)</label><input id="company" name="company"></div>
            <div class="field"><label for="quote">Approved quote</label><textarea id="quote" name="quote" required></textarea></div>
            <label style="display:block;font-size:11px;margin:9px 0"><input type="checkbox" name="approved" value="1"> I have permission to publish this testimonial.</label>
            <label style="display:block;font-size:11px;margin:9px 0"><input type="checkbox" name="published" value="1"> Publish on the public site.</label>
            <button class="button button-dark" style="margin-top:12px">Save testimonial →</button>
        </form>
    </section>
    <section class="panel">
        <h2>Testimonials · {{ $testimonials->count() }}</h2>
        @forelse($testimonials as $testimonial)
            <div class="table-row">
                <div><strong>{{ $testimonial->name }}</strong><small>{{ $testimonial->company }} · “{{ \Illuminate\Support\Str::limit($testimonial->quote, 75) }}”</small></div>
                <form method="post" action="{{ route('admin.content.testimonials.update', $testimonial) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="approved" value="0"><label style="font-size:9px"><input type="checkbox" name="approved" value="1" @checked($testimonial->approved)> Approved</label>
                    <input type="hidden" name="published" value="0"><label style="font-size:9px"><input type="checkbox" name="published" value="1" @checked($testimonial->published)> Published</label>
                    <button class="button button-light button-sm">Save</button>
                </form>
            </div>
        @empty
            <p>No testimonials have been added.</p>
        @endforelse
    </section>
</div>

<section class="panel" style="margin-top:14px">
    <h2>Contact submissions · {{ $submissions->count() }}</h2>
    @forelse($submissions as $submission)
        <article style="padding:14px 0;border-top:1px solid #dce6ed">
            <div style="display:flex;align-items:center;justify-content:space-between"><strong style="font-size:12px">{{ $submission->name }} · {{ $submission->email }}</strong><span class="status-label">{{ ucfirst(str_replace('_', ' ', $submission->status)) }}</span></div>
            <p>{{ $submission->message }}</p>
            <form method="post" action="{{ route('admin.content.contacts.update', $submission) }}">
                @csrf @method('PATCH')
                <select name="status"><option value="new" @selected($submission->status === 'new')>New</option><option value="in_progress" @selected($submission->status === 'in_progress')>In progress</option><option value="closed" @selected($submission->status === 'closed')>Closed</option></select>
                <button class="button button-light button-sm">Update</button>
            </form>
        </article>
    @empty
        <p>No contact submissions yet.</p>
    @endforelse
</section>
@endsection
