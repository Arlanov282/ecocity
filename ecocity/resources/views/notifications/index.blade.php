@extends('layouts.app')
@section('title', 'Уведомления')
@section('description', 'Ваши уведомления EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <div class="btn-row">
            <h1>Уведомления</h1>
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="btn btn-outline btn-sm" type="submit">Отметить все как прочитанные</button>
            </form>
        </div>
        @forelse ($notifications as $n)
            <article class="panel @if(! $n->read_at) notification-unread @endif">
                <p class="small muted">{{ fmt_dt($n->created_at) }} · {{ $n->read_at ? 'прочитано' : 'новое' }}</p>
                <p>{{ $n->data['text'] ?? '' }}</p>
                <div class="btn-row">
                    @if (! empty($n->data['url']))
                        <a href="{{ $n->data['url'] }}">Перейти</a>
                    @endif
                    @unless ($n->read_at)
                        <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline" type="submit">Прочитано</button>
                        </form>
                    @endunless
                </div>
            </article>
        @empty
            <p>Уведомлений пока нет.</p>
        @endforelse
        {{ $notifications->links() }}
    </div>
</section>
@endsection
