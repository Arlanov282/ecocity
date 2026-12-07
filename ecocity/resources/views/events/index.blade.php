@extends('layouts.app')
@section('title', 'Экологические мероприятия'.($events->currentPage() > 1 ? ' — страница '.$events->currentPage() : ''))
@section('description', 'Субботники, уборка берегов и акции по озеленению в разных районах города. Выберите экологическое мероприятие EcoCity и зарегистрируйте команду.')
@section('public', true)

@section('content')
<section class="section">
    <div class="container">
        <div class="btn-row">
            <h1>Экологические мероприятия</h1>
            @can('create', App\Models\Event::class)
                <a class="btn" href="{{ route('events.create') }}">Создать мероприятие</a>
            @endcan
        </div>
        <p class="lead">Мы регулярно проводим субботники и акции по озеленению в разных районах города. Выберите мероприятие и узнайте подробности.</p>

        <form class="filters" method="GET" action="{{ route('events.index') }}" aria-label="Фильтры мероприятий">
            <div class="field">
                <label for="flt-q">Поиск</label>
                <input type="search" id="flt-q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Название или адрес">
            </div>
            <div class="field">
                <label for="flt-direction">Направление</label>
                <select id="flt-direction" name="direction">
                    <option value="">Все</option>
                    @foreach ($directions as $d)
                        <option value="{{ $d->id }}" @selected(($filters['direction'] ?? '') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="flt-status">Статус</label>
                <select id="flt-status" name="status">
                    <option value="">Все</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="flt-from">Дата с</label>
                <input type="date" id="flt-from" name="from" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="flt-to">Дата по</label>
                <input type="date" id="flt-to" name="to" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="field">
                <label for="flt-sort">Сортировка</label>
                <select id="flt-sort" name="sort">
                    <option value="date" @selected(($filters['sort'] ?? 'date') === 'date')>По дате проведения</option>
                    <option value="free" @selected(($filters['sort'] ?? '') === 'free')>По свободным местам</option>
                </select>
            </div>
            <label class="choice"><input type="checkbox" name="free" value="1" @checked(! empty($filters['free']))><span>Только со свободными местами</span></label>
            <div class="btn-row">
                <button class="btn" type="submit">Применить</button>
                <a href="{{ route('events.index') }}">Сбросить</a>
            </div>
        </form>

        @if ($events->isEmpty())
            <p>По заданным условиям мероприятий не найдено.</p>
        @else
            <p class="muted">Найдено мероприятий: {{ $events->total() }}</p>
            <div class="grid grid-3">
                @foreach ($events as $event)
                    <x-event-card :event="$event" :team-status="$teamStatuses[$event->id] ?? null" :level="2" />
                @endforeach
            </div>
            {{ $events->links() }}
        @endif
    </div>
</section>
@endsection
