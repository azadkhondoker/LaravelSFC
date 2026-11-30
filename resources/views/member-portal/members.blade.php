@extends('member-portal.layout')

@section('title', 'Members')

@section('content')
<h1 class="h3 mb-4">Active members</h1>
<div class="card portal-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Member ID</th><th>Name</th><th>Joined</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($members as $member)
                    <tr>
                        <td>{{ $member->member_code }}</td>
                        <td>{{ $member->name }}</td>
                        <td>{{ $member->joining_date->format('M d, Y') }}</td>
                        <td>{{ ucfirst($member->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No active members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $members->links('pagination::bootstrap-5') }}</div>
@endsection
