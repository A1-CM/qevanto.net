@extends('layouts.marketing', ['title' => $post->meta_title ?: $post->title, 'description' => $post->meta_description ?: $post->excerpt])
@section('content')
<section class="page-hero">
    <span class="eyebrow">{{ $post->category }} · {{ $post->published_at->format('M j, Y') }}</span>
    <h1>{{ $post->title }}</h1>
    <p>{{ $post->excerpt }}</p>
    <p class="article-meta">By {{ $post->author?->name ?? 'Qevanto' }}</p>
    @if($post->tags)<div class="pill-row">@foreach($post->tags as $tag)<span class="pill">{{ $tag }}</span>@endforeach</div>@endif
</section>
@if($post->cover_image_url)<div class="section-inner"><img src="{{ $post->cover_image_url }}" alt="{{ $post->title }}" loading="lazy" style="display:block;width:100%;max-height:420px;object-fit:cover;border-radius:18px"></div>@endif
<article class="page-content article-content">{{ $post->body }}</article>
@endsection
