<section id="top-noel" class="noel-ranking" data-noel-leaderboard
    data-url="{{ route('events.noel.leaderboard') }}" data-refresh-after="{{ max(1, $noelLeaderboard['next_refresh_at'] - now()->timestamp) }}"
    aria-labelledby="noel-ranking-title" aria-live="polite" aria-busy="false">
    @include('portal.partials.noel-leaderboard-content')
</section>
