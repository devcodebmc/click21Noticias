<li data-contest-history-item>
    <a class="contest-archive-link" href="{{ route('contests.show', $contest->slug) }}">
        <span class="contest-archive-meta">
            <span class="contest-archive-status">{{ $contest->statusLabel() }}</span>
            @if($contest->closed_at ?? $contest->ends_at)
                <time>{{ ($contest->closed_at ?? $contest->ends_at)->translatedFormat('d M Y') }}</time>
            @endif
        </span>
        <strong>{{ $contest->title }}</strong>
        <span>{{ $contest->sponsor_name }} · {{ $contest->prize }}</span>
        @if($contest->is_closed && $contest->winner)
            <span class="contest-archive-winner">
                <span class="contest-archive-winner-label">Ganador</span>
                <span class="contest-archive-winner-name">{{ $contest->winner->participant_name }}</span>
                <span class="contest-archive-winner-icon" aria-hidden="true">@include('components.icon', ['name' => 'star', 'size' => 12])</span>
            </span>
            <span class="contest-archive-winner-social">{{ $contest->winner->socialNetworkLabel() }}: {{ $contest->winner->facebook_handle ?: 'No registrado' }}</span>
        @endif
    </a>
</li>
