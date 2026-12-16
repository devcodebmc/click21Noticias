@extends('admin.layout')

@section('title', 'Portada y secciones')

@section('content')
    <div class="admin-page-heading">
        <div><span class="eyebrow">ELIGE QUÉ VE TU COMUNIDAD</span><h1>Portada y secciones</h1><p>La noticia principal ocupa su propio espacio y no se repite en ninguna sección.</p></div>
        <a class="button button-outline" href="{{ route('home') }}" target="_blank" rel="noopener">Vista previa @include('components.icon', ['name' => 'arrow-up-right', 'size' => 13])</a>
    </div>
    <div class="organize-toolbar">
        <div><span class="drag-symbol" aria-hidden="true">@include('components.icon', ['name' => 'grip', 'size' => 17])</span><span>Arrastra cualquier historia desde el icono ⋮⋮ hacia una sección o a la noticia principal.</span></div>
        <button class="button button-red" type="button" data-save-organization data-endpoint="{{ route('admin.organize.save') }}" data-featured="{{ $featuredArticle?->id ?? '' }}">Guardar portada @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</button>
    </div>
    <div class="organize-status" role="status" aria-live="polite" data-organization-status></div>
    <section class="featured-chooser admin-panel" aria-labelledby="featured-heading">
        <div class="featured-chooser-copy"><span class="eyebrow">EN LO MÁS ALTO DE LA PORTADA</span><h2 id="featured-heading">Noticia principal · solo una</h2><p>Esta historia abre la página de inicio. Elige otra con la estrella o arrástrala aquí para sustituirla.</p></div>
        <div class="featured-current" data-featured-target data-featured-dropzone data-article-id="{{ $featuredArticle?->id ?? '' }}" role="region" aria-label="Espacio de la noticia principal">
            <div class="featured-current-visual">
                <img class="featured-current-image" data-featured-image src="{{ $featuredArticle?->featured_image_url ?? '' }}" alt="" @if(!$featuredArticle || !$featuredArticle->featured_image_url) hidden @endif>
                <span class="featured-image-placeholder" data-featured-image-placeholder @if($featuredArticle?->featured_image_url) hidden @endif>
                    @include('components.icon', ['name' => 'image', 'size' => 20])
                    <small>Sin portada</small>
                </span>
                <span class="featured-current-mark" aria-hidden="true">@include('components.icon', ['name' => 'star', 'size' => 17])</span>
            </div>
            <div class="featured-current-copy" data-featured-copy>
                @if($featuredArticle)
                    <span class="featured-current-state">PRINCIPAL ACTUAL</span><strong>{{ $featuredArticle->title }}</strong><span>{{ $featuredArticle->featured_image_url ? 'No aparece en ninguna otra sección de la portada.' : 'Añade una imagen de portada para completar esta noticia principal.' }}</span>
                @else
                    <span class="featured-current-state">ESPACIO EXCLUSIVO</span><strong>Arrastra aquí una noticia</strong><span>También puedes elegirla con la estrella de la bandeja o desde el listado.</span>
                @endif
            </div>
        </div>
    </section>

    <section class="organize-layout" aria-label="Organizador de noticias">
        <div class="sections-column">
            @forelse($sections as $section)
                <section class="admin-panel section-drop-panel">
                    <header class="drop-panel-heading">
                        <span class="drag-symbol" aria-hidden="true">@include('components.icon', ['name' => 'grip', 'size' => 17])</span>
                        <div class="drop-panel-meta">
                            <div class="section-eyebrow-row">
                                <span class="eyebrow">SECCIÓN {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }} · {{ $section->is_active ? 'VISIBLE' : 'OCULTA' }}</span>
                                <span class="section-item-count" data-section-count="{{ $section->id }}">{{ $section->articles->count() + $section->banners->count() }} {{ ($section->articles->count() + $section->banners->count()) === 1 ? 'elemento' : 'elementos' }}</span>
                            </div>
                            <h2>{{ $section->name }}</h2>
                            <p class="section-drop-description">Arrastra noticias o banners y elige el diseño del grid.</p>
                        </div>
                        <div class="section-grid-picker">
                            <span class="grid-picker-title">Diseño del grid</span>
                            <div class="grid-picker-group" role="radiogroup" aria-label="Tipo de grid para {{ $section->name }}">
                                @foreach($gridTypes as $value => $label)
                                    @php $isSelected = ($section->grid_type ?: 'standard') === $value; @endphp
                                    <label class="grid-option">
                                        <input
                                            type="radio"
                                            class="sr-only"
                                            name="grid_type_{{ $section->id }}"
                                            value="{{ $value }}"
                                            data-section-grid="{{ $section->id }}"
                                            @checked($isSelected)
                                        >
                                        <span class="grid-option-box">
                                            <span class="grid-preview grid-preview-{{ $value }}" aria-hidden="true">
                                                @if($value === 'standard')
                                                    <i></i><i></i><i></i>
                                                @elseif($value === 'masonry')
                                                    <i class="tall"></i><i></i><i class="tall"></i><i></i>
                                                @elseif($value === 'bento')
                                                    <i class="hero"></i><i></i><i></i><i class="wide"></i>
                                                @elseif($value === 'asymmetric')
                                                    <i class="left"></i><i class="right"></i><i></i><i></i><i></i>
                                                @elseif($value === 'broken')
                                                    <i class="b1"></i><i class="b2"></i><i class="b3"></i>
                                                @elseif($value === 'showcase')
                                                    <i class="sh-top"></i><i class="sh-top"></i><i></i><i></i><i></i><i></i>
                                                @endif
                                            </span>
                                            <span class="grid-option-label">{{ $value === 'standard' ? 'Clásico' : ($value === 'broken' ? 'Broken' : $label) }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </header>
                    @php
                        $sectionItems = collect()
                            ->concat($section->articles->map(fn ($article) => ['type' => 'article', 'position' => (int) ($article->pivot->position ?? 0), 'model' => $article]))
                            ->concat($section->banners->map(fn ($banner) => ['type' => 'banner', 'position' => (int) $banner->position, 'model' => $banner]))
                            ->sortBy('position')
                            ->values();
                    @endphp
                    <div class="drop-zone" data-section-dropzone data-section-id="{{ $section->id }}" aria-label="Elementos de {{ $section->name }}">
                        @foreach($sectionItems as $item)
                            @if($item['type'] === 'banner')
                                @include('admin.partials.organize-banner-card', ['banner' => $item['model']])
                            @else
                                @include('admin.partials.organize-card', ['article' => $item['model']])
                            @endif
                        @endforeach
                        <p class="drop-hint" data-drop-hint @if($sectionItems->isNotEmpty()) hidden @endif>Suelta una noticia o banner aquí para añadirlo a esta sección.</p>
                    </div>
                </section>
            @empty
                <div class="admin-panel empty-admin"><h2>La portada empieza con una sección.</h2><p>Crea la primera en el panel de secciones y después arrastra tus historias favoritas.</p></div>
            @endforelse
            <section class="admin-panel banner-manager">
                <div class="panel-heading"><div><span class="eyebrow">ESTRUCTURA DE LA PORTADA</span><h2>Gestionar secciones de portada</h2></div></div>
                <p>Crea secciones y administra su nombre o visibilidad desde este mismo lugar.</p>
                <form action="{{ route('admin.sections.store') }}" method="post" class="section-create-form editor-form">
                    @csrf
                    <div><label for="section-name">Nombre de la sección</label><input id="section-name" name="name" maxlength="80" placeholder="Ej. Agenda cultural" required></div>
                    <button class="button button-outline" type="submit">Crear sección @include('components.icon', ['name' => 'plus', 'size' => 15])</button>
                </form>
                <div class="section-directory-list">
                    @forelse($sections as $section)
                        <form action="{{ route('admin.sections.update', $section) }}" method="post" class="section-directory-row editor-form">
                            @csrf @method('PUT')
                            <label class="checkbox-label"><input type="checkbox" name="is_active" value="1" @checked($section->is_active)><span class="sr-only">Mostrar sección</span></label>
                            <input aria-label="Nombre de la sección" name="name" value="{{ $section->name }}" maxlength="80" required>
                            <button class="icon-action" type="submit">Guardar</button>
                            <button class="icon-action icon-action-danger" type="submit" form="delete-section-{{ $section->id }}" data-confirm="¿Eliminar esta sección de la portada? Las noticias seguirán guardadas.">Eliminar</button>
                        </form>
                        <form id="delete-section-{{ $section->id }}" action="{{ route('admin.sections.destroy', $section) }}" method="post" data-confirm="¿Eliminar esta sección de la portada? Las noticias seguirán guardadas.">@csrf @method('DELETE')</form>
                    @empty
                        <p class="empty-note">Aún no hay secciones. Crea la primera con el formulario de arriba.</p>
                    @endforelse
                </div>
            </section>

            <section class="admin-panel section-manager">
                <div class="panel-heading"><div><span class="eyebrow">PATROCINIOS LOCALES</span><h2>Anuncios tipo banner</h2></div><a class="text-link" href="{{ route('admin.banners.index') }}">Administrar banners @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a></div>
                <p>Sube, edita, activa o ubica banners publicitarios dentro del esquema del grid desde el módulo de Banners.</p>
            </section>
        </div>

        <aside class="admin-panel article-library">
            <div class="library-heading"><span class="eyebrow">BANDEJA DE HISTORIAS</span><h2>Noticias publicadas</h2><p>Arrastra una historia a una sección o usa su estrella para hacerla principal. Puedes hacerlo también desde una sección.</p></div>
            <div class="library-list" data-article-library>
                @forelse($articles as $article)
                    @include('admin.partials.organize-card', ['article' => $article, 'inLibrary' => true])
                @empty
                    <p class="empty-note">Primero publica una noticia para organizarla en la portada.</p>
                    <a class="button button-red button-full" href="{{ route('admin.articles.create') }}">Escribir noticia @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
                @endforelse
            </div>
        </aside>
    </section>

    <section class="admin-panel section-directory page-directory">
        <div class="panel-heading"><div><span class="eyebrow">PÁGINAS TEMÁTICAS</span><h2>Páginas del sitio</h2></div></div>
        <p>La dirección se genera desde el nombre. Al renombrar una página, su dirección se actualiza y la anterior redirige automáticamente.</p>
        <div class="section-directory-list">
            @foreach($categories as $category)
                <div class="category-directory-item">
                    <form id="update-category-{{ $category->id }}" action="{{ route('admin.categories.update', $category) }}" method="post" class="section-directory-row editor-form">
                        @csrf @method('PUT')
                        <label class="checkbox-label"><input type="checkbox" name="is_active" value="1" @checked($category->is_active)><span class="sr-only">Mostrar página</span></label>
                        <input aria-label="Nombre de la página" name="name" value="{{ $category->name }}" maxlength="80" required>
                        <input aria-label="Descripción de {{ $category->name }}" name="description" value="{{ $category->description }}" maxlength="500" placeholder="Descripción opcional">
                        <button class="icon-action" type="submit">Guardar</button>
                        <a class="icon-action" href="{{ route('category.show', $category->slug) }}" target="_blank" rel="noopener">Ver</a>
                    </form>
                    <form action="{{ route('admin.categories.destroy', $category) }}" method="post" data-confirm="¿Eliminar la página {{ $category->name }}? Las noticias conservarán su contenido, pero quedarán sin categoría.">@csrf @method('DELETE')<button class="icon-action icon-action-danger" type="submit">Eliminar página</button></form>
                </div>
            @endforeach
        </div>
    </section>
@endsection
