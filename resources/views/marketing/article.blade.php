@extends('layouts.marketing', ['title' => $post->meta_title ?: $post->title, 'description' => $post->meta_description ?: $post->excerpt])
@section('content')
<section class="page-hero">
    <span class="eyebrow">{{ $post->category }} · {{ $post->published_at->format('M j, Y') }}</span>
    <h1>{{ $post->title }}</h1>
    <p>{{ $post->excerpt }}</p>
    <p class="article-meta">By {{ $post->author?->name ?? 'Qevanto' }}</p>
    @if($post->tags)<div class="pill-row">@foreach($post->tags as $tag)<span class="pill">{{ $tag }}</span>@endforeach</div>@endif
</section>
<figure class="editorial-image"><img src="{{ $post->cover_image_url ?: asset('images/qevanto-site-image.webp') }}" alt="" loading="lazy"><figcaption>{{ $post->category }} · {{ $post->title }}</figcaption></figure>
<article class="page-content article-content">@foreach(preg_split('/\R\s*\R/', trim($post->body)) as $paragraph)<p>{{ $paragraph }}</p>@endforeach</article>
@endsection
