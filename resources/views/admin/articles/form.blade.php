@extends('admin.layout')

@section('title', $article->exists ? 'Editar noticia' : 'Escribir noticia')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/tinymce@7.9.1/tinymce.min.js" referrerpolicy="origin"></script>
@endpush

@section('content')
    <div class="admin-page-heading">
        <div><a class="back-home" href="{{ route('admin.dashboard') }}">@include('components.icon', ['name' => 'arrow-left', 'size' => 13]) Todas las noticias</a><span class="eyebrow">ESCRITURA EDITORIAL</span><h1>{{ $article->exists ? 'Editar historia' : 'Una historia nueva.' }}</h1><p>Cuéntala con claridad. Nosotros te ayudamos a llevarla más lejos.</p></div>
        @if($article->exists)
            <div class="heading-actions">
                <a class="button button-outline" href="{{ route('admin.articles.preview', $article) }}" target="_blank" rel="noopener">Vista previa @include('components.icon', ['name' => 'arrow-up-right', 'size' => 13])</a>
                @if($article->status === 'published')
                    <a class="button button-outline" href="{{ route('news.article', $article->slug) }}" target="_blank" rel="noopener">Ver publicada @include('components.icon', ['name' => 'arrow-up-right', 'size' => 13])</a>
                @endif
            </div>
        @endif
    </div>
    <form class="article-editor editor-form" action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if($article->exists)@method('PUT')@endif
        <div class="editor-main">
            <section class="admin-panel editor-panel">
                <div class="editor-section-heading"><span class="step-number">01</span><div><h2>La historia</h2><p>Un buen título siempre abre una puerta.</p></div></div>
                <label for="title">Título de la noticia <span class="required-mark">*</span></label>
                <input id="title" name="title" maxlength="180" value="{{ old('title', $article->title) }}" placeholder="¿Qué está pasando?" required>
                @error('title')<span class="field-error">{{ $message }}</span>@enderror
                <span class="field-hint">La dirección de la noticia se genera automáticamente a partir del título y se actualiza si lo cambias.</span>
                <label for="excerpt">Bajada <span class="field-optional">— Un resumen para invitar a leer</span></label>
                <textarea id="excerpt" name="excerpt" rows="3" maxlength="500" placeholder="En una o dos frases, ¿qué descubrirá quien lea esta historia?">{{ old('excerpt', $article->excerpt) }}</textarea>
                <label for="author_name">Autor/a de la nota <span class="field-optional">— Nombre que aparecerá publicado</span></label>
                <input id="author_name" name="author_name" maxlength="120" value="{{ old('author_name', $article->author_name ?: auth()->user()->name) }}" placeholder="Nombre de quien escribió la noticia">
                <div class="editor-body-wrap" data-body-wrap>
                    <div class="editor-body-head">
                        <label for="body">Contenido de la noticia <span class="required-mark">*</span></label>
                        <button class="body-expand-btn" type="button" data-expand-editor aria-expanded="false" aria-label="Expandir editor a pantalla completa">
                            <span data-expand-icon="open">@include('components.icon', ['name' => 'maximize', 'size' => 14])</span>
                            <span data-expand-icon="close" hidden>@include('components.icon', ['name' => 'minimize', 'size' => 14])</span>
                            <span data-expand-label>Expandir a pantalla completa</span>
                        </button>
                    </div>
                    <textarea id="body" name="body" rows="14" data-media-upload="{{ route('admin.media.store') }}">{{ old('body', $article->body) }}</textarea>
                </div>
                @error('body')<span class="field-error">{{ $message }}</span>@enderror
            </section>
            <section class="admin-panel editor-panel">
                <div class="editor-section-heading"><span class="step-number">02</span><div><h2>Imagen de portada</h2><p>Una imagen ayuda a que cada historia encuentre su lugar.</p></div></div>
                <div class="cover-preview-wrap" data-image-preview-wrap @if(!$article->featured_image) hidden @endif>
                    <img class="cover-preview" data-image-preview src="{{ $article->featured_image_url ?? '' }}" alt="{{ $article->image_alt ?: 'Vista previa de la imagen de portada' }}">
                </div>
                <label for="image">Subir imagen</label>
                <div class="image-dropzone" data-image-dropzone tabindex="0">
                    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-preview-input>
                    <span class="image-dropzone-hint">Pega una imagen con <strong>Ctrl+V</strong>, arrástrala aquí o selecciónala desde tu equipo.</span>
                </div>
                <span class="field-hint">JPG, PNG o WebP · máximo 5 MB. En tu dispositivo, el navegador reduce imágenes grandes y las convierte a WebP cuando el resultado pesa menos. También puedes insertar imágenes dentro del texto con el botón del editor.</span>
                <span class="field-hint" data-image-optimization-status role="status" aria-live="polite"></span>
                @error('image')<span class="field-error">{{ $message }}</span>@enderror
                <label for="image_alt">Texto alternativo de la imagen</label>
                <input id="image_alt" name="image_alt" value="{{ old('image_alt', $article->image_alt) }}" maxlength="180" placeholder="Describe brevemente lo que se ve">
            </section>
            <section class="admin-panel editor-panel">
                <div class="editor-section-heading"><span class="step-number">03</span><div><h2>Para que la encuentren</h2><p>Etiquetas y metadatos claros mejoran la navegación y el SEO.</p></div></div>
                <label for="tags">Etiquetas <span class="field-optional">— separadas por coma</span></label>
                <input id="tags" name="tags" value="{{ old('tags', $tagNames) }}" placeholder="comunidad, ciudad, cultura">
                <span class="field-hint">Las etiquetas se crean automáticamente al guardar.</span>
                <div class="two-column-fields">
                    <div><label for="seo_title">Título para buscadores</label><input id="seo_title" name="seo_title" value="{{ old('seo_title', $article->seo_title) }}" maxlength="180" placeholder="Si lo dejas vacío, usaremos el título"></div>
                    <div><label for="seo_description">Descripción para buscadores</label><textarea id="seo_description" name="seo_description" rows="3" maxlength="300" placeholder="Un resumen corto para buscadores">{{ old('seo_description', $article->seo_description) }}</textarea></div>
                </div>
            </section>
            <section class="admin-panel editor-panel">
                <div class="editor-section-heading"><span class="step-number">04</span><div><h2>Video del reportaje <span class="field-optional">(opcional)</span></h2><p>Comparte un video subido a Facebook/YouTube o súbelo directo al servidor local.</p></div></div>
                @php
                    $currentVideoSource = old('video_source', $article->video_source ?? '');
                @endphp
                <div data-video-source-picker>
                    <label for="video_source">Origen del video</label>
                    <select id="video_source" name="video_source" data-video-source-select>
                        <option value="" @selected($currentVideoSource === '')>Sin video</option>
                        <option value="url" @selected($currentVideoSource === 'url')>Enlace externo (Facebook, YouTube, Vimeo o MP4)</option>
                        <option value="upload" @selected($currentVideoSource === 'upload')>Subir archivo de video al servidor</option>
                    </select>

                    <div data-video-panel="url" @if($currentVideoSource !== 'url') hidden @endif>
                        <label for="video_url">URL del video</label>
                        <input id="video_url" name="video_url" type="url" maxlength="500" value="{{ old('video_url', $article->video_url) }}" placeholder="https://www.facebook.com/Click21/videos/...">
                        <span class="field-hint">Pega el enlace público del video en Facebook, YouTube, Vimeo o un archivo MP4 directo.</span>
                        @error('video_url')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div data-video-panel="upload" @if($currentVideoSource !== 'upload') hidden @endif>
                        @if($article->video_path)
                            <div class="video-current-preview">
                                <video controls preload="metadata" src="{{ $article->video_file_url }}"></video>
                            </div>
                        @endif
                        <label for="video_file">{{ $article->video_path ? 'Reemplazar video en el servidor' : 'Subir video al servidor' }}</label>
                        <input id="video_file" name="video_file" type="file" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov">
                        <span class="field-hint">MP4, WebM o MOV · máximo 100 MB (almacenado en el servidor local).</span>
                        @error('video_file')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    @if($article->hasVideo())
                        <label class="checkbox-label" style="margin-top:12px;">
                            <input type="checkbox" name="remove_video" value="1" @checked(old('remove_video'))>
                            <span>Quitar el video actual al guardar</span>
                        </label>
                    @endif
                </div>
            </section>
        </div>
        <aside class="editor-sidebar">
            <section class="admin-panel editor-panel publish-panel">
                <span class="eyebrow">PUBLICACIÓN</span>
                @if($canManageEditorial)
                    <label for="status">Estado</label>
                    <select id="status" name="status">
                        <option value="draft" @selected(old('status', $article->status) === 'draft')>Guardar como borrador</option>
                        <option value="published" @selected(old('status', $article->status) === 'published')>Publicar noticia</option>
                    </select>
                    <label for="published_at">Fecha de publicación</label>
                    <input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}">
                    <span class="field-hint">Déjala vacía para publicar en este momento. Una fecha futura programará la publicación automáticamente.</span>
                    <label class="checkbox-label feature-check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $article->is_featured || $article->scheduled_feature))><span><strong>Hacer noticia principal</strong><small>Si programas la nota, ocupará el espacio principal al llegar su fecha.</small></span></label>
                @else
                    <input type="hidden" name="status" value="draft">
                    <p class="field-hint">Tus notas se guardan como borrador. Una persona editora revisará y publicará el contenido.</p>
                @endif
                <label class="checkbox-label feature-check"><input type="checkbox" name="is_reportaje" value="1" @checked(old('is_reportaje', $article->is_reportaje))><span><strong>Publicar en Reportajes</strong><small>Aparecerá en la sección especial de reportajes.</small></span></label>
                <button class="button button-red button-full" type="submit">{{ $article->exists ? 'Guardar cambios' : 'Guardar noticia' }} @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</button>
                <a class="button button-quiet button-full" href="{{ route('admin.dashboard') }}">Cancelar</a>
            </section>
            <section class="admin-panel editor-panel">
                <span class="eyebrow">PÁGINAS DINÁMICAS</span>
                <label for="category_id">Página temática de la noticia</label>
                <select id="category_id" name="category_id">
                    <option value="">Sin página temática</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $article->category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @if($canManageEditorial)
                    <details class="inline-category">
                        <summary>@include('components.icon', ['name' => 'plus', 'size' => 14]) Crear página temática</summary>
                        <label for="new_category_name">Nombre de la página</label>
                        <input id="new_category_name" name="new_category_name" maxlength="80" value="{{ old('new_category_name') }}" placeholder="Ej. Seguridad">
                        <span class="field-hint">La dirección se generará automáticamente a partir del nombre.</span>
                        @error('new_category_name')<span class="field-error">{{ $message }}</span>@enderror
                    </details>
                @endif
            </section>
        </aside>
    </form>
@endsection
