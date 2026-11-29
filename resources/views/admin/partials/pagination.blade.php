{{--
    Pagination des listes (toujours affichée dès qu'il y a un élément, même sur une seule page).
    Paramètre : $pages (LengthAwarePaginator).
--}}
@if($pages->total() > 0)
    @php
        $courante = $pages->currentPage();
        $derniere = $pages->lastPage();
        $debut = max(1, $courante - 2);
        $fin = min($derniere, $courante + 2);
    @endphp
    <nav class="adm-pagination" aria-label="Pagination">
        <span>
            <strong>{{ $pages->firstItem() }}–{{ $pages->lastItem() }}</strong>
            sur <strong>{{ $pages->total() }}</strong>
            · page {{ $courante }} / {{ $derniere }}
        </span>
        <div class="adm-pagination__nav">
            @if($pages->onFirstPage())
                <span class="adm-pagination__lien adm-pagination__lien--off" aria-disabled="true"><x-icon name="chevron-left" size="sm" /></span>
            @else
                <a href="{{ $pages->previousPageUrl() }}" class="adm-pagination__lien" title="Page précédente" rel="prev"><x-icon name="chevron-left" size="sm" /></a>
            @endif

            @if($debut > 1)
                <a href="{{ $pages->url(1) }}" class="adm-pagination__lien">1</a>
                @if($debut > 2)<span class="adm-pagination__ellipse">…</span>@endif
            @endif

            @foreach($pages->getUrlRange($debut, $fin) as $numero => $url)
                @if($numero === $courante)
                    <span class="adm-pagination__lien adm-pagination__lien--actif" aria-current="page">{{ $numero }}</span>
                @else
                    <a href="{{ $url }}" class="adm-pagination__lien">{{ $numero }}</a>
                @endif
            @endforeach

            @if($fin < $derniere)
                @if($fin < $derniere - 1)<span class="adm-pagination__ellipse">…</span>@endif
                <a href="{{ $pages->url($derniere) }}" class="adm-pagination__lien">{{ $derniere }}</a>
            @endif

            @if($pages->hasMorePages())
                <a href="{{ $pages->nextPageUrl() }}" class="adm-pagination__lien" title="Page suivante" rel="next"><x-icon name="chevron-right" size="sm" /></a>
            @else
                <span class="adm-pagination__lien adm-pagination__lien--off" aria-disabled="true"><x-icon name="chevron-right" size="sm" /></span>
            @endif
        </div>
    </nav>
@endif
