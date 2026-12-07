@extends('layouts.app')
@section('title', 'Отчёт: '.$event->title)
@section('description', 'Отчёт по мероприятию EcoCity: команды, участники и присутствие.')

@php($present = $rows->where('attended', 1)->count())
@php($marked = $rows->whereNotNull('attended')->count())

@section('content')
<section class="section">
    <div class="container">
        <p><a href="{{ route('reports.index') }}">← Отчёты</a></p>
        <div class="btn-row">
            <h1>Отчёт: {{ $event->title }}</h1>
            <a class="btn btn-outline" href="{{ route('reports.event.csv', $event) }}">Экспорт в CSV</a>
        </div>
        <dl class="kv panel">
            <dt>Дата</dt><dd>{{ fmt_dt($event->starts_at) }}</dd>
            <dt>Статус</dt><dd>{{ $event->status->label() }}</dd>
            <dt>Команд</dt><dd>{{ $teams->count() }}</dd>
            <dt>Участников</dt><dd>{{ $rows->count() }} из {{ $event->capacity }}</dd>
            <dt>Присутствовали</dt><dd>{{ $present }} @if($marked) ({{ round($present * 100 / $marked, 1) }} %) @endif</dd>
        </dl>
        @foreach ($teams as $team => $members)
            <h2>{{ $team }} ({{ $members->count() }})</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">Участник</th><th scope="col">Email</th><th scope="col">Телефон</th><th scope="col">Присутствие</th></tr></thead>
                    <tbody>
                    @foreach ($members as $m)
                        <tr><td>{{ $m->name }}</td><td>{{ $m->email }}</td><td>{{ fmt_phone($m->phone) }}</td>
                            <td>{{ $m->attended === null ? 'Не отмечено' : ($m->attended ? 'Присутствовал' : 'Отсутствовал') }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
        @if ($teams->isEmpty())<p class="muted">Подтверждённых регистраций нет.</p>@endif
    </div>
</section>
@endsection
