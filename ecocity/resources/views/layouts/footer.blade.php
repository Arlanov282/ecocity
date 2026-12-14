<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <img src="{{ asset('images/ecocity-logo-white.svg') }}" alt="EcoCity" width="168" height="48" loading="lazy">
            <p class="footer-tagline">Чистый город начинается с тебя</p>
        </div>
        <div>
            <h2 class="footer-title">Контакты</h2>
            <address>
                г. Астана, ул. Кенесары, 40, офис 12<br>
                <a href="tel:+77172551234">+7 (7172) 55-12-34</a><br>
                <a href="mailto:info@ecocity.kz">info@ecocity.kz</a><br>
                Пн–Пт, 09:00–18:00
            </address>
        </div>
        <nav aria-label="Разделы сайта">
            <h2 class="footer-title">Разделы</h2>
            <ul class="footer-links">
                <li><a href="{{ route('home') }}">Главная</a></li>
                <li><a href="{{ route('about') }}">О компании</a></li>
                <li><a href="{{ route('events.index') }}">Экологические мероприятия</a></li>
                <li><a href="{{ route('volunteer') }}">Как стать волонтёром</a></li>
            </ul>
        </nav>
        <div>
            <h2 class="footer-title">Мы в соцсетях</h2>
            <ul class="footer-links">
                <li><a href="https://instagram.com/" rel="noopener">Instagram</a></li>
                <li><a href="https://t.me/" rel="noopener">Telegram</a></li>
                <li><a href="https://youtube.com/" rel="noopener">YouTube</a></li>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>© {{ \App\Support\LocalTime::now()->year }} EcoCity. Все права защищены.</p>
    </div>
</footer>
