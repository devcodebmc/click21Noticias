@extends('news.layout')

@section('title', $contest->title.' | Concursos Click 21')
@section('meta_description', 'Participa por '.$contest->prize.' cortesía de '.$contest->sponsor_name.' en Click 21 Noticias.')

@section('content')
    <section class="contest-page-header site-wrap">
        <nav class="breadcrumbs" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span>
            <a href="{{ route('contests.index') }}">Concursos</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ $contest->title }}</span>
        </nav>
        <div class="contest-title-block">
            <span class="eyebrow">PATROCINADO POR {{ mb_strtoupper($contest->sponsor_name) }}</span>
            <h1>{{ $contest->title }}</h1>
            <div class="contest-prize-summary">
                <span class="eyebrow">EL PREMIO</span>
                <p>{{ $contest->prize }}</p>
            </div>
        </div>
    </section>

    <section class="contest-detail-grid site-wrap" aria-label="Información y registro del concurso">
        <div class="contest-detail-info">
            @if($contest->image_url)
                <figure class="contest-cover">
                    <img src="{{ $contest->image_url }}" alt="{{ $contest->title }}" fetchpriority="high" decoding="async">
                </figure>
            @endif

            <dl class="contest-facts">
                <div class="contest-fact">
                    <dt>Estado</dt>
                    <dd class="{{ $contest->isOpenForRegistration() ? 'is-open' : '' }}">{{ $contest->statusLabel() }}</dd>
                </div>
                <div class="contest-fact">
                    <dt>Participantes</dt>
                    <dd>{{ $contest->entries_count }}{{ $contest->max_entries ? ' / '.$contest->max_entries : '' }}</dd>
                </div>
                <div class="contest-fact">
                    <dt>Vigencia</dt>
                    <dd>
                        @if($contest->ends_at)
                            <time datetime="{{ $contest->ends_at->toIso8601String() }}">Hasta {{ $contest->ends_at->translatedFormat('d M Y · H:i') }}</time>
                        @else
                            Sin límite
                        @endif
                    </dd>
                </div>
            </dl>

            @if($contest->isOpenForRegistration())
                @include('news.partials.share-links', [
                    'shareClass' => 'contest-share-section',
                    'shareHeading' => 'COMPARTE ESTA DINÁMICA',
                    'shareNavLabel' => 'Compartir este concurso',
                    'shareTitle' => $contest->title,
                    'shareUrl' => route('contests.show', $contest->slug),
                ])
            @endif
        </div>

        <aside class="contest-detail-sidebar" aria-label="Registro y resultados">
            <div class="contest-register-box">
                @if(session('contest_ticket'))
                    @php $ticket = session('contest_ticket'); @endphp
                    <div class="contest-ticket-card" data-nice-alert="success" data-nice-alert-title="¡Registro confirmado!" data-nice-alert-text="Tu folio es {{ $ticket['code'] }}">
                        <span class="eyebrow">{{ $ticket['already'] ? 'YA ESTABAS REGISTRADO' : '¡REGISTRO EXITOSO!' }}</span>
                        <h2>Tu folio de participación</h2>
                        <strong class="contest-ticket-code">{{ $ticket['code'] }}</strong>
                        <p>Participación a nombre de <strong>{{ $ticket['participant_name'] }}</strong>.</p>
                        <p>{{ $ticket['social_network_label'] }}: <strong>{{ $ticket['social_handle'] ?: 'No registrado' }}</strong></p>
                        <div class="contest-ticket-actions">
                            <button
                                class="button button-outline contest-ticket-download"
                                type="button"
                                data-ticket-download
                                data-ticket-code="{{ $ticket['code'] }}"
                                data-ticket-name="{{ $ticket['participant_name'] }}"
                                data-ticket-social-label="{{ $ticket['social_network_label'] }}"
                                data-ticket-handle="{{ $ticket['social_handle'] ?: 'No registrado' }}"
                                data-ticket-contest="{{ $ticket['contest_title'] }}"
                                data-ticket-prize="{{ $ticket['prize'] }}"
                            >
                                @include('components.icon', ['name' => 'download', 'size' => 16])
                                Descargar
                            </button>
                            <p class="contest-ticket-hint">También puedes tomar una captura para guardarlo.</p>
                        </div>
                    </div>
                @endif

                @if($contest->isOpenForRegistration())
                    <form action="{{ route('contests.register', $contest->slug) }}" method="post" class="editor-form contest-form">
                        @csrf
                        <span class="eyebrow">REGISTRO GRATUITO</span>
                        <h2>Participa en esta dinámica</h2>
                        @if($contest->remainingSlots() !== null)
                            <p class="field-hint">Quedan <strong>{{ $contest->remainingSlots() }}</strong> lugares disponibles.</p>
                        @endif

                        @error('contest')<span class="field-error">{{ $message }}</span>@enderror

                        <label for="participant_name">Nombre completo <span class="required-mark">*</span></label>
                        <input id="participant_name" name="participant_name" maxlength="120" value="{{ old('participant_name') }}" placeholder="Tu nombre y apellido" required>
                        @error('participant_name')<span class="field-error">{{ $message }}</span>@enderror

                        <label for="contest_email">Correo electrónico <span class="required-mark">*</span></label>
                        <input id="contest_email" name="email" type="email" maxlength="254" value="{{ old('email') }}" placeholder="tu@correo.com" required>
                        <p class="contest-email-notice">Usaremos este correo para avisarte si resultas ganador. No necesitas suscribirte al boletín.</p>
                        @error('email')<span class="field-error">{{ $message }}</span>@enderror

                        <label for="social_handle">Perfil de Facebook o Instagram <span class="required-mark">*</span></label>
                        <input id="social_handle" name="social_handle" maxlength="120" value="{{ old('social_handle') }}" placeholder="Tu @usuario o enlace al perfil" required>
                        <p class="contest-email-notice">Ingresa el usuario o enlace de una de estas redes. Lo validaremos junto con tu folio al entregar el premio.</p>
                        @error('social_handle')<span class="field-error">{{ $message }}</span>@enderror

                        <label class="checkbox-label contest-terms-label">
                            <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                            <span>Acepto las bases de participación y el <a class="contest-privacy-link" href="{{ route('legal.privacy') }}">Aviso de privacidad</a>.</span>
                        </label>
                        @error('terms')<span class="field-error">{{ $message }}</span>@enderror

                        <button class="button button-red button-full" type="submit">Registrar mi participación @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</button>
                    </form>
                @else
                    <div class="contest-closed-box">
                        <span class="eyebrow">REGISTRO CERRADO</span>
                        <h2>{{ $contest->statusLabel() }}</h2>
                        <p>Esta dinámica ya no acepta nuevos registros por el momento.</p>
                        <a class="button button-outline button-full" href="{{ route('contests.index') }}">Ver otras dinámicas</a>
                    </div>
                @endif
            </div>

            @if($contest->is_closed && $contest->winner)
                <section class="contest-winner-feature" aria-labelledby="contest-winner-name">
                    <div class="contest-winner-copy">
                        <span class="eyebrow">GANADOR DEFINITIVO</span>
                        <h2 id="contest-winner-name">{{ $contest->winner->participant_name }}</h2>
                        <p>{{ $contest->winner->socialNetworkLabel() }}: <strong>{{ $contest->winner->facebook_handle ?: 'No registrado' }}</strong></p>
                        <p>Boleto ganador: <strong>{{ $contest->winner->ticket_code }}</strong></p>
                    </div>
                    <span class="contest-winner-icon" aria-hidden="true">@include('components.icon', ['name' => 'star', 'size' => 20])</span>
                </section>
            @endif
        </aside>
    </section>

    <div class="contest-detail-copy site-wrap">
        <section class="contest-rules" aria-labelledby="contest-rules-heading">
            <h2 id="contest-rules-heading">Bases de participación</h2>
            @if($contest->description)
                    <p>{!! nl2br(e($contest->description)) !!}</p>
            @endif
            <p>Para recibir el premio, la persona ganadora deberá presentar su folio y mostrar el mismo perfil de Facebook o Instagram cuyo usuario o enlace registró en esta dinámica.</p>
        </section>

        @if($contest->sponsor_url)
            <p class="contest-sponsor-link">
                <a class="text-link" href="{{ $contest->sponsor_url }}" target="_blank" rel="noopener noreferrer">
                    Visitar a {{ $contest->sponsor_name }} @include('components.icon', ['name' => 'arrow-up-right', 'size' => 14])
                </a>
            </p>
        @endif
    </div>
@endsection
