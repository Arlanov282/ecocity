@extends('layouts.app')
@section('title', $event->exists ? 'Редактирование: '.$event->title : 'Новое мероприятие')
@section('description', 'Форма мероприятия EcoCity для администратора.')

@php($locked = $event->exists && in_array($event->status, [\App\Enums\EventStatus::Closed, \App\Enums\EventStatus::Completed, \App\Enums\EventStatus::Cancelled], true))
@php($dt = fn ($v) => \App\Support\DateTimeHelper::input($v))

@section('content')
<section class="section">
    <div class="container">
        <h1>{{ $event->exists ? 'Редактирование мероприятия' : 'Новое мероприятие' }}</h1>
        <p class="muted">Дата и время указываются по часовому поясу Asia/Almaty.</p>
        <form class="form form-wide panel" method="POST" enctype="multipart/form-data"
              action="{{ $event->exists ? route('events.update', $event) : route('events.store') }}" novalidate>
            @csrf
            @if ($event->exists)
                @method('PUT')
                {{-- Версия записи для оптимистической блокировки: при ошибке сохраняется исходная версия формы --}}
                <input type="hidden" name="version" value="{{ old('version', $event->version) }}">
            @endif
            <x-field name="title" label="Название" :value="$event->title" required minlength="5" maxlength="150" />
            <x-field name="direction_id" type="select" label="Направление деятельности" required>
                <option value="">— выберите —</option>
                @foreach ($directions as $d)
                    <option value="{{ $d->id }}" @selected((string) old('direction_id', $event->direction_id) === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </x-field>
            <x-field name="description" type="textarea" label="Описание" :value="$event->description" required minlength="50" maxlength="10000" hint="От 50 до 10 000 символов" />
            <div class="form-row">
                <x-field name="starts_at" type="datetime-local" label="Начало" :value="$dt($event->starts_at)" required :readonly="$locked" />
                <x-field name="ends_at" type="datetime-local" label="Окончание" :value="$dt($event->ends_at)" required :readonly="$locked" hint="Не более 12 часов после начала" />
            </div>
            <x-field name="address" label="Адрес места проведения" :value="$event->address" required maxlength="255" />
            <x-field name="capacity" type="number" label="Максимальное количество участников" :value="$event->capacity" required min="{{ config('ecocity.min_team_size') }}" max="1000" :readonly="$locked" />
            <div class="form-row">
                <x-field name="registration_starts_at" type="datetime-local" label="Начало регистрации" :value="$dt($event->registration_starts_at)" required />
                <x-field name="registration_ends_at" type="datetime-local" label="Окончание регистрации" :value="$dt($event->registration_ends_at)" required hint="Не позже начала мероприятия" />
            </div>
            <x-field name="image" type="file" label="Изображение" accept="image/jpeg,image/png,image/webp" hint="JPEG, PNG или WebP, до 2 МБ, не менее 800×450 px" />
            @if ($event->image)
                <img src="{{ $event->imageUrl('thumb') }}" alt="Текущее изображение" width="400" height="225">
                <label class="choice"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))><span>Удалить изображение</span></label>
            @endif
            @if ($locked)
                <p class="small muted">В статусе «{{ $event->status->label() }}» дата, время и лимит участников не меняются.</p>
            @endif
            <div class="btn-row">
                <button class="btn" type="submit">Сохранить</button>
                <a href="{{ $event->exists ? route('events.show', $event) : route('events.index') }}">Отмена</a>
            </div>
        </form>
    </div>
</section>
@endsection
