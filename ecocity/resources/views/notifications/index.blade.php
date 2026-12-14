@extends('layouts.app')
@section('title', 'Уведомления')
@section('description', 'Уведомления участника EcoCity.')

@section('content')
<section class="section">
    <div class="container narrow">
        <div class="page-head">
            <h1>Уведомления</h1>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button class="button button--small" type="submit">Отметить все прочитанными</button>
                </form>
            @endif
        </div>
        @if ($notifications->isEmpty())
            <p class="empty">Уведомлений пока нет.</p>
        @else
            <ul class="notifications">
                @foreach ($notifications as $n)
                    <li class="notification {{ $n->read_at ? '' : 'is-unread' }}">
                        <p class="notification__text">
                            @if (! $n->read_at)<span class="visually-hidden">Непрочитано: </span>@endif
                            {{ $n->data['message'] ?? '' }}
                        </p>
                        <p class="notification__meta">
                            <time datetime="{{ $n->created_at->toIso8601String() }}">{{ fmt_dt($n->created_at) }}</time>
                            @if (! empty($n->data['url'])) · <a href="{{ $n->data['url'] }}">Перейти</a>@endif
                        </p>
                        @unless ($n->read_at)
                            <form method="POST" action="{{ route('notifications.read', $n->id) }}">
                                @csrf
                                <button class="button button--small button--ghost-dark" type="submit">Прочитано</button>
                            </form>
                        @endunless
                    </li>
                @endforeach
            </ul>
            {{ $notifications->links() }}
        @endif
    </div>
</section>
@endsection
