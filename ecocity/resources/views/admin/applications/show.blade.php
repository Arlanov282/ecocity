@extends('layouts.app')
@use('App\Enums\VolunteerApplicationStatus')
@section('title', 'Заявка волонтёра №'.$application->id)
@section('description', 'Рассмотрение заявки волонтёра EcoCity.')

@section('content')
<section class="section">
    <div class="container narrow">
        <p class="breadcrumbs"><a href="{{ route('applications.index') }}">Заявки волонтёров</a></p>
        <h1>Заявка №{{ $application->id }}</h1>
        <div class="panel">
            <dl class="details">
                <dt>Статус</dt><dd><span class="status">{{ $application->status->label() }}</span></dd>
                <dt>Имя и фамилия</dt><dd>{{ $application->full_name }}</dd>
                <dt>Email</dt><dd>{{ $application->email }}</dd>
                <dt>Телефон</dt><dd>{{ fmt_phone($application->phone) }}</dd>
                <dt>Формат участия</dt><dd>{{ $application->format->label() }}@if ($application->team_name) — «{{ $application->team_name }}»@endif</dd>
                <dt>Направление</dt><dd>{{ $application->direction->name }}</dd>
                <dt>Удобное время</dt><dd>{{ $application->timeSlotLabels() }}</dd>
                <dt>Комментарий</dt><dd class="prewrap">{{ $application->comment ?: '—' }}</dd>
                <dt>Подана</dt><dd>{{ fmt_dt($application->created_at) }}</dd>
                @if ($application->reviewed_at)
                    <dt>Рассмотрена</dt><dd>{{ fmt_dt($application->reviewed_at) }}, {{ $application->reviewer?->name }}</dd>
                @endif
                @if ($application->reject_reason)
                    <dt>Причина отказа</dt><dd class="prewrap">{{ $application->reject_reason }}</dd>
                @endif
                @if ($application->user)
                    <dt>Создан пользователь</dt><dd>{{ $application->user->name }} ({{ $application->user->email }})</dd>
                @endif
            </dl>
        </div>

        @if ($application->status === VolunteerApplicationStatus::Pending)
            <div class="grid-2">
                <form class="panel" method="POST" action="{{ route('applications.approve', $application) }}">
                    @csrf
                    <h2 class="subtitle">Одобрить</h2>
                    <p class="hint">Будет создан пользователь с временным паролем; пароль уйдёт на email заявителя.</p>
                    <button class="button" type="submit">Одобрить заявку</button>
                </form>
                <form class="panel form" method="POST" action="{{ route('applications.reject', $application) }}" novalidate>
                    @csrf
                    <h2 class="subtitle">Отклонить</h2>
                    <div class="field">
                        <label for="reason">Причина отказа (не менее 10 символов)</label>
                        <textarea id="reason" name="reason" rows="3" required minlength="10" maxlength="1000" @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror>{{ old('reason') }}</textarea>
                        <x-error field="reason" />
                    </div>
                    <button class="button button--danger" type="submit">Отклонить заявку</button>
                </form>
            </div>
        @endif
    </div>
</section>
@endsection
