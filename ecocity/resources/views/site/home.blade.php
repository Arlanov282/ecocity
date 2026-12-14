@extends('layouts.app')
@section('public', true)
@section('title', 'Чистый город начинается с тебя')
@section('description', 'EcoCity объединяет жителей Астаны, которые хотят видеть город чистым и зелёным. Уборка парков, скверов, улиц и берегов водоёмов в командах волонтёров.')

@section('content')
<section class="hero">
    <div class="container hero__inner">
        <div class="hero__text">
            <p class="hero__kicker">Чистый город · Зелёное будущее</p>
            <h1>Сделаем наш город чище вместе</h1>
            <p class="hero__lead">EcoCity объединяет неравнодушных жителей, которые хотят видеть город чистым и зелёным. Присоединяйтесь к уборке парков, скверов и берегов водоёмов — каждый час вашего времени делает городскую среду лучше.</p>
            <div class="hero__actions">
                <a class="button button--accent" href="{{ $cta['url'] }}">{{ $cta['label'] }}</a>
                <a class="button button--ghost" href="{{ route('events.index') }}">Смотреть мероприятия</a>
            </div>
        </div>
    </div>
</section>

<section class="section" aria-labelledby="mission-title">
    <div class="container split">
        <div>
            <h2 id="mission-title" class="section-title">Наша миссия</h2>
            <p class="lead">Мы создаём сообщество людей, которым не всё равно, каким будет их город. Наша миссия — сделать заботу об окружающей среде ежедневной привычкой каждого жителя, а участие в экологических инициативах — простым и доступным.</p>
        </div>
        <div>
            <h3 class="subtitle">Цели компании</h3>
            <ul class="check-list">
                <li>Регулярно очищать от мусора парки, скверы, улицы и берега водоёмов.</li>
                <li>Вовлекать в экологические инициативы жителей всех возрастов.</li>
                <li>Увеличивать количество зелёных насаждений в городе.</li>
                <li>Формировать культуру раздельного сбора отходов.</li>
            </ul>
        </div>
    </div>
</section>

<section class="section section--mint" aria-labelledby="benefits-title">
    <div class="container">
        <h2 id="benefits-title" class="section-title">Почему стоит присоединиться</h2>
        <ul class="benefits">
            @foreach ([
                ['sprout', 'Реальный результат', 'Уже после первой уборки вы увидите, как меняется любимое место в городе.'],
                ['team', 'Новые друзья', 'Работайте в команде единомышленников и знакомьтесь с людьми, которые разделяют ваши интересы.'],
                ['clock', 'Гибкий график', 'Выбирайте мероприятия в будни или выходные, утром или вечером.'],
                ['check', 'Опыт и сертификаты', 'Получайте сертификат волонтёра и подтверждённые волонтёрские часы.'],
                ['trash-bag', 'Всё необходимое на месте', 'Перчатки, мешки, инвентарь и инструктаж по технике безопасности выдаются на месте.'],
                ['heart', 'Забота о будущем', 'Вы делаете город лучше для себя, своих близких и будущих поколений.'],
            ] as [$icon, $title, $text])
                <li class="benefit">
                    <img src="{{ asset('images/icons/'.$icon.'.svg') }}" alt="" width="48" height="48">
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<section class="section" aria-labelledby="upcoming-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 id="upcoming-title" class="section-title">Ближайшие мероприятия</h2>
                <p>Выберите мероприятие и примите участие вместе с командой EcoCity.</p>
            </div>
            <a class="link-arrow" href="{{ route('events.index') }}">Все мероприятия</a>
        </div>
        @if ($upcoming->isEmpty())
            <p class="empty">Сейчас нет мероприятий с открытой регистрацией. Загляните позже — мы регулярно добавляем новые акции.</p>
        @else
            <div class="cards-grid">
                @foreach ($upcoming as $event)
                    <x-event-card :event="$event" />
                @endforeach
            </div>
        @endif
    </div>
</section>

<x-stats :stats="$stats" />

@guest
<section class="section cta-block" aria-labelledby="cta-title">
    <div class="container cta-block__inner">
        <img src="{{ asset('images/volunteer.jpg') }}" alt="Волонтёры EcoCity с мешками для мусора в парке" width="600" height="400" loading="lazy">
        <div>
            <h2 id="cta-title" class="section-title">Готовы изменить город к лучшему?</h2>
            <p>Заполните короткую заявку, создайте команду или присоединитесь к существующей и выходите на первую уборку уже в эти выходные.</p>
            <a class="button button--accent" href="{{ route('volunteer') }}">Подать заявку</a>
        </div>
    </div>
</section>
@endguest
@endsection
