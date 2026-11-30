@extends('layouts.marketing', ['title' => 'Field notes — Qevanto'])
@section('content')
<section class="page-hero"><span class="eyebrow">Field notes</span><h1>Ideas for operating AI with clarity.</h1><p>Practical notes on agent operations, workflow design, evaluation, and human oversight.</p></section>
<section class="section section-soft"><div class="section-inner">
    @if($posts->isEmpty())
        <div class="feature-card" style="max-width:620px;margin:auto;text-align:center"><div class="feature-icon" style="margin:auto">✎</div><h3>New writing is on the way.</h3><p>We are preparing product and practice notes. Published articles will appear here as they are ready.</p></div>
    @else
        <div class="card-grid">
            @foreach($posts as $post)
                <article class="feature-card">
                    @if($post->cover_image_url)<img src="{{ $post->cover_image_url }}" alt="" loading="lazy" style="width:100%;height:150px;object-fit:cover;border-radius:10px;margin-bottom:16px">@endif
                    <span class="eyebrow">{{ $post->category }} · {{ $post->published_at->format('M j, Y') }}</span>
                    <h3><a style="color:inherit;text-decoration:none" href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a></h3>
                    <p>{{ $post->excerpt }}</p>
                    @if($post->tags)<div class="pill-row" style="justify-content:flex-start;margin-top:12px">@foreach($post->tags as $tag)<span class="pill">{{ $tag }}</span>@endforeach</div>@endif
                    <a href="{{ route('blog.show', $post->slug) }}" style="display:inline-block;margin-top:18px;color:#3c704a;font-size:12px">Read article →</a>
                </article>
            @endforeach
        </div>
        <div style="margin-top:25px">{{ $posts->links() }}</div>
    @endif
</div></section>
@endsection
