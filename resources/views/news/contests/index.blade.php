@extends('news.layout')

@section('title', 'Dinámicas y concursos | Click 21 Noticias')
@section('meta_description', 'Participa en las dinámicas y rifas de negocios locales con Click 21 Noticias.')

@section('content')
    <section class="category-header site-wrap">
        <nav class="breadcrumbs" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Inicio</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Concursos</span>
        </nav>
        <span class="eyebrow">DINÁMICAS CON NEGOCIOS LOCALES</span>
        <h1>Concursos y dinámicas<span>.</span></h1>
        <p>Regístrate para participar por premios de negocios locales que colaboran con nuestra comunidad en Click 21.</p>
    </section>

    <section class="latest-section site-wrap contest-list-section">
        <div class="section-title-row contest-list-heading">
            <div><span class="eyebrow">PARTICIPA</span><h2 id="current-contests-title">Disponibles ahora</h2></div>
        </div>

        <div class="contest-index-layout">
            <section class="contest-index-main" aria-labelledby="current-contests-title">
            <div class="contest-grid">
                @forelse($contests as $contest)
                    <article class="contest-card" data-reveal="up">
                        <a class="contest-card-media" href="{{ route('contests.show', $contest->slug) }}">
                            @if($contest->image_url)
                                <img src="{{ $contest->image_url }}" alt="{{ $contest->title }}" loading="lazy">
                            @else
                                <span class="image-placeholder" aria-hidden="true">C21</span>
                            @endif
                            <span class="contest-status-badge {{ $contest->isOpenForRegistration() ? 'is-open' : '' }}">{{ $contest->statusLabel() }}</span>
                        </a>
                        <div class="contest-card-body">
                            <span class="eyebrow">{{ $contest->sponsor_name }}</span>
                            <h2><a href="{{ route('contests.show', $contest->slug) }}">{{ $contest->title }}</a></h2>
                            <p class="contest-prize"><strong>Premio:</strong> {{ $contest->prize }}</p>
                            <div class="contest-card-meta">
                                <span>{{ $contest->entries_count }} {{ $contest->entries_count === 1 ? 'registro' : 'registros' }}{{ $contest->max_entries ? ' / '.$contest->max_entries : '' }}</span>
                                @if($contest->ends_at)
                                    <span>Cierra {{ $contest->ends_at->translatedFormat('d M Y') }}</span>
                                @endif
                            </div>
                            <a class="read-link" href="{{ route('contests.show', $contest->slug) }}">
                                {{ $contest->isOpenForRegistration() ? 'Registrarme ahora' : 'Ver detalles' }} @include('components.icon', ['name' => 'arrow-right', 'size' => 15])
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="empty-note">No hay concursos abiertos en este momento. Consulta los resultados y dinámicas finalizadas.</p>
                @endforelse
            </div>
            <div class="pagination-wrap">{{ $contests->links() }}</div>
            </section>

            <aside class="contest-archive" aria-labelledby="contest-archive-title">
                <div class="contest-archive-heading">
                    <span class="eyebrow">HISTORIAL</span>
                    <h2 id="contest-archive-title">Resultados</h2>
                    <p>Explora dinámicas anteriores y consulta a sus ganadores.</p>
                </div>
                <ol class="contest-archive-list">
                    @forelse($finishedContests as $contest)
                        <li>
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
                    @empty
                        <li class="contest-archive-empty">Aún no hay dinámicas finalizadas.</li>
                    @endforelse
                </ol>
                @if($finishedContests->hasPages())
                    <div class="contest-archive-pagination">{{ $finishedContests->links() }}</div>
                @endif
            </aside>
        </div>
    </section>
@endsection
