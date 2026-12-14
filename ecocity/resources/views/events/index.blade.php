@extends('layouts.app')
@section('public', true)
@section('title', 'Экологические мероприятия')
@section('description', 'Уборка парков и скверов, очистка берегов водоёмов, уборка улиц и озеленение Астаны. Выберите экологическое мероприятие EcoCity и зарегистрируйте команду.')

@section('content')
<section class="page-hero">
    <div class="container">
        <div class="page-head">
            <h1>Экологические мероприятия</h1>
            @can('create', \App\Models\Event::class)
                <a class="button button--accent" href="{{ route('events.create') }}">Создать мероприятие</a>
            @endcan
        </div>
        <p class="lead">Мы регулярно проводим уборки и акции по озеленению в разных районах города. Выберите интересное мероприятие и узнайте подробности.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form class="filters" method="GET" action="{{ route('events.index') }}" aria-label="Фильтры мероприятий">
            <div class="field">
                <label for="q">Поиск по названию и адресу</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" maxlength="100">
            </div>
            <div class="field">
                <label for="direction">Направление</label>
                <select id="direction" name="direction">
                    <option value="">Все направления</option>
                    @foreach ($directions as $d)
                        <option value="{{ $d->slug }}" @selected(request('direction') === $d->slug)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Статус</label>
                <select id="status" name="status">
                    <option value="">Все статусы</option>
                    @foreach ($statuses as $s)
                        <option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="from">Дата проведения с</label>
                <input id="from" name="from" type="date" value="{{ request('from') }}">
            </div>
            <div class="field">
                <label for="to">по</label>
                <input id="to" name="to" type="date" value="{{ request('to') }}">
            </div>
            <div class="field">
                <label for="sort">Сортировка</label>
                <select id="sort" name="sort">
                    <option value="date" @selected(request('sort', 'date') === 'date')>По дате проведения</option>
                    <option value="free" @selected(request('sort') === 'free')>По количеству свободных мест</option>
                </select>
            </div>
            <div class="field field--check">
                <label class="choice"><input type="checkbox" name="free" value="1" @checked(request()->boolean('free'))><span>Только со свободными местами</span></label>
            </div>
            <div class="filters__actions">
                <button class="button button--small" type="submit">Применить</button>
                <a class="button button--small button--ghost-dark" href="{{ route('events.index') }}">Сбросить</a>
            </div>
        </form>

        <p class="results-count" role="status">Найдено мероприятий: {{ $events->total() }}</p>

        @if ($events->isEmpty())
            <p class="empty">По заданным условиям мероприятий не найдено.</p>
        @else
            <div class="cards-grid">
                @foreach ($events as $event)
                    <x-event-card :event="$event" :team-registration="$teamRegistrations->get($event->id)" :heading-level="2" />
                @endforeach
            </div>
            {{ $events->links() }}
        @endif
    </div>
</section>
@endsection
