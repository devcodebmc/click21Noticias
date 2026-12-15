@extends('admin.layout')

@section('title', 'Banners')

@section('content')
    <div class="admin-page-heading">
        <div>
            <span class="eyebrow">PATROCINIOS LOCALES</span>
            <h1>Banners publicitarios</h1>
            <p>Administra anuncios vigentes, activa o pausa su visibilidad y elige dónde aparecen en la portada.</p>
        </div>
        <a class="button button-red" href="{{ route('admin.banners.create') }}">@include('components.icon', ['name' => 'plus', 'size' => 15]) Nuevo banner</a>
    </div>

    <section class="admin-panel admin-record-panel">
        <div class="panel-heading">
            <div><span class="eyebrow">LISTADO VIGENTE</span><h2>Banners registrados</h2></div>
            @include('admin.partials.search-form', [
                'action' => route('admin.banners.index'),
                'clearUrl' => route('admin.banners.index'),
                'inputId' => 'banner-search',
                'label' => 'Buscar banners',
                'placeholder' => 'Título, sección o URL de destino',
                'search' => $search,
            ])
        </div>
        <p class="field-hint banner-list-hint">Activa o desactiva si aparece en el sitio desde el interruptor.</p>
        <div class="admin-record-list">
            @forelse($banners as $banner)
                <article class="admin-record-card banner-record-card">
                    <div class="admin-record-primary">
                        <img class="admin-record-image" src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy">
                        <div class="admin-record-copy">
                            <strong class="admin-record-title">{{ $banner->title }}</strong>
                            <small>{{ $banner->target_url ?: 'Sin enlace de destino' }}</small>
                            <span class="admin-record-badges">
                                <span class="type-pill {{ $banner->placement === 'full_width' ? 'is-reportaje' : ($banner->placement === 'home_square' ? 'is-banner-placement' : '') }}">{{ match ($banner->placement) {
                                    'full_width' => 'Ancho completo',
                                    'home_square' => 'Lateral de portada',
                                    default => 'Grid de sección',
                                } }}</span>
                            </span>
                        </div>
                    </div>
                    <dl class="admin-record-details">
                        <div><dt>Ubicación</dt><dd>{{ match ($banner->placement) {
                            'full_width' => 'Debajo de Más noticias',
                            'home_square' => 'Junto a noticia principal',
                            default => $banner->section?->name ?? 'Sin sección',
                        } }}</dd></div>
                        <div>
                            <dt>Vigencia</dt>
                            <dd>
                                @if($banner->expires_at)
                                    <span class="type-pill {{ $banner->isExpired() ? 'is-reportaje' : '' }}">{{ $banner->isExpired() ? 'Vencido · ' : 'Hasta ' }}{{ $banner->expires_at->translatedFormat('d M Y · H:i') }}</span>
                                @else
                                    <span>Sin límite</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Visibilidad</dt>
                            <dd>
                                <form action="{{ route('admin.banners.status', $banner) }}" method="post" class="status-inline-form">
                                    @csrf @method('PATCH')
                                    <button
                                        class="status-toggle {{ $banner->is_active ? 'is-published' : 'is-draft' }}"
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $banner->is_active ? 'true' : 'false' }}"
                                        aria-label="{{ $banner->is_active ? 'Ocultar' : 'Mostrar' }} {{ $banner->title }}"
                                    >
                                        <span class="status-toggle-track" aria-hidden="true"></span>
                                        <span class="status-toggle-copy">{{ $banner->is_active ? 'Visible' : 'Oculto' }}</span>
                                    </button>
                                </form>
                            </dd>
                        </div>
                    </dl>
                    <div class="admin-record-actions">
                        <a class="icon-action" href="{{ route('admin.banners.edit', $banner) }}">Editar</a>
                        <form action="{{ route('admin.banners.destroy', $banner) }}" method="post" data-confirm="¿Eliminar el banner «{{ $banner->title }}»?">
                            @csrf @method('DELETE')
                            <button class="icon-action icon-action-danger" type="submit">Eliminar</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="empty-admin">
                    <h2>{{ $search !== '' ? 'No encontramos banners con esa búsqueda.' : 'Aún no hay banners registrados.' }}</h2>
                    <p>{{ $search !== '' ? 'Prueba con otro título, sección o URL.' : 'Crea el primer anuncio local para mostrarlo en la portada, en una sección o a ancho completo.' }}</p>
                    @if($search !== '')
                        <a class="button button-outline" href="{{ route('admin.banners.index') }}">Limpiar búsqueda</a>
                    @else
                        <a class="button button-red" href="{{ route('admin.banners.create') }}">Crear banner @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
                    @endif
                </div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $banners->links() }}</div>
    </section>

    @if($sections->isNotEmpty())
        <div class="organize-toolbar">
            <div><span class="drag-symbol" aria-hidden="true">@include('components.icon', ['name' => 'grip', 'size' => 17])</span><span>Arrastra cualquier banner en el esquema de cada grid para elegir su posición exacta frente a las noticias.</span></div>
            <button class="button button-red" type="button" data-save-banner-grid data-endpoint="{{ route('admin.banners.positions') }}">Guardar posiciones @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</button>
        </div>

        <div class="banner-grid-organizer">
            @foreach($sections as $section)
                @php
                    $gridType = $section->grid_type ?: 'standard';
                    $gridLabel = $gridTypes[$gridType] ?? 'Clásico';
                    $schematicItems = collect()
                        ->concat($section->articles->map(fn ($article) => ['type' => 'article', 'position' => (int) ($article->pivot->position ?? 0), 'model' => $article]))
                        ->concat($section->banners->map(fn ($banner) => ['type' => 'banner', 'position' => (int) $banner->position, 'model' => $banner]))
                        ->sortBy('position')
                        ->values();
                @endphp
                <section class="admin-panel section-drop-panel" style="padding: 18px;">
                    <header class="drop-panel-heading" style="padding: 0 0 14px;">
                        <div>
                            <span class="eyebrow">ESQUEMA DEL GRID · {{ mb_strtoupper($gridLabel) }}</span>
                            <h2>{{ $section->name }}</h2>
                        </div>
                        <span class="section-item-count">{{ $schematicItems->count() }} espacios</span>
                    </header>

                    <div class="schematic-grid schematic-grid-{{ $gridType }}" data-banner-schematic-zone data-section-id="{{ $section->id }}">
                        @forelse($schematicItems as $item)
                            @if($item['type'] === 'banner')
                                @php $b = $item['model']; @endphp
                                <article class="schematic-tile schematic-tile-banner {{ $b->is_active ? '' : 'is-inactive' }}" data-schematic-item data-item-type="banner" data-item-id="{{ $b->id }}" data-title="{{ $b->title }}" data-image="{{ $b->image_url }}">
                                    <span class="drag-symbol" data-schematic-handle aria-hidden="true">@include('components.icon', ['name' => 'grip', 'size' => 15])</span>
                                    <img src="{{ $b->image_url }}" alt="{{ $b->title }}" draggable="false">
                                    <div class="schematic-tile-copy">
                                        <span class="schematic-tag is-banner">BANNER{{ $b->is_active ? '' : ' · OCULTO' }}</span>
                                        <strong>{{ $b->title }}</strong>
                                    </div>
                                </article>
                            @else
                                @php $a = $item['model']; @endphp
                                <article class="schematic-tile schematic-tile-sketch" data-schematic-item data-item-type="article" data-item-id="{{ $a->id }}" data-title="Espacio de noticia">
                                    <span class="drag-symbol" data-schematic-handle aria-hidden="true">@include('components.icon', ['name' => 'grip', 'size' => 15])</span>
                                    <div class="schematic-sketch-thumb" aria-hidden="true"></div>
                                    <div class="schematic-sketch-lines" aria-hidden="true">
                                        <span></span>
                                        <span class="is-short"></span>
                                    </div>
                                    <span class="schematic-tag">NOTICIA (BOCETO)</span>
                                </article>
                            @endif
                        @empty
                            <p class="drop-hint">Aún no hay noticias ni banners en esta sección. Arrastra un banner aquí o asigna noticias en Portada y secciones.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
