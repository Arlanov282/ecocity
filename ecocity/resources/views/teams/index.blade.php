@extends('layouts.app')
@section('title', 'Команды')
@section('description', 'Команды волонтёров EcoCity: поиск, свободные места и участие в мероприятиях.')

@section('content')
<section class="section">
    <div class="container">
        <div class="page-head">
            <h1>Команды</h1>
            @if (! auth()->user()->isAdmin() && ! $myTeamId)
                <a class="button" href="{{ route('teams.create') }}">Создать команду</a>
            @endif
        </div>

        <form class="filters" method="GET" action="{{ route('teams.index') }}">
            <div class="field">
                <label for="q">Поиск по названию</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="sort">Сортировка</label>
                <select id="sort" name="sort">
                    @foreach (['name' => 'Название (А–Я)', '-name' => 'Название (Я–А)', '-members' => 'Участников: больше', 'members' => 'Участников: меньше'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('sort', 'name') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field field--check">
                <label class="choice"><input type="checkbox" name="free" value="1" @checked(request()->boolean('free'))><span>Есть свободные места</span></label>
                @if (auth()->user()->isAdmin())
                    <label class="choice"><input type="checkbox" name="disbanded" value="1" @checked(request()->boolean('disbanded'))><span>Показать расформированные</span></label>
                @endif
            </div>
            <div class="filters__actions">
                <button class="button button--small" type="submit">Применить</button>
                <a class="button button--small button--ghost-dark" href="{{ route('teams.index') }}">Сбросить</a>
            </div>
        </form>

        @if ($teams->isEmpty())
            <p class="empty">Команды не найдены.</p>
        @else
            <ul class="team-grid">
                @foreach ($teams as $team)
                    <li class="team-card @if ($team->disbanded_at) is-muted @endif">
                        <h2 class="team-card__title"><a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a></h2>
                        @if ($team->disbanded_at)<p><span class="status status--cancelled">Расформирована {{ fmt_date($team->disbanded_at) }}</span></p>@endif
                        <dl class="team-card__facts">
                            <dt>Капитан</dt><dd>{{ $team->captainMembership?->user?->name ?? '—' }}</dd>
                            <dt>Участников</dt><dd>{{ $team->members_count }} из {{ $max }}</dd>
                            <dt>Мероприятий</dt><dd>{{ $team->confirmed_events_count }}</dd>
                        </dl>
                        @if ($myTeamId === $team->id)<p class="tag">Моя команда</p>@endif
                    </li>
                @endforeach
            </ul>
            {{ $teams->links() }}
        @endif
    </div>
</section>
@endsection
