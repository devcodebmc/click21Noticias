@extends('admin.layout')

@section('title', 'Configuración')

@section('content')
    <div class="admin-page-heading">
        <div>
            <span class="eyebrow">AJUSTES DEL SITIO</span>
            <h1>Configuración</h1>
            <p>Adapta la actualización en vivo de la portada al ritmo de tu audiencia.</p>
        </div>
        <span class="status-pill {{ $pollEnabled ? 'status-published' : 'status-draft' }}">
            {{ $pollEnabled ? 'Actualización activa' : 'Actualización desactivada' }}
        </span>
    </div>

    <section class="admin-panel settings-panel">
        <div class="settings-intro">
            <span class="settings-intro-mark" aria-hidden="true">@include('components.icon', ['name' => 'rotate-ccw', 'size' => 20])</span>
            <div>
                <span class="eyebrow">EXPERIENCIA EN VIVO</span>
                <h2>Noticias de portada</h2>
                <p>La portada consulta si hay contenido nuevo y lo actualiza sin recargar la página. Las pestañas en segundo plano pausan las consultas.</p>
            </div>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="post" class="settings-form">
            @csrf
            @method('PUT')

            <label class="polling-master-toggle">
                <input
                    type="checkbox"
                    name="home_poll_enabled"
                    value="1"
                    role="switch"
                    aria-checked="{{ old('home_poll_enabled', $pollEnabled) ? 'true' : 'false' }}"
                    data-home-poll-toggle
                    @checked(old('home_poll_enabled', $pollEnabled))
                >
                <span class="polling-master-copy">
                    <strong>Actualizar la portada automáticamente</strong>
                    <small>Al apagarlo, las publicaciones nuevas se mostrarán al recargar la página.</small>
                </span>
                <span class="polling-switch-track" aria-hidden="true"></span>
            </label>

            <fieldset class="poll-interval-fieldset" data-home-poll-options @disabled(!old('home_poll_enabled', $pollEnabled))>
                <legend>Frecuencia de actualización</legend>
                <p>Elige cada cuánto revisar si hay noticias nuevas.</p>
                <div class="poll-interval-grid">
                    @foreach($pollIntervals as $seconds => $label)
                        @php
                            $minutes = (int) ($seconds / 60);
                            $description = match ($minutes) {
                                1 => 'Lo más rápido',
                                2 => 'Actualización frecuente',
                                5 => 'Equilibrio recomendado',
                                default => 'Menos consultas al servidor',
                            };
                        @endphp
                        <label class="poll-interval-option">
                            <input
                                type="radio"
                                name="home_poll_interval"
                                value="{{ $seconds }}"
                                required
                                @checked((int) old('home_poll_interval', $selectedPollInterval) === $seconds)
                            >
                            <span class="poll-interval-card">
                                <span class="poll-interval-check" aria-hidden="true">✓</span>
                                <strong>{{ $label }}</strong>
                                <small>{{ $description }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('home_poll_interval')<span class="field-error">{{ $message }}</span>@enderror
            </fieldset>

            <div class="settings-form-footer">
                <span class="field-hint">Un intervalo más largo reduce el número de consultas. La configuración se aplica también a las portadas que ya están abiertas.</span>
                <button class="button button-red" type="submit">Guardar configuración @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</button>
            </div>
        </form>
    </section>
@endsection
