@extends('admin.layout')

@section('title', 'Noticias')

@section('content')
    @php
        $typeQuery = array_filter(['tipo' => $typeFilter], fn ($value) => $value !== null && $value !== '');
    @endphp
    <div class="admin-page-heading">
        <div><span class="eyebrow">TU REDACCIÓN, EN UN SOLO LUGAR</span><h1>Noticias</h1><p>Escribe una nueva historia o encuentra una que quieras editar.</p></div>
        @can('create', \App\Models\Article::class)
            <a class="button button-red" href="{{ route('admin.articles.create') }}">@include('components.icon', ['name' => 'plus', 'size' => 15]) Escribir noticia</a>
        @endcan
    </div>
    @can('manage-editorial')
        <section class="stats-grid" aria-label="Resumen editorial">
            <article class="stat-card"><span>Historias totales</span><strong>{{ $counts['articles'] }}</strong><small>En tu redacción</small></article>
            <article class="stat-card"><span>Reportajes</span><strong>{{ $counts['reportajes'] }}</strong><small><a class="stat-link" href="{{ route('admin.dashboard', ['tipo' => 'reportajes']) }}">Ver reportajes</a></small></article>
            <article class="stat-card"><span>Publicadas</span><strong>{{ $counts['published'] }}</strong><small>Visibles en el sitio</small></article>
            <article class="stat-card"><span>Programadas</span><strong>{{ $counts['scheduled'] }}</strong><small>Se publicarán automáticamente</small></article>
            <article class="stat-card"><span>Borradores</span><strong>{{ $counts['drafts'] }}</strong><small>Esperando su momento</small></article>
            <article class="stat-card"><span>Secciones temáticas</span><strong>{{ $counts['categories'] }}</strong><small>Con página propia</small></article>
            <article class="stat-card"><span>Boletín</span><strong>{{ $counts['subscribers'] }}</strong><small><a class="stat-link" href="{{ route('admin.newsletter.index') }}">Suscriptores</a></small></article>
        </section>
    @endcan
    <section class="admin-panel">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">CENTRO DE CONTENIDO</span>
                <h2>{{ auth()->user()->hasRole('author') ? 'Mis borradores y notas' : 'Noticias y reportajes del sitio' }}</h2>
            </div>
            <div class="admin-list-toolbar">
                <div class="table-filter-pills" role="navigation" aria-label="Filtrar por tipo">
                    <a class="filter-pill {{ !$typeFilter ? 'is-active' : '' }}" href="{{ route('admin.dashboard', $search !== '' ? ['q' => $search] : []) }}">Todas</a>
                    <a class="filter-pill {{ $typeFilter === 'noticias' ? 'is-active' : '' }}" href="{{ route('admin.dashboard', array_merge(['tipo' => 'noticias'], $search !== '' ? ['q' => $search] : [])) }}">Noticias</a>
                    <a class="filter-pill {{ $typeFilter === 'reportajes' ? 'is-active' : '' }}" href="{{ route('admin.dashboard', array_merge(['tipo' => 'reportajes'], $search !== '' ? ['q' => $search] : [])) }}">Reportajes</a>
                </div>
                @include('admin.partials.search-form', [
                    'action' => route('admin.dashboard'),
                    'clearUrl' => route('admin.dashboard', $typeQuery),
                    'hiddenInputs' => ['tipo' => $typeFilter],
                    'inputId' => 'article-search',
                    'label' => 'Buscar noticias y reportajes',
                    'placeholder' => 'Título, autor, sección o palabra clave',
                    'search' => $search,
                ])
                @can('manage-editorial')<a class="text-link" href="{{ route('admin.organize') }}">Organizar portada @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>@endcan
            </div>
        </div>
        <div class="admin-record-list">
            @forelse($articles as $article)
                <article class="admin-record-card article-record-card">
                    <div class="admin-record-primary">
                        @if($article->featured_image)<img class="admin-record-image" src="{{ $article->featured_image_url }}" alt="" loading="lazy">@else<span class="admin-record-image admin-record-placeholder">C21</span>@endif
                        <div class="admin-record-copy">
                            <strong class="admin-record-title">{{ $article->title }}</strong>
                            <small>{{ $article->author_name ?: ($article->author?->name ?? 'Redacción Click 21') }} · /noticias/{{ $article->slug }}</small>
                            <span class="admin-record-badges">
                                <span class="type-pill {{ $article->is_reportaje ? 'is-reportaje' : '' }}">{{ $article->is_reportaje ? 'Reportaje' : 'Noticia' }}</span>
                                @if($article->hasVideo())
                                    <span class="type-pill is-video">{{ $article->video_source === 'upload' ? 'Video local' : 'Video URL' }}</span>
                                @endif
                            </span>
                        </div>
                    </div>
                    <dl class="admin-record-details">
                        <div><dt>Sección</dt><dd>{{ $article->category?->name ?? 'Sin sección' }}</dd></div>
                        <div>
                            <dt>Estado</dt>
                            <dd>
                                @can('changeStatus', $article)
                                    <form action="{{ route('admin.articles.status', $article) }}" method="post" class="status-inline-form">
                                        @csrf @method('PATCH')
                                        <button
                                            class="status-toggle {{ $article->status === 'published' ? 'is-published' : 'is-draft' }}"
                                            type="submit"
                                            name="status"
                                            value="{{ $article->status === 'published' ? 'draft' : 'published' }}"
                                            role="switch"
                                            aria-checked="{{ $article->status === 'published' ? 'true' : 'false' }}"
                                            aria-label="{{ $article->isScheduled() ? 'Programada. Cancelar publicación' : ($article->status === 'published' ? 'Publicada. Cambiar a borrador' : 'Borrador. Publicar noticia') }}: {{ $article->title }}"
                                            title="{{ $article->isScheduled() ? 'Cancelar publicación programada' : ($article->status === 'published' ? 'Cambiar a borrador' : 'Publicar noticia') }}"
                                        >
                                            <span class="status-toggle-track" aria-hidden="true"></span>
                                            <span class="status-toggle-copy">{{ $article->isScheduled() ? 'Programada' : ($article->status === 'published' ? 'Publicada' : 'Borrador') }}</span>
                                        </button>
                                        @if($article->isScheduled())
                                            <small>Se publicará {{ $article->published_at->translatedFormat('d M Y, H:i') }}</small>
                                        @endif
                                    </form>
                                @else
                                    <span class="status-pill {{ $article->status === 'published' ? 'status-published' : 'status-draft' }}">{{ $article->isScheduled() ? 'Programada' : ($article->status === 'published' ? 'Publicada' : 'Borrador') }}</span>
                                    @if($article->isScheduled())<small>Se publicará {{ $article->published_at->translatedFormat('d M Y, H:i') }}</small>@endif
                                @endcan
                            </dd>
                        </div>
                        <div>
                            <dt>Portada</dt>
                            <dd>
                                @if($article->is_featured)
                                    <span class="feature-list-state is-active" role="img" aria-label="Noticia principal: {{ $article->title }}" title="Noticia principal">@include('components.icon', ['name' => 'star', 'size' => 16])</span>
                                @elseif($article->status === 'published' && auth()->user()->can('manage-editorial'))
                                    <form action="{{ route('admin.articles.feature', $article) }}" method="post">
                                        @csrf @method('PATCH')
                                        <button class="feature-list-action" type="submit" aria-label="Hacer noticia principal: {{ $article->title }}" title="Hacer principal">@include('components.icon', ['name' => 'star', 'size' => 16])</button>
                                    </form>
                                @else
                                    <span class="feature-list-state is-inactive" role="img" aria-label="No es noticia principal: {{ $article->title }}" title="{{ $article->status === 'published' ? 'No es noticia principal' : 'Publica la noticia para poder destacarla' }}">@include('components.icon', ['name' => 'star', 'size' => 16])</span>
                                @endif
                            </dd>
                        </div>
                        <div><dt>Actualizada</dt><dd>{{ $article->updated_at->translatedFormat('d M Y') }}</dd></div>
                    </dl>
                    <div class="admin-record-actions">
                        @can('update', $article)<a class="icon-action" href="{{ route('admin.articles.edit', $article) }}" aria-label="Editar {{ $article->title }}">Editar</a>@endcan
                        @can('delete', $article)
                            <form action="{{ route('admin.articles.destroy', $article) }}" method="post" data-confirm="¿Quieres eliminar esta noticia? Esta acción no se puede deshacer.">
                                @csrf @method('DELETE')<button class="icon-action icon-action-danger" type="submit">Eliminar</button>
                            </form>
                        @endcan
                    </div>
                </article>
            @empty
                <div class="empty-admin"><span class="empty-icon">@include('components.icon', ['name' => 'star', 'size' => 26])</span><h3>{{ $search !== '' ? 'No encontramos noticias con esa búsqueda.' : 'Tu próxima historia empieza aquí.' }}</h3><p>{{ $search !== '' ? 'Prueba con otro título, autor, sección o palabra clave.' : 'Escribe una noticia o revisa los cambios disponibles para tu perfil.' }}</p>@if($search !== '')<a class="button button-outline" href="{{ route('admin.dashboard', $typeQuery) }}">Limpiar búsqueda</a>@else @can('create', \App\Models\Article::class)<a class="button button-red" href="{{ route('admin.articles.create') }}">Escribir noticia @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>@endcan @endif</div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $articles->links() }}</div>
    </section>
@endsection
