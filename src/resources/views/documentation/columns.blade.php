{{-- `.pg-doc__columns`: spis bazowy, treść (zwijany spis treści na wąskim ekranie, artykuł, przełącznik stron
poprzednia/następna) i spis treści strony. Zmienne: Documentation\DocumentationScreen::data(). Renderowane przez
LiveColumnsRenderer (żywo) albo wcześniej przez `wiki:export` (zapisane jako statyczny artefakt, czytany przez
polygonu StaticColumnsRenderer). --}}
<div class="pg-doc__columns">
    <aside class="pg-doc__index" id="pg-doc-index">
        @include('polygon::documentation.partials.index')
    </aside>
    <main class="pg-doc__main" id="pg-doc-content" tabindex="-1">
        @if ($headings !== [])
            <details class="pg-doc__toc-inline">
                <summary>{{ text('polygon::documentation.toc') }}</summary>
                @include('polygon::documentation.partials.toc')
            </details>
        @endif
        <article class="pg-doc-content" lang="pl">
            {!! $html !!}
        </article>
        @if ($previous !== null || $next !== null)
            <nav class="pg-doc__pager" aria-label="{{ text('polygon::documentation.pager') }}">
                @if ($previous !== null)
                    <a href="{{ $previous['url'] }}" rel="prev"><span>{{ text('polygon::documentation.previous') }}</span>{{ $previous['title'] }}</a>
                @endif
                @if ($next !== null)
                    <a class="pg-doc__pager-next" href="{{ $next['url'] }}" rel="next"><span>{{ text('polygon::documentation.next') }}</span>{{ $next['title'] }}</a>
                @endif
            </nav>
        @endif
    </main>
    <aside class="pg-doc__toc">
        @if ($headings !== [])
            @include('polygon::documentation.partials.toc')
        @endif
    </aside>
</div>
