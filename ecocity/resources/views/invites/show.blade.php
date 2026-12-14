@extends('layouts.app')
@section('title', 'Приглашение в команду «'.$team->name.'»')
@section('description', 'Приглашение вступить в команду волонтёров EcoCity.')

@section('content')
<section class="section">
    <div class="container narrow panel">
        <h1>Приглашение в команду «{{ $team->name }}»</h1>
        @if ($team->description)<p class="prewrap">{{ $team->description }}</p>@endif
        <dl class="details">
            <dt>Капитан</dt><dd>{{ $team->captainMembership?->user?->name ?? '—' }}</dd>
            <dt>Участников</dt><dd>{{ $team->active_memberships_count }} из {{ config('ecocity.max_team_size') }}</dd>
        </dl>
        @guest
            <p>Чтобы вступить в команду, войдите или зарегистрируйтесь — после этого вы вернётесь на эту страницу.</p>
            <div class="actions">
                <a class="button" href="{{ route('login') }}">Войти</a>
                <a class="button button--ghost-dark" href="{{ route('register') }}">Зарегистрироваться</a>
            </div>
        @else
            <form method="POST" action="{{ route('invites.accept', $token) }}">
                @csrf
                <button class="button" type="submit">Вступить в команду</button>
            </form>
        @endguest
    </div>
</section>
@endsection
