@php /** @var \Carbon\Carbon $at */ @endphp
<span class="st-date" aria-hidden="true"><b>{{ $at->format('j') }}</b><small>{{ str_replace('.', '', $at->copy()->locale('es')->translatedFormat('M')) }}</small></span>
