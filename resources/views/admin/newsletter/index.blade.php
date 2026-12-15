@extends('admin.layout')

@section('title', 'Boletín')

@section('content')
    <div class="admin-page-heading">
        <div><span class="eyebrow">LECTORES QUE QUIEREN SABER MÁS</span><h1>Tu boletín</h1><p>Redacta y envía noticias a las personas suscritas en Click 21.</p></div>
    </div>

    <div class="newsletter-layout">
        <section class="admin-panel editor-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">REDACTAR ENVÍO</span><h2>Enviar boletín</h2></div>
            </div>
            <form action="{{ route('admin.newsletter.send') }}" method="post" class="editor-form">
                @csrf
                <label for="newsletter_subject">Asunto</label>
                <input id="newsletter_subject" name="subject" type="text" maxlength="150" value="{{ old('subject') }}" placeholder="Lo más destacado de esta semana en Click 21" required>
                @error('subject')<span class="field-error">{{ $message }}</span>@enderror

                <label for="newsletter_message">Mensaje</label>
                <textarea id="newsletter_message" name="message" rows="5" maxlength="5000" placeholder="Escribe un saludo o resumen para los lectores..." required>{{ old('message') }}</textarea>
                @error('message')<span class="field-error">{{ $message }}</span>@enderror

                <div class="newsletter-picker" data-newsletter-article-picker data-endpoint="{{ route('admin.newsletter.articles') }}">
                    <div class="newsletter-picker-head">
                        <label for="newsletter-article-search">Incluir noticias publicadas <span class="field-optional">(opcional)</span></label>
                        <div class="newsletter-picker-meta">
                            @if($recentArticles->isNotEmpty())
                                <button type="button" class="newsletter-select-all" data-newsletter-select-all>Seleccionar todas</button>
                                <span aria-hidden="true">·</span>
                            @endif
                            <span class="field-hint" data-newsletter-selected-count>{{ count(old('article_ids', [])) }} seleccionadas</span>
                        </div>
                    </div>
                    <input
                        id="newsletter-article-search"
                        type="search"
                        placeholder="Buscar por título o ver las últimas publicadas..."
                        autocomplete="off"
                        data-newsletter-search-input
                    >
                    <div class="newsletter-article-list" data-newsletter-article-list>
                        @forelse($recentArticles as $article)
                            <label class="checkbox-label newsletter-article-item" data-article-id="{{ $article->id }}">
                                <input type="checkbox" name="article_ids[]" value="{{ $article->id }}" @checked(in_array($article->id, old('article_ids', [])))>
                                <span>
                                    <strong>{{ $article->title }}</strong>
                                    <small>{{ $article->category?->name ?? 'General' }} · {{ $article->published_at?->translatedFormat('d M Y') }}</small>
                                </span>
                            </label>
                        @empty
                            <p class="field-hint" data-newsletter-empty>Aún no hay noticias publicadas.</p>
                        @endforelse
                    </div>
                </div>

                <div class="user-form-actions">
                    <button
                        class="button button-quiet"
                        type="submit"
                        name="send_mode"
                        value="test"
                        data-confirm="Se enviará una vista previa del boletín a {{ config('mail.from.address') }}."
                        data-confirm-title="Enviar prueba"
                        data-confirm-button="Enviar prueba"
                    >
                        Enviar prueba
                    </button>
                    <button
                        class="button button-red"
                        type="submit"
                        name="send_mode"
                        value="all"
                        {{ $subscriberCount === 0 ? 'disabled' : '' }}
                        data-confirm="¿Enviar este boletín a {{ $subscriberCount }} {{ $subscriberCount === 1 ? 'suscriptor' : 'suscriptores' }}?"
                        data-confirm-title="Confirmar envío del boletín"
                        data-confirm-button="Sí, enviar boletín"
                    >
                        Enviar a {{ $subscriberCount }} {{ $subscriberCount === 1 ? 'suscriptor' : 'suscriptores' }} @include('components.icon', ['name' => 'send', 'size' => 15])
                    </button>
                </div>
            </form>
        </section>

        <aside class="admin-panel newsletter-sidebar" aria-label="Suscriptores del boletín">
            <div class="panel-heading">
                <div><span class="eyebrow">SUSCRIPCIONES</span><h2>{{ $search !== '' ? $subscribers->total().' coincidencias' : $subscribers->total().' '.($subscribers->total() === 1 ? 'lector' : 'lectores') }}</h2></div>
            </div>
            <p class="field-hint newsletter-sidebar-hint">Solo las suscripciones confirmadas reciben campañas y aparecen aquí.</p>
            @include('admin.partials.search-form', [
                'action' => route('admin.newsletter.index'),
                'clearUrl' => route('admin.newsletter.index'),
                'inputId' => 'subscriber-search',
                'label' => 'Buscar suscriptores',
                'maxLength' => 254,
                'placeholder' => 'Correo electrónico',
                'search' => $search,
            ])

            <ul class="subscriber-list">
                @forelse($subscribers as $subscriber)
                    <li class="subscriber-item">
                        <div class="subscriber-meta">
                            <strong>{{ $subscriber->email }}</strong>
                            <span>{{ $subscriber->subscribed_at->translatedFormat('d M Y') }}</span>
                        </div>
                        <form
                            action="{{ route('admin.newsletter.destroy', $subscriber) }}"
                            method="post"
                            data-confirm="¿Eliminar {{ $subscriber->email }} de la lista del boletín?"
                            data-confirm-title="Eliminar suscriptor"
                            data-confirm-button="Sí, eliminar"
                        >
                            @csrf
                            @method('DELETE')
                            <button class="icon-action icon-action-danger" type="submit" aria-label="Eliminar {{ $subscriber->email }}" title="Eliminar correo">
                                @include('components.icon', ['name' => 'x', 'size' => 14])
                            </button>
                        </form>
                    </li>
                @empty
                    <li class="empty-admin">
                        <h2>{{ $search !== '' ? 'No encontramos esa dirección.' : 'Pronto llegarán nuevos lectores.' }}</h2>
                        <p>{{ $search !== '' ? 'Prueba con otro correo electrónico.' : 'Quienes se suscriban desde el pie de página aparecerán aquí.' }}</p>
                        @if($search !== '')
                            <a class="button button-outline" href="{{ route('admin.newsletter.index') }}">Limpiar búsqueda</a>
                        @endif
                    </li>
                @endforelse
            </ul>
            <div class="pagination-wrap">{{ $subscribers->links() }}</div>
        </aside>
    </div>
@endsection
