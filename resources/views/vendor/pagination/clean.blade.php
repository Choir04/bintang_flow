@if ($paginator->hasPages())
    <nav class="pg-nav" role="navigation" aria-label="Navigasi halaman">
        <div class="pg-info tabular">
            Menampilkan <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
            dari <strong>{{ $paginator->total() }}</strong> data
        </div>
        <div class="pg-links">
            @if ($paginator->onFirstPage())
                <span class="pg-btn pg-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
            @else
                <a class="pg-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Sebelumnya</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pg-ellipsis">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pg-btn pg-active tabular" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="pg-btn tabular" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="pg-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &rsaquo;</a>
            @else
                <span class="pg-btn pg-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
