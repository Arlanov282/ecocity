@extends('layouts.app')
@section('title', 'Команды'.($teams->currentPage() > 1 ? ' — страница '.$teams->currentPage() : ''))
@section('description', 'Команды волонтёров EcoCity: найдите команду и подайте заявку на вступление.')

@section('content')
<section class="section">
    <div class="container">
        <div class="btn-row">
            <h1>Команды</h1>
            @can('create', App\Models\Team::class)
                @unless (auth()->user()->activeMembership)
                    <a class="btn" href="{{ route('teams.create') }}">Создать команду</a>
                @endunless
            @endcan
        </div>

        <form class="filters" method="GET" action="{{ route('teams.index') }}" aria-label="Фильтры команд">
            <div class="field">
                <label for="flt-q">Поиск по названию</label>
                <input type="search" id="flt-q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="field">
                <label for="flt-sort">Сортировка</label>
                <select id="flt-sort" name="sort">
                    <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>По названию</option>
                    <option value="members" @selected(($filters['sort'] ?? '') === 'members')>По количеству участников</option>
                </select>
            </div>
            <div class="field">
                <label for="flt-dir">Порядок</label>
                <select id="flt-dir" name="dir">
                    <option value="asc" @selected(($filters['dir'] ?? 'asc') === 'asc')>По возрастанию</option>
                    <option value="desc" @selected(($filters['dir'] ?? '') === 'desc')>По убыванию</option>
                </select>
            </div>
            <label class="choice"><input type="checkbox" name="free" value="1" @checked(! empty($filters['free']))><span>Есть свободные места</span></label>
            @can('admin')
                <label class="choice"><input type="checkbox" name="disbanded" value="1" @checked(! empty($filters['disbanded']))><span>Показывать расформированные</span></label>
            @endcan
            <div class="btn-row">
                <button class="btn" type="submit">Применить</button>
                <a href="{{ route('teams.index') }}">Сбросить</a>
            </div>
        </form>

        @if ($teams->isEmpty())
            <p>Команды не найдены.</p>
        @else
            <div class="grid grid-3">
                @foreach ($teams as $team)
                    <article class="card">
                        <div class="card-body">
                            <h2>{{ $team->name }}</h2>
                            @if ($team->isDisbanded())
                                <p><span class="status status-cancelled">Расформирована {{ fmt_date($team->disbanded_at) }}</span></p>
                            @endif
                            <ul class="meta">
                                <li><img src="{{ asset('icons/hand-heart.svg') }}" alt="">Капитан: {{ $team->captainMembership?->user?->name ?? '—' }}</li>
                                <li><img src="{{ asset('icons/team.svg') }}" alt="">Участников: {{ $team->members_count }} из {{ config('ecocity.max_team_size') }}</li>
                                <li><img src="{{ asset('icons/calendar.svg') }}" alt="">Мероприятий с подтверждённой регистрацией: {{ $team->events_count }}</li>
                            </ul>
                            <p class="more"><a class="btn btn-outline btn-sm" href="{{ route('teams.show', $team) }}">Открыть<span class="visually-hidden"> команду «{{ $team->name }}»</span></a></p>
                        </div>
                    </article>
                @endforeach
            </div>
            {{ $teams->links() }}
        @endif
    </div>
</section>
@endsection
