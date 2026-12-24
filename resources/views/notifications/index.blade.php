@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="d-flex justify-content-between mb-4"><h1 class="h3">Notifikasi</h1><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline-primary">Tandai Semua Dibaca</button></form></div><div class="list-group">@forelse($notifications as $notification)<a href="{{ route('notifications.read', $notification->id) }}" class="list-group-item list-group-item-action {{ $notification->read_at ? '' : 'list-group-item-primary' }}"><div class="d-flex justify-content-between"><strong>{{ $notification->data['reference_number'] ?? 'Pemberitahuan' }}</strong><small>{{ $notification->created_at->diffForHumans() }}</small></div><span>{{ $notification->data['message'] ?? '-' }}</span></a>@empty<div class="list-group-item text-secondary">Belum ada notifikasi.</div>@endforelse</div><div class="mt-3">{{ $notifications->links() }}</div>
@endsection
