@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Постраничная навигация">
        <ul>
            @if ($paginator->onFirstPage())
                <li><span class="page-link is-disabled" aria-disabled="true">← Назад</span></li>
            @else
                <li><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Назад</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="page-link is-disabled">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="page-link is-current" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="page-link" href="{{ $url }}" aria-label="Страница {{ $page }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Вперёд →</a></li>
            @else
                <li><span class="page-link is-disabled" aria-disabled="true">Вперёд →</span></li>
            @endif
        </ul>
        <p class="pagination__info">Показано {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} из {{ $paginator->total() }}</p>
    </nav>
@endif
