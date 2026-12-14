@extends('layouts.app')
@section('title', 'Отчёт: '.$event->title)
@section('description', 'Отчёт по мероприятию EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <p class="breadcrumbs"><a href="{{ route('reports.index') }}">Отчёты</a></p>
        <div class="page-head">
            <h1>Отчёт: {{ $event->title }}</h1>
            <a class="button button--small" href="{{ route('reports.event.csv', $event) }}">Экспорт в CSV</a>
        </div>
        <p>{{ $event->direction->name }} · {{ fmt_dt($event->starts_at) }} · <x-status :status="$event->status" /></p>

        <dl class="stats-inline">
            <div><dt>Команд</dt><dd>{{ $totals['teams'] }}</dd></div>
            <div><dt>Участников</dt><dd>{{ $totals['participants'] }} из {{ $totals['capacity'] }}</dd></div>
            <div><dt>Заполняемость</dt><dd>{{ $totals['fill_percent'] }} %</dd></div>
            <div><dt>Присутствовали</dt><dd>{{ $totals['attended'] }}@if ($totals['attendance_percent'] !== null) ({{ $totals['attendance_percent'] }} %)@endif</dd></div>
        </dl>

        <div class="table-wrap">
            <table class="table">
                <caption class="visually-hidden">Участники мероприятия</caption>
                <thead><tr><th scope="col">Команда</th><th scope="col">Участник</th><th scope="col">Email</th><th scope="col">Телефон</th><th scope="col">Присутствие</th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td>{{ $r->team }}</td>
                        <td>{{ $r->name }}</td>
                        <td>{{ $r->email }}</td>
                        <td>{{ fmt_phone($r->phone) }}</td>
                        <td>{{ $r->attended === null ? 'Не отмечено' : ($r->attended ? 'Присутствовал' : 'Отсутствовал') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Подтверждённых участников нет.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
