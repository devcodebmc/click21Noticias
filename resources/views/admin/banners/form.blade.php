@extends('admin.layout')

@section('title', $banner->exists ? 'Editar banner' : 'Nuevo banner')

@section('content')
    <div class="admin-page-heading">
        <div>
            <a class="back-home" href="{{ route('admin.banners.index') }}">@include('components.icon', ['name' => 'arrow-left', 'size' => 13]) Todos los banners</a>
            <span class="eyebrow">PATROCINIOS LOCALES</span>
            <h1>{{ $banner->exists ? 'Editar banner' : 'Crear banner' }}</h1>
            <p>Configura el anuncio, su ubicación y si aparece visible en el sitio.</p>
        </div>
    </div>

    <form class="article-editor editor-form banner-editor-form" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if($banner->exists)@method('PUT')@endif

        <div class="editor-main">
            <section class="admin-panel editor-panel">
                <div class="editor-section-heading"><span class="step-number">01</span><div><h2>Datos del anuncio</h2><p>Define el anunciante, el tipo de ubicación y a dónde dirige al hacer clic.</p></div></div>

                <label for="title">Nombre del anunciante o campaña <span class="required-mark">*</span></label>
                <input id="title" name="title" maxlength="120" value="{{ old('title', $banner->title) }}" placeholder="Ej. Café del Centro · Desayunos" required>
                @error('title')<span class="field-error">{{ $message }}</span>@enderror

                @php
                    $currentPlacement = old('placement', $banner->placement ?: 'section_grid');
                @endphp
                <div class="two-column-fields">
                    <div>
                        <label for="placement">Tipo de ubicación <span class="required-mark">*</span></label>
                        <select id="placement" name="placement" data-banner-placement-select required>
                            @foreach($placements as $value => $label)
                                <option value="{{ $value }}" @selected($currentPlacement === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('placement')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div data-banner-section-wrap @if($currentPlacement !== 'section_grid') hidden @endif>
                        <label for="homepage_section_id">Sección del grid <span class="required-mark">*</span></label>
                        <select id="homepage_section_id" name="homepage_section_id">
                            <option value="">Elige una sección…</option>
                            @foreach($sections as $section)
                                <option value="{{ $section->id }}" @selected((string) old('homepage_section_id', $banner->homepage_section_id) === (string) $section->id)>{{ $section->name }}</option>
                            @endforeach
                        </select>
                        @error('homepage_section_id')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <label for="target_url">Enlace de destino <span class="field-optional">(opcional)</span></label>
                <input id="target_url" name="target_url" type="url" maxlength="500" value="{{ old('target_url', $banner->target_url) }}" placeholder="https://negociolocal.com">
                @error('target_url')<span class="field-error">{{ $message }}</span>@enderror
            </section>

            <section class="admin-panel editor-panel">
                <div class="editor-section-heading"><span class="step-number">02</span><div><h2>Imagen del banner</h2><p>Sube una imagen nítida para destacar al anunciante en la portada.</p></div></div>
                <div class="cover-preview-wrap" data-image-preview-wrap @if(!$banner->image_path) hidden @endif>
                    <img class="cover-preview banner-form-preview" data-image-preview src="{{ $banner->image_url ?? '' }}" alt="{{ $banner->title ?: 'Vista previa del banner' }}">
                </div>
                <label for="image">{{ $banner->exists ? 'Cambiar imagen del banner' : 'Subir imagen del banner' }} @if(!$banner->exists)<span class="required-mark">*</span>@endif</label>
                <div class="image-dropzone" data-image-dropzone tabindex="0">
                    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-preview-input {{ $banner->exists ? '' : 'required' }}>
                    <span class="image-dropzone-hint">Pega una imagen con <strong>Ctrl+V</strong>, arrástrala aquí o selecciónala desde tu equipo.</span>
                </div>
                <span class="field-hint">JPG, PNG o WebP · máximo 5 MB. Para la ubicación lateral usa proporción 3:2; para ancho completo, formato panorámico (ej. 1400×320).</span>
                @error('image')<span class="field-error">{{ $message }}</span>@enderror
            </section>
        </div>

        <aside class="editor-sidebar">
            <section class="admin-panel editor-panel publish-panel">
                <span class="eyebrow">VISIBILIDAD Y VIGENCIA</span>
                @php
                    $noExpiration = (bool) old('no_expiration', $banner->expires_at === null);
                @endphp
                <label class="checkbox-label feature-check">
                    <input type="checkbox" name="no_expiration" value="1" data-no-expiration-toggle @checked($noExpiration)>
                    <span><strong>Sin límite de vigencia</strong><small>Desmarca para definir una fecha y hora de vencimiento.</small></span>
                </label>
                <div data-expiration-input-wrap @if($noExpiration) hidden @endif>
                    <label for="expires_at">Fecha de vigencia</label>
                    <input id="expires_at" name="expires_at" type="datetime-local" value="{{ old('expires_at', $banner->expires_at?->format('Y-m-d\TH:i')) }}">
                    <span class="field-hint">Al superar esta fecha y hora, el banner dejará de mostrarse y se desactivará automáticamente.</span>
                    @error('expires_at')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <label class="checkbox-label feature-check">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $banner->is_active ?? true))>
                    <span><strong>Banner vigente / visible</strong><small>Si lo desactivas, se conserva guardado pero no se muestra en el sitio.</small></span>
                </label>
                <button class="button button-red button-full" type="submit">{{ $banner->exists ? 'Guardar cambios' : 'Crear banner' }} @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</button>
                <a class="button button-quiet button-full" href="{{ route('admin.banners.index') }}">Cancelar</a>
            </section>
        </aside>
    </form>
@endsection
