@extends('layouts.app')
@section('title', 'Отчёты')
@section('description', 'Сводные отчёты EcoCity по направлениям и волонтёрам.')

@section('content')
<section class="section">
    <div class="container">
        <h1>Отчёты</h1>
        <form class="filters" method="GET" action="{{ route('reports.index') }}" aria-label="Период отчёта">
            <div class="field"><label for="flt-from">Период с</label><input type="date" id="flt-from" name="from" value="{{ $filters['from'] ?? '' }}"></div>
            <div class="field"><label for="flt-to">по</label><input type="date" id="flt-to" name="to" value="{{ $filters['to'] ?? '' }}"></div>
            <div class="btn-row"><button class="btn" type="submit">Сформировать</button></div>
        </form>

        <h2>Сводный отчёт по направлениям</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Направление</th><th scope="col">Всего</th>
                        @foreach (\App\Enums\EventStatus::cases() as $s)<th scope="col">{{ $s->label() }}</th>@endforeach
                        <th scope="col">Команд</th><th scope="col">Участников</th><th scope="col">Заполняемость</th><th scope="col">Присутствие</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($summary as $row)
                    <tr>
                        <th scope="row">{{ $row->name }}</th>
                        <td>{{ $row->total }}</td>
                        @foreach (\App\Enums\EventStatus::cases() as $s)<td>{{ (int) $row->{'cnt_'.$s->value} }}</td>@endforeach
                        <td>{{ $row->teams }}</td>
                        <td>{{ $row->participants }}</td>
                        <td>{{ $row->fill_percent !== null ? $row->fill_percent.' %' : '—' }}</td>
                        <td>{{ $row->attendance_percent !== null ? $row->attendance_percent.' %' : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <h2>Топ-10 волонтёров</h2>
        @if ($top->isEmpty())
            <p class="muted">Нет данных за период.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">№</th><th scope="col">Волонтёр</th><th scope="col">Email</th><th scope="col">Посещено мероприятий</th></tr></thead>
                    <tbody>
                    @foreach ($top as $i => $v)
                        <tr><td>{{ $i + 1 }}</td><td>{{ $v->name }}</td><td>{{ $v->email }}</td><td>{{ $v->visits }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h2>Отчёт по мероприятию</h2>
        <ul class="list-plain">
            @foreach ($events as $e)
                <li><a href="{{ route('reports.event', $e) }}">{{ $e->title }}</a> — {{ fmt_dt($e->starts_at) }}, {{ $e->status->label() }}</li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
