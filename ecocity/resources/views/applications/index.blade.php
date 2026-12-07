@extends('layouts.app')
@section('title', 'Заявки волонтёров')
@section('description', 'Рассмотрение предварительных заявок волонтёров EcoCity.')

@section('content')
<section class="section">
    <div class="container">
        <h1>Заявки волонтёров</h1>
        <form class="filters" method="GET" action="{{ route('applications.index') }}" aria-label="Фильтры заявок">
            <div class="field">
                <label for="flt-status">Статус</label>
                <select id="flt-status" name="status">
                    @foreach (\App\Enums\ApplicationStatus::cases() as $s)
                        <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="flt-q">Имя или email</label>
                <input type="search" id="flt-q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="btn-row"><button class="btn" type="submit">Применить</button></div>
        </form>

        @forelse ($applications as $app)
            <article class="panel">
                <h2>Заявка №{{ $app->id }} — {{ $app->full_name }}</h2>
                <dl class="kv">
                    <dt>Статус</dt><dd><span class="status status-{{ $app->status->value }}">{{ $app->status->label() }}</span></dd>
                    <dt>Подана</dt><dd>{{ fmt_dt($app->created_at) }}</dd>
                    <dt>Email</dt><dd>{{ $app->email }}</dd>
                    <dt>Телефон</dt><dd>{{ fmt_phone($app->phone) }}</dd>
                    <dt>Формат</dt><dd>{{ $app->format->label() }}@if($app->team_name) — «{{ $app->team_name }}»@endif</dd>
                    <dt>Направление</dt><dd>{{ $app->direction->name }}</dd>
                    <dt>Удобное время</dt><dd>{{ $app->slotLabels() }}</dd>
                    @if ($app->comment)<dt>Комментарий</dt><dd class="pre-line">{{ $app->comment }}</dd>@endif
                    @if ($app->reviewed_at)<dt>Рассмотрена</dt><dd>{{ fmt_dt($app->reviewed_at) }}, {{ $app->reviewer?->name }}</dd>@endif
                    @if ($app->reject_reason)<dt>Причина отказа</dt><dd>{{ $app->reject_reason }}</dd>@endif
                </dl>
                @if ($app->status === \App\Enums\ApplicationStatus::Pending)
                    <div class="btn-row">
                        <form method="POST" action="{{ route('applications.approve', $app) }}">
                            @csrf
                            <button class="btn" type="submit">Одобрить</button>
                        </form>
                        <details class="inline-details">
                            <summary>Отклонить</summary>
                            <form method="POST" action="{{ route('applications.reject', $app) }}">
                                @csrf
                                <label for="reject-{{ $app->id }}">Причина (не менее 10 символов)</label>
                                <textarea id="reject-{{ $app->id }}" name="reason" required minlength="10" maxlength="1000"></textarea>
                                <button class="btn btn-danger btn-sm" type="submit">Отклонить заявку</button>
                            </form>
                        </details>
                    </div>
                    @error('reason')<p class="field-error">{{ $message }}</p>@enderror
                @endif
            </article>
        @empty
            <p>Заявок нет.</p>
        @endforelse
        {{ $applications->links() }}
    </div>
</section>
@endsection
