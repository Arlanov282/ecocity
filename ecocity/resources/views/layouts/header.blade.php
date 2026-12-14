@php($u = auth()->user())
@php($onMyTeam = isset($headerTeam) && $headerTeam && request()->routeIs('teams.show', 'teams.edit') && (int) optional(request()->route('team'))->id === (int) $headerTeam)
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="{{ route('home') }}">
            <img src="{{ asset('images/ecocity-logo.svg') }}" alt="EcoCity — на главную" width="168" height="48">
        </a>
        {{-- Мобильное меню работает без JavaScript: флажок + label, состояние :checked раскрывает навигацию --}}
        <input type="checkbox" id="nav-toggle" class="nav-checkbox">
        <label for="nav-toggle" class="nav-toggle__button"><span class="nav-toggle__icon" aria-hidden="true"></span><span>Меню</span></label>
        <nav class="main-nav" aria-label="Основная навигация">
                <ul>
                    <li><a href="{{ route('home') }}" {!! nav_current('home') !!}>Главная</a></li>
                    <li><a href="{{ route('about') }}" {!! nav_current('about') !!}>О компании</a></li>
                    <li><a href="{{ route('events.index') }}" {!! nav_current('events.*', 'reports.event*') !!}>Мероприятия</a></li>
                    @guest
                        <li><a href="{{ route('volunteer') }}" {!! nav_current('volunteer*') !!}>Как стать волонтёром</a></li>
                        <li><a href="{{ route('login') }}" {!! nav_current('login') !!}>Вход</a></li>
                        <li><a class="nav-cta" href="{{ route('register') }}" {!! nav_current('register') !!}>Регистрация</a></li>
                    @else
                        <li><a href="{{ route('teams.index') }}" {!! $onMyTeam ? '' : nav_current('teams.*') !!}>Команды</a></li>
                        @if ($headerTeam)
                            <li><a href="{{ route('teams.show', $headerTeam) }}" {!! $onMyTeam ? 'aria-current="page"' : '' !!}>Моя команда</a></li>
                        @endif
                        @if ($u->isAdmin())
                            <li><a href="{{ route('users.index') }}" {!! nav_current('users.*') !!}>Пользователи</a></li>
                            <li><a href="{{ route('applications.index') }}" {!! nav_current('applications.*') !!}>Заявки волонтёров @if ($pendingApplications)<span class="badge" aria-label="на рассмотрении: {{ $pendingApplications }}">{{ $pendingApplications }}</span>@endif</a></li>
                            <li><a href="{{ route('reports.index') }}" {!! nav_current('reports.index') !!}>Отчёты</a></li>
                            <li><a href="{{ route('audit.index') }}" {!! nav_current('audit.*') !!}>Журнал</a></li>
                        @endif
                        <li><a href="{{ route('notifications.index') }}" {!! nav_current('notifications.*') !!}>Уведомления @if ($unreadCount)<span class="badge" aria-label="непрочитанных: {{ $unreadCount }}">{{ $unreadCount }}</span>@endif</a></li>
                        <li><a href="{{ route('profile') }}" {!! nav_current('profile*', 'password.*') !!}>Профиль</a></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                                @csrf
                                <button type="submit" class="link-button">Выход</button>
                            </form>
                        </li>
                    @endguest
                </ul>
        </nav>
    </div>
</header>
