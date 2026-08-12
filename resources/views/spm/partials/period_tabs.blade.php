<ul class="nav nav-tabs mb-3">
    @foreach (['TW1','TW2','TW3','TW4','annual'] as $p)
        @php
            $label = $p === 'annual' ? 'Tahunan' : $p;
            $existing = $existingReports->get($p);
            $isActive = $activePeriod === $p;
        @endphp
        <li class="nav-item">
            @if ($existing)
                <a class="nav-link {{ $isActive ? 'active' : '' }} text-success"
                   href="{{ route('spm.edit', $existing->id) }}">
                    {{ $label }} &#10003;
                </a>
            @else
                <a class="nav-link {{ $isActive ? 'active' : '' }}"
                   href="{{ route('spm.create', $item->id) }}?period={{ $p }}">
                    {{ $label }}
                </a>
            @endif
        </li>
    @endforeach
</ul>
