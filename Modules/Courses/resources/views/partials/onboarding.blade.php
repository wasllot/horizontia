@if (!empty($onboarding))
    <section class="hz-card hz-dash__card st-onb" data-testid="onboarding" aria-labelledby="st-onb-title">
        <header class="hz-dash__cardhead">
            <div>
                <h2 id="st-onb-title">Tus primeros pasos</h2>
                <p>{{ $onboarding['done'] }} de {{ $onboarding['total'] }} listos · lo que sigue te lleva a tu primer certificado.</p>
            </div>
            <button type="button" class="hz-link st-linkbtn" wire:click="dismissOnboarding" data-testid="onboarding-dismiss">Ocultar</button>
        </header>
        <div class="st-bar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $onboarding['total'] }}" aria-valuenow="{{ $onboarding['done'] }}" aria-label="Primeros pasos completados"><i style="width: {{ round($onboarding['done'] / $onboarding['total'] * 100) }}%"></i></div>
        <ol class="st-steps">
            @foreach ($onboarding['steps'] as $step)
                @php $isNext = !$step['done'] && $step['key'] === $onboarding['next']; @endphp
                <li @class(['is-done' => $step['done'], 'is-next' => $isNext]) data-testid="onboarding-{{ $step['key'] }}">
                    <span class="st-steps__ico" aria-hidden="true">@if ($step['done'])<x-panel.icon name="check" />@else{{ $loop->iteration }}@endif</span>
                    <strong>{{ $step['title'] }}<span class="hz-sr">{{ $step['done'] ? ' (hecho)' : ' (pendiente)' }}</span></strong>
                    <small>{{ $step['hint'] }}</small>
                    @if ($isNext)<a class="hz-btn hz-btn--sm" href="{{ $step['url'] }}">{{ $step['cta'] }}</a>@endif
                </li>
            @endforeach
        </ol>
    </section>
@endif
