@if(($paginator['last_page'] ?? 1) > 1)
@php($links = collect($paginator['links'] ?? [])->filter(fn($l) => trim($l['label']) !== ''))
<nav class="pagination" aria-label="Pagination">
    @foreach($links as $l)
        @php($label = trim($l['label']))
        @if($label === 'pagination.previous')
            @if($l['url'])<a href="{{ $l['url'] }}" rel="prev">← Précédent</a>@else<span class="desactive">← Précédent</span>@endif
        @elseif($label === 'pagination.next')
            @if($l['url'])<a href="{{ $l['url'] }}" rel="next">Suivant →</a>@else<span class="desactive">Suivant →</span>@endif
        @elseif(is_numeric($label))
            @if($l['active'])<span class="actif">{{ $label }}</span>
            @elseif($l['url'])<a href="{{ $l['url'] }}">{{ $label }}</a>
            @else<span class="desactive">{{ $label }}</span>@endif
        @endif
    @endforeach
    <span class="info">{{ $paginator['total'] ?? 0 }} élément(s) — page {{ $paginator['current_page'] ?? 1 }}/{{ $paginator['last_page'] ?? 1 }}</span>
</nav>
@endif
