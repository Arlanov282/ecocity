@extends('layouts.app')
@section('title', 'Как стать волонтёром')
@section('description', 'Пять шагов, чтобы стать волонтёром EcoCity: заявка, команда, выбор мероприятия и участие. Заполните предварительную заявку онлайн.')
@section('public', true)
@section('og_image', asset('images/volunteer.jpg'))

@section('content')
<section class="section">
    <div class="container">
        <h1>Как стать волонтёром</h1>
        <p class="lead">Присоединиться к сообществу EcoCity просто — достаточно пяти шагов.</p>
        <ol class="steps">
            <li>Ознакомиться с деятельностью EcoCity — нашими направлениями и принципами.</li>
            <li>Подать предварительную заявку на вступление в сообщество волонтёров (или сразу зарегистрироваться на платформе).</li>
            <li>Создать команду или присоединиться к существующей — с друзьями, коллегами или однокурсниками.</li>
            <li>Выбрать подходящее экологическое мероприятие — в удобное время и в удобном районе.</li>
            <li>Принять участие в мероприятии в составе команды — инвентарь и инструктаж мы обеспечим.</li>
        </ol>
    </div>
</section>

<section class="section section-mint" aria-labelledby="form-title">
    <div class="container">
        <h2 id="form-title">Предварительная регистрация волонтёра</h2>
        @auth
            <div class="panel">
                <p>Вы уже участник сообщества EcoCity.</p>
                @if (Route::has('teams.index'))
                    <a class="btn" href="{{ route('teams.index') }}">Перейти к командам</a>
                @endif
            </div>
        @else
            <p>Поля, отмеченные звёздочкой (<span class="req">*</span>), обязательны для заполнения.</p>
            <form class="form panel" method="POST" action="{{ route('volunteer.store') }}" novalidate>
                @csrf
                <x-field name="full_name" label="Имя и фамилия" required hint="Например: Айгерим Садыкова" maxlength="100" autocomplete="name" />
                <x-field name="email" type="email" label="Электронная почта" required hint="name@example.com" autocomplete="email" />
                @if ($errors->first('email') === __('messages.volunteer_email_user_exists'))
                    <p><a href="{{ route('login') }}">Войти в систему</a></p>
                @endif
                <x-field name="phone" type="tel" label="Номер телефона" required hint="+7 (700) 000-00-00" autocomplete="tel" />

                @php($format = old('format'))
                <fieldset class="field @error('format') has-error @enderror" @error('format') aria-describedby="format-error" @enderror>
                    <legend>Формат участия <span class="req" aria-hidden="true">*</span></legend>
                    <label class="choice"><input type="radio" name="format" value="individual" required @checked($format === 'individual')><span>Индивидуальное участие</span></label>
                    <label class="choice"><input type="radio" name="format" value="team" @checked($format === 'team')><span>Участие в составе команды</span></label>
                    @error('format')<span class="field-error" id="format-error">{{ $message }}</span>@enderror
                </fieldset>

                <x-field name="team_name" label="Название команды" hint="Заполните, если участвуете в составе команды" maxlength="50" />

                <x-field name="direction_id" type="select" label="Предпочтительное направление" required>
                    <option value="">— выберите —</option>
                    @foreach ($directions as $direction)
                        <option value="{{ $direction->id }}" @selected((string) old('direction_id') === (string) $direction->id)>{{ $direction->name }}</option>
                    @endforeach
                </x-field>

                @php($slots = (array) old('slots', []))
                <fieldset class="field @error('slots') has-error @enderror" @error('slots') aria-describedby="slots-error" @enderror>
                    <legend>Удобное время для участия <span class="req" aria-hidden="true">*</span></legend>
                    @foreach (\App\Enums\TimeSlot::cases() as $slot)
                        <label class="choice"><input type="checkbox" name="slots[]" value="{{ $slot->value }}" @checked(in_array($slot->value, $slots, true))><span>{{ $slot->label() }}</span></label>
                    @endforeach
                    @error('slots')<span class="field-error" id="slots-error">{{ $message }}</span>@enderror
                </fieldset>

                <x-field name="comment" type="textarea" label="Комментарий" maxlength="1000" hint="Необязательно, до 1000 символов" />

                <div class="field @error('consent') has-error @enderror">
                    <label class="choice"><input type="checkbox" name="consent" value="1" required @checked(old('consent')) @error('consent') aria-describedby="consent-error" @enderror><span>Я согласен(на) на обработку персональных данных <span class="req" aria-hidden="true">*</span></span></label>
                    @error('consent')<span class="field-error" id="consent-error">{{ $message }}</span>@enderror
                </div>

                {{-- Поле-ловушка для ботов: скрыто от людей и программ чтения экрана --}}
                <div class="hp-field" aria-hidden="true">
                    <label for="website">Ваш сайт</label>
                    <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                </div>

                <div><button class="btn" type="submit">Отправить заявку</button></div>
                <p class="small muted">Это предварительная заявка. После рассмотрения координатор EcoCity свяжется с вами по электронной почте.</p>
            </form>
        @endauth
    </div>
</section>
@endsection
