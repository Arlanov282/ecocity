@props(['stats'])
<section class="section stats" aria-labelledby="stats-title">
    <div class="container">
        <h2 id="stats-title" class="section-title section-title--light">EcoCity в цифрах</h2>
        <dl class="stats-grid">
            <div class="stat"><dt>Волонтёров на платформе</dt><dd>{{ number_format($stats['users'], 0, ',', ' ') }}</dd></div>
            <div class="stat"><dt>Активных команд</dt><dd>{{ number_format($stats['teams'], 0, ',', ' ') }}</dd></div>
            <div class="stat"><dt>Проведённых мероприятий</dt><dd>{{ number_format($stats['events'], 0, ',', ' ') }}</dd></div>
            <div class="stat"><dt>Участий волонтёров</dt><dd>{{ number_format($stats['volunteers'], 0, ',', ' ') }}</dd></div>
        </dl>
    </div>
</section>
