@extends('admin.layout')

@section('title', 'Dinámicas y concursos')

@section('content')
    <div class="admin-page-heading">
        <div>
            <span class="eyebrow">NEGOCIOS LOCALES Y SEGUIDORES</span>
            <h1>Dinámicas y concursos</h1>
            <p>Organiza promociones con negocios locales, controla vigencia y cupo, y elige al ganador en vivo.</p>
        </div>
        <a class="button button-red" href="{{ route('admin.contests.create') }}">@include('components.icon', ['name' => 'plus', 'size' => 15]) Nueva dinámica</a>
    </div>

    <div class="admin-list-toolbar contest-list-toolbar">
        <span class="field-hint">{{ $contests->total() }} {{ $contests->total() === 1 ? 'resultado' : 'resultados' }}</span>
        @include('admin.partials.search-form', [
            'action' => route('admin.contests.index'),
            'clearUrl' => route('admin.contests.index'),
            'inputId' => 'contest-search',
            'label' => 'Buscar concursos',
            'placeholder' => 'Nombre, negocio o premio',
            'search' => $search,
        ])
    </div>

    @if($contests->isEmpty())
        <section class="admin-panel empty-admin">
            <h2>{{ $search !== '' ? 'No encontramos concursos con esa búsqueda.' : 'Aún no hay dinámicas creadas.' }}</h2>
            <p>{{ $search !== '' ? 'Prueba con otro nombre, negocio o premio.' : 'Crea un concurso con algún negocio local para que tus seguidores se registren.' }}</p>
            @if($search !== '')
                <a class="button button-outline" href="{{ route('admin.contests.index') }}">Limpiar búsqueda</a>
            @else
                <a class="button button-red" href="{{ route('admin.contests.create') }}">Crear dinámica @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
            @endif
        </section>
    @else
        <div class="admin-contests-grid">
            @foreach($contests as $contest)
                @php
                    $percent = $contest->max_entries
                        ? min(100, (int) round(($contest->entries_count / $contest->max_entries) * 100))
                        : null;
                @endphp
                <article class="admin-panel admin-contest-card">
                    <div class="admin-contest-media">
                        @if($contest->image_url)
                            <img src="{{ $contest->image_url }}" alt="{{ $contest->title }}" loading="lazy">
                        @else
                            <span class="image-placeholder" aria-hidden="true">C21</span>
                        @endif
                        <span class="contest-status-badge {{ $contest->isOpenForRegistration() ? 'is-open' : '' }}">
                            {{ $contest->winner_entry_id && !$contest->is_closed ? 'Ganador preliminar' : $contest->statusLabel() }}
                        </span>
                    </div>

                    <div class="admin-contest-body">
                        <div class="admin-contest-top">
                            <span class="eyebrow">{{ $contest->sponsor_name }}</span>
                            @if($contest->is_closed)
                                <span class="type-pill">Cerrado</span>
                            @else
                                <form action="{{ route('admin.contests.status', $contest) }}" method="post" class="status-inline-form">
                                    @csrf @method('PATCH')
                                    <button
                                        class="status-toggle {{ $contest->is_active ? 'is-published' : 'is-draft' }}"
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $contest->is_active ? 'true' : 'false' }}"
                                        title="{{ $contest->is_active ? 'Pausar dinámica' : 'Activar dinámica' }}"
                                    >
                                        <span class="status-toggle-track" aria-hidden="true"></span>
                                        <span class="status-toggle-copy">{{ $contest->is_active ? 'Activa' : 'Pausada' }}</span>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <h2>{{ $contest->title }}</h2>
                        <p class="admin-contest-prize"><strong>Premio:</strong> {{ $contest->prize }}</p>

                        <div class="admin-contest-stats">
                            <div class="admin-contest-stat-row">
                                <span>Participantes</span>
                                <strong>{{ $contest->entries_count }}{{ $contest->max_entries ? ' / '.$contest->max_entries : ' (Sin límite)' }}</strong>
                            </div>
                            @if($percent !== null)
                                <div class="contest-progress" aria-hidden="true">
                                    <span style="width: {{ $percent }}%"></span>
                                </div>
                            @endif
                            <div class="admin-contest-stat-row">
                                <span>Vigencia</span>
                                <strong>{{ $contest->ends_at ? $contest->ends_at->translatedFormat('d M Y · H:i') : 'Sin límite' }}</strong>
                            </div>
                        </div>

                        @if($contest->winner)
                            <div class="admin-contest-winner">
                                <span>Ganador:</span>
                                <strong>{{ $contest->winner->participant_name }} ({{ $contest->winner->ticket_code }})</strong>
                                <span>{{ $contest->winner->socialNetworkLabel() }}: {{ $contest->winner->facebook_handle ?: 'No registrado' }}</span>
                            </div>
                        @endif

                        <div class="admin-contest-actions">
                            <a class="button button-red" href="{{ route('admin.contests.draw', $contest) }}">
                                @include('components.icon', ['name' => 'star', 'size' => 14]) {{ $contest->is_closed ? 'Ver resultado' : 'Ruleta / Tómbola' }}
                            </a>
                            <div class="admin-contest-subactions">
                                <a class="icon-action" href="{{ route('contests.show', $contest->slug) }}" target="_blank" rel="noopener">Ver</a>
                                @if(!$contest->is_closed)
                                    <a class="icon-action" href="{{ route('admin.contests.edit', $contest) }}">Editar</a>
                                @else
                                    <span class="field-hint" style="margin:0;">Bloqueado</span>
                                @endif
                                <form action="{{ route('admin.contests.destroy', $contest) }}" method="post" data-confirm="¿Eliminar la dinámica «{{ $contest->title }}» y todos sus registros?">
                                    @csrf @method('DELETE')
                                    <button class="icon-action icon-action-danger" type="submit">Eliminar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $contests->links() }}</div>
    @endif
@endsection
