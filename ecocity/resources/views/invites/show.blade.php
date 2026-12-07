@extends('layouts.app')
@section('title', 'Приглашение в команду «'.$team->name.'»')
@section('description', 'Приглашение вступить в команду волонтёров EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <div class="panel">
            <h1>Приглашение в команду «{{ $team->name }}»</h1>
            <div class="pre-line">{{ $team->description }}</div>
            <dl class="kv">
                <dt>Капитан</dt><dd>{{ $team->captainMembership?->user?->name ?? '—' }}</dd>
                <dt>Участников</dt><dd>{{ $team->active_members_count }} из {{ config('ecocity.max_team_size') }}</dd>
            </dl>
            @guest
                <p>Войдите или зарегистрируйтесь — после этого вы вернётесь на эту страницу и сможете подтвердить вступление.</p>
                <div class="btn-row">
                    <a class="btn" href="{{ route('login') }}">Войти</a>
                    <a class="btn btn-outline" href="{{ route('register') }}">Зарегистрироваться</a>
                </div>
            @else
                <form method="POST" action="{{ route('invites.accept', $token) }}">
                    @csrf
                    <button class="btn" type="submit">Вступить в команду</button>
                </form>
            @endguest
        </div>
    </div>
</section>
@endsection
