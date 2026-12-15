@extends('admin.layout')

@section('title', 'Ruleta y Tómbola — '.$contest->title)

@section('content')
    <div class="admin-page-heading draw-page-heading">
        <div>
            <a class="back-home" href="{{ route('admin.contests.index') }}">@include('components.icon', ['name' => 'arrow-left', 'size' => 13]) Todas las dinámicas</a>
            <span class="eyebrow">SORTEO EN VIVO · {{ mb_strtoupper($contest->sponsor_name) }}</span>
            <h1>{{ $contest->title }}</h1>
            <p>Premio: <strong>{{ $contest->prize }}</strong> · {{ $contest->entries->count() }} {{ $contest->entries->count() === 1 ? 'participante' : 'participantes' }}</p>
        </div>
        <div class="user-form-actions" style="margin-top:0;">
            <button class="button button-outline draw-broadcast-toggle" type="button" data-broadcast-toggle aria-pressed="false">
                <span data-broadcast-icon="open">@include('components.icon', ['name' => 'maximize', 'size' => 14])</span>
                <span data-broadcast-icon="close" hidden>@include('components.icon', ['name' => 'minimize', 'size' => 14])</span>
                <span data-broadcast-label>Pantalla completa</span>
            </button>
            <a class="button button-outline" href="{{ route('contests.show', $contest->slug) }}" target="_blank" rel="noopener">Ver registro público @include('components.icon', ['name' => 'arrow-up-right', 'size' => 13])</a>
        </div>
    </div>

    <div class="draw-broadcast-shell" data-broadcast-container>
        <div class="broadcast-top-bar">
            <div>
                <span class="eyebrow">TRANSMISIÓN EN VIVO · {{ mb_strtoupper($contest->sponsor_name) }}</span>
                <h2>{{ $contest->title }} — <em>{{ $contest->prize }}</em></h2>
            </div>
            <button class="button button-outline" type="button" data-broadcast-exit>
                @include('components.icon', ['name' => 'minimize', 'size' => 14]) Salir de pantalla completa
            </button>
        </div>

        <div class="draw-layout">
            <section class="admin-panel editor-panel draw-stage" data-contest-draw data-winner-endpoint="{{ route('admin.contests.winner', $contest) }}" data-is-closed="{{ $contest->is_closed ? '1' : '0' }}">
                <canvas class="confetti-canvas" data-confetti-canvas aria-hidden="true"></canvas>

                <div class="draw-mode-bar">
                    <div>
                        <span class="eyebrow">{{ $contest->is_closed ? 'CONCURSO CERRADO' : 'TÓMBOLA DIGITAL' }}</span>
                        <h2>{{ $contest->is_closed ? 'Ganador definitivo' : 'Ruleta de participantes' }}</h2>
                    </div>
                    <div class="draw-controls-right">
                        <button class="filter-pill is-active" type="button" data-sound-toggle aria-pressed="true" title="Activar o silenciar sonido">🔊 Sonido</button>
                        @if(!$contest->is_closed)
                            <div class="table-filter-pills" role="tablist" aria-label="Modo de sorteo">
                                <button class="filter-pill is-active" type="button" data-draw-mode="wheel">Ruleta</button>
                                <button class="filter-pill" type="button" data-draw-mode="tombola">Tómbola</button>
                            </div>
                        @endif
                    </div>
                </div>

                @if($contest->entries->isEmpty())
                    <div class="empty-admin">
                        <h2>Aún no hay participantes registrados.</h2>
                        <p>Comparte el enlace público de esta dinámica para que tus seguidores se registren.</p>
                    </div>
                @else
                    <div class="participant-mobile-toast" data-participant-toast aria-live="off">
                        <span class="eyebrow" data-participant-toast-count>Participante 1 de {{ $contest->entries->count() }}</span>
                        <strong data-participant-toast-name>{{ $contest->entries->first()->participant_name }}</strong>
                        <span data-participant-toast-ticket>Folio {{ $contest->entries->first()->ticket_code }}</span>
                    </div>
                    <div class="draw-stage-grid">
                        <div class="draw-visual-col">
                            <div class="wheel-stage" data-draw-panel="wheel">
                                <div class="wheel-pointer" data-wheel-pointer aria-hidden="true">
                                    <svg width="34" height="40" viewBox="0 0 34 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M17 38L4 12C2.5 8.5 5 4 9 4H25C29 4 31.5 8.5 30 12L17 38Z" fill="#c24708" stroke="#fff8f4" stroke-width="2.5"/>
                                        <circle cx="17" cy="12" r="4" fill="#fff8f4"/>
                                    </svg>
                                </div>
                                <canvas class="roulette-canvas" data-roulette-canvas width="520" height="520"></canvas>
                            </div>

                            <div class="tombola-stage" data-draw-panel="tombola" hidden>
                                <div class="tombola-cage" data-tombola-cage>
                                    <div class="tombola-balls" aria-hidden="true">
                                        <span class="t-ball b1">C21</span>
                                        <span class="t-ball b2">★</span>
                                        <span class="t-ball b3">21</span>
                                        <span class="t-ball b4">★</span>
                                        <span class="t-ball b5">C21</span>
                                        <span class="t-ball b6">★</span>
                                    </div>
                                    <div class="tombola-drum" data-tombola-drum>
                                        <span class="eyebrow">BOLETO SELECCIONADO</span>
                                        <strong class="tombola-ticket" data-tombola-ticket>{{ $contest->winner?->ticket_code ?? 'C21-••••' }}</strong>
                                        <span class="tombola-name" data-tombola-name>{{ $contest->winner?->participant_name ?? 'Tira de la palanca' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="draw-side-controls">
                            <div class="winner-spotlight" data-winner-card @if(!$contest->winner) hidden @endif>
                                <span class="eyebrow">{{ $contest->is_closed ? 'GANADOR DEFINITIVO · CONCURSO CERRADO' : 'GANADOR PRELIMINAR' }}</span>
                                <h3 data-winner-name>{{ $contest->winner?->participant_name }}</h3>
                                <p>
                                    Folio: <strong data-winner-ticket>{{ $contest->winner?->ticket_code }}</strong><br>
                                    <span data-winner-email>{{ $contest->winner?->email }}</span>
                                    <br><span data-winner-social-label>{{ $contest->winner?->socialNetworkLabel() ?? 'Red social' }}</span>: <span data-winner-fb>{{ $contest->winner?->facebook_handle ?: 'No registrado' }}</span>
                                </p>
                            </div>

                            @if($contest->is_closed && $contest->winner)
                                <div class="winner-notification-status">
                                    @if($contest->winner_notified_at)
                                        <p>Notificación enviada a {{ $contest->winner->email }} el {{ $contest->winner_notified_at->translatedFormat('d M Y, H:i') }}.</p>
                                    @else
                                        <p>Aún no se ha enviado la notificación al ganador.</p>
                                        <form action="{{ route('admin.contests.close', $contest) }}" method="post">
                                            @csrf
                                            <button class="button button-outline" type="submit">Enviar notificación al ganador</button>
                                        </form>
                                    @endif
                                </div>
                            @endif

                            @if(!$contest->is_closed)
                                <button class="lever-control-card" type="button" data-spin-draw data-spin-lever title="Tirar de la palanca para sortear" aria-label="Tirar de la palanca para sortear">
                                    <span class="slot-lever-visual">
                                        <span class="slot-lever-track">
                                            <span class="slot-lever-rod"></span>
                                            <span class="slot-lever-knob"></span>
                                        </span>
                                        <span class="slot-lever-base"></span>
                                    </span>
                                    <span class="lever-copy">
                                        <span class="eyebrow">SORTEO EN VIVO</span>
                                        <strong data-lever-title>Tira de la palanca para girar</strong>
                                        <small data-lever-hint>Haz clic aquí para elegir al ganador al azar.</small>
                                    </span>
                                </button>
                            @endif

                            @if(!$contest->is_closed)
                                <div class="draw-actions">
                                    <form
                                        action="{{ route('admin.contests.close', $contest) }}"
                                        method="post"
                                        data-close-contest-form
                                        data-confirm="Al cerrar el concurso ya no podrás editarlo ni reiniciar el sorteo. ¿Confirmar ganador definitivo?"
                                        data-confirm-title="Cerrar concurso definitivamente"
                                        data-confirm-button="Sí, cerrar concurso"
                                        @if(!$contest->winner) hidden @endif
                                    >
                                        @csrf
                                        <button class="button button-dark draw-icon-button" type="submit" aria-label="Cerrar concurso definitivamente" title="Cerrar concurso definitivamente">
                                            @include('components.icon', ['name' => 'lock', 'size' => 17])
                                            <span class="draw-action-label">Cerrar concurso (definitivo)</span>
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.contests.reset', $contest) }}" method="post" data-confirm="¿Reiniciar el ganador actual para realizar otro sorteo?">
                                        @csrf @method('DELETE')
                                        <button class="button button-quiet draw-icon-button" type="submit" data-reset-draw aria-label="{{ $contest->winner ? 'Reiniciar sorteo' : 'Reiniciar sorteo, disponible después del primer sorteo' }}" title="{{ $contest->winner ? 'Reiniciar sorteo' : 'Disponible después del primer sorteo' }}" @disabled(!$contest->winner)>
                                            @include('components.icon', ['name' => 'rotate-ccw', 'size' => 17])
                                            <span class="draw-action-label">Reiniciar sorteo</span>
                                        </button>
                                        @if(!$contest->winner)<small class="draw-action-hint" data-reset-draw-hint>Disponible después del primer sorteo.</small>@endif
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>

                    <script type="application/json" data-contest-entries-json>
                        {!! json_encode($contest->entries->map(fn ($entry) => [
                            'id' => $entry->id,
                            'name' => $entry->participant_name,
                            'ticket_code' => $entry->ticket_code,
                            'email' => $entry->email,
                            'phone' => $entry->phone,
                            'facebook_handle' => $entry->facebook_handle,
                            'social_network' => $entry->social_network,
                            'social_network_label' => $entry->socialNetworkLabel(),
                        ])->values(), JSON_UNESCAPED_UNICODE) !!}
                    </script>
                @endif
            </section>

            <aside class="admin-panel newsletter-sidebar draw-participants-panel" aria-label="Participantes registrados">
                <div class="panel-heading">
                    <div><span class="eyebrow">BOLETOS</span><h2>{{ $contest->entries->count() }} {{ $contest->entries->count() === 1 ? 'registro' : 'registros' }}</h2></div>
                    @if($contest->entries->count() > 3)
                        <button class="filter-pill is-active" type="button" data-marquee-toggle aria-pressed="true" title="Pausar o reanudar recorrido">Auto-scroll</button>
                    @endif
                </div>
                @if($contest->entries->isNotEmpty())
                    <div class="editor-form" style="margin-bottom:12px;">
                        <label class="sr-only" for="participant-search">Buscar participante</label>
                        <input id="participant-search" type="search" placeholder="Buscar por nombre, folio o red social…" data-participant-search>
                    </div>
                @endif
                <div class="participant-marquee-wrap" data-participant-marquee>
                    <ul class="subscriber-list" data-participant-list>
                        @forelse($contest->entries as $entry)
                            <li class="subscriber-item" data-participant-row data-search-text="{{ mb_strtolower($entry->participant_name.' '.$entry->ticket_code.' '.$entry->email.' '.$entry->socialNetworkLabel().' '.$entry->facebook_handle) }}">
                                <div class="subscriber-meta">
                                    <strong>{{ $entry->participant_name }} <small style="color:var(--red);">({{ $entry->ticket_code }})</small></strong>
                                    <span>{{ $entry->email }} · {{ $entry->socialNetworkLabel() }}: {{ $entry->facebook_handle ?: 'No registrado' }}</span>
                                </div>
                                @if(!$contest->is_closed)
                                    <form action="{{ route('admin.contests.entries.destroy', [$contest, $entry]) }}" method="post" data-confirm="¿Eliminar a {{ $entry->participant_name }} del sorteo?">
                                        @csrf @method('DELETE')
                                        <button class="icon-action icon-action-danger" type="submit" title="Eliminar participante" aria-label="Eliminar {{ $entry->participant_name }}">
                                            @include('components.icon', ['name' => 'x', 'size' => 14])
                                        </button>
                                    </form>
                                @endif
                            </li>
                        @empty
                            <li class="empty-admin"><p>Sin participantes todavía.</p></li>
                        @endforelse
                    </ul>
                </div>
            </aside>
        </div>
    </div>
@endsection
