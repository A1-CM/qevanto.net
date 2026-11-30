@extends('layouts.marketing', ['title' => $post->meta_title ?: $post->title, 'description' => $post->meta_description ?: $post->excerpt])
@section('content')
<section class="page-hero"><span class="eyebrow">{{ $post->category }} · {{ $post->published_at->format('M j, Y') }}</span><h1>{{ $post->title }}</h1><p>{{ $post->excerpt }}</p></section><article class="page-content article-content">{{ $post->body }}</article>
@endsection
