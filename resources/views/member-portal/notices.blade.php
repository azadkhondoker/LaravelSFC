@extends('member-portal.layout')

@section('title', 'Notices')

@section('content')
<h1 class="h3 mb-4">Notices</h1>
<div class="vstack gap-3">
    @forelse ($posts as $post)
        <article class="card portal-card">
            <div class="card-body">
                <h2 class="h5">{{ $post->title }}</h2>
                <div class="small text-muted mb-3">{{ ($post->post_date ?? $post->created_at)->format('M d, Y') }}</div>
                <div class="notice-content">{{ $post->content }}</div>
            </div>
        </article>
    @empty
        <div class="card portal-card"><div class="card-body text-muted">There are no notices yet.</div></div>
    @endforelse
</div>
<div class="mt-3">{{ $posts->links('pagination::bootstrap-5') }}</div>
@endsection
