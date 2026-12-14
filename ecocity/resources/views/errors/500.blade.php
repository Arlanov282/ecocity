{{-- Самостоятельная страница без обращений к БД: должна отображаться, даже если база недоступна --}}
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ошибка сервера — EcoCity</title>
    <meta name="description" content="Что-то пошло не так. Попробуйте открыть страницу позже.">
    <meta name="robots" content="noindex">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <a class="skip-link" href="#content">Перейти к содержимому</a>
    <header class="site-header">
        <div class="container header-inner">
            <a class="logo" href="/"><img src="/images/ecocity-logo.svg" alt="EcoCity — на главную" width="168" height="48"></a>
        </div>
    </header>
    <main id="content" tabindex="-1">
        <section class="section error-page">
            <div class="container narrow panel center">
                <p class="error-code" aria-hidden="true">500</p>
                <h1>Ошибка сервера</h1>
                <p class="lead">Что-то пошло не так. Мы уже разбираемся — попробуйте позже.</p>
                <a class="button" href="/">На главную</a>
            </div>
        </section>
    </main>
    <footer class="site-footer">
        <div class="container footer-bottom">
            <p>© {{ date('Y') }} EcoCity. Все права защищены. · info@ecocity.kz · +7 (7172) 55-12-34</p>
        </div>
    </footer>
</body>
</html>
