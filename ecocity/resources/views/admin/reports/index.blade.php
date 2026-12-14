@extends('layouts.app')
@use('App\Enums\EventStatus')
@section('title', 'Отчёты')
@section('description', 'Отчёты EcoCity по направлениям, мероприятиям и волонтёрам.')

@section('content')
<section class="section">
    <div class="container">
        <h1>Отчёты</h1>
        <form class="filters" method="GET" action="{{ route('reports.index') }}">
            <div class="field">
                <label for="from">Период проведения с</label>
                <input id="from" name="from" type="date" value="{{ $from }}">
            </div>
            <div class="field">
                <label for="to">по</label>
                <input id="to" name="to" type="date" value="{{ $to }}">
            </div>
            <div class="filters__actions"><button class="button button--small" type="submit">Сформировать</button></div>
        </form>

        <h2 class="section-title">Сводный отчёт по направлениям</h2>
        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Сводный отчёт по направлениям</caption>
                <thead>
                <tr>
                    <th scope="col">Направление</th>
                    @foreach (EventStatus::cases() as $s)<th scope="col">{{ $s->label() }}</th>@endforeach
                    <th scope="col">Команд</th><th scope="col">Участников</th><th scope="col">Заполняемость</th><th scope="col">Присутствие</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($summary as $row)
                    <tr>
                        <th scope="row">{{ $row->direction->name }}</th>
                        @foreach (EventStatus::cases() as $s)<td>{{ $row->statuses[$s->value] }}</td>@endforeach
                        <td>{{ $row->teams }}</td>
                        <td>{{ $row->users }}</td>
                        <td>{{ $row->fill_percent !== null ? $row->fill_percent.' %' : '—' }}</td>
                        <td>{{ $row->attendance_percent !== null ? $row->attendance_percent.' %' : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid-2">
            <div>
                <h2 class="section-title">Топ-10 волонтёров</h2>
                @if ($top->isEmpty())
                    <p class="empty">За период нет посещённых мероприятий.</p>
                @else
                    <ol class="top-list">
                        @foreach ($top as $v)
                            <li>{{ $v->name }} — {{ $v->visits }} {{ trans_choice('мероприятие|мероприятия|мероприятий', $v->visits) }}</li>
                        @endforeach
                    </ol>
                @endif
            </div>
            <div>
                <h2 class="section-title">Отчёты по мероприятиям</h2>
                <ul class="plain-list">
                    @forelse ($events as $e)
                        <li><a href="{{ route('reports.event', $e) }}">{{ $e->title }}</a> · {{ fmt_date($e->starts_at) }} · {{ $e->status->label() }}</li>
                    @empty
                        <li>Нет мероприятий за период.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</section>
@endsection
