@extends('layouts.app')
@section('titulo', 'Programas por año')

@php
    $mesCorto = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    $money = fn ($n) => '$' . number_format((float) $n, 0);
    $authUser = auth()->user();
    $canEdit = $authUser?->can('programas.gestionar');
    $verCotizacion = $authUser?->can('cotizacion.ver');
    $rol = $authUser?->roles->first()?->name;
    $hoy = \Illuminate\Support\Carbon::today();
    $maxMes = max(1, (int) $monthCounts->max());
    $periodo = $mesActivo ? ucfirst($mesActivo->nombre) . ' ' . $anioActivo?->anio : ($anioActivo ? 'Todo ' . $anioActivo->anio : '');
    $anioIdx = $anios->search(fn ($a) => (int) $a->id === (int) $anioId);
    $anioPrev = $anioIdx !== false && $anioIdx > 0 ? $anios[$anioIdx - 1] : null;
    $anioSig = $anioIdx !== false && $anioIdx < $anios->count() - 1 ? $anios[$anioIdx + 1] : null;
    $grupos = $programas->groupBy('mes_id');
    $estadoPill = [
        'confirmado' => ['Confirmado', 'pp-pill--ok'],
        'cotizacion' => ['Cotización', 'pp-pill--warn'],
        'cancelado' => ['Cancelado', 'pp-pill--off'],
    ];
@endphp

@section('contenido')
<div class="container-fluid pp">

    {{-- Encabezado --}}
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-3">
        <div>
            <a href="{{ route('programas.index') }}" class="pp-volver"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>Listado general</a>
            <h1 class="pp-titulo">Programas por año</h1>
            <p class="pp-sub mb-0">Agenda de salidas por mes, con su estado comercial, cobranza y operación.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('programas.plantillas') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-copy me-1" aria-hidden="true"></i>Plantillas</a>
            @if ($canEdit)
                <a href="{{ route('programas.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>Nuevo programa</a>
            @endif
        </div>
    </div>

    @foreach (['success' => ['success', 'fa-check-circle'], 'error' => ['danger', 'fa-exclamation-triangle']] as $clave => [$tono, $icono])
        @if (session($clave))
            <div class="alert alert-{{ $tono }} alert-dismissible fade show py-2" role="alert">
                <i class="fas {{ $icono }} me-2"></i>{{ session($clave) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif
    @endforeach

    @if ($anios->isEmpty())
        <div class="pp-vacio">
            <i class="fas fa-calendar-times" aria-hidden="true"></i>
            <p class="mb-0">No hay años configurados en el sistema.</p>
        </div>
    @else
        {{-- Barra del año --}}
        <div class="pp-barra mb-3">
            <div class="pp-anios" role="tablist" aria-label="Año">
                <a class="pp-flecha {{ $anioPrev ? '' : 'disabled' }}" href="{{ $anioPrev ? route('programas.por-periodo', ['anio_id' => $anioPrev->id]) : '#' }}" aria-label="Año anterior">
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </a>
                @foreach ($anios as $anio)
                    @php $activo = (int) $anioId === (int) $anio->id; @endphp
                    <a href="{{ route('programas.por-periodo', ['anio_id' => $anio->id]) }}" class="pp-anio {{ $activo ? 'is-activo' : '' }}" role="tab" aria-selected="{{ $activo ? 'true' : 'false' }}">
                        {{ $anio->anio }} <span class="pp-anio__n">{{ (int) ($countsByAnio[$anio->id] ?? 0) }}</span>
                    </a>
                @endforeach
                <a class="pp-flecha {{ $anioSig ? '' : 'disabled' }}" href="{{ $anioSig ? route('programas.por-periodo', ['anio_id' => $anioSig->id]) : '#' }}" aria-label="Año siguiente">
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            </div>
            @if ($sinAsignarCount > 0)
                <a href="{{ route('programas.index') }}" class="pp-aviso" title="Asígnales año y mes al editarlos para que aparezcan aquí">
                    <i class="fas fa-exclamation-circle me-1" aria-hidden="true"></i>{{ $sinAsignarCount }} {{ $sinAsignarCount === 1 ? 'programa' : 'programas' }} sin año o mes
                </a>
            @endif
        </div>

        @if ($anioId)
            {{-- Resumen del periodo --}}
            <div class="pp-kpis mb-3">
                <div class="pp-kpi">
                    <span class="pp-kpi__label">Viajes · {{ $periodo }}</span>
                    <span class="pp-kpi__valor">{{ $resumen['viajes'] }}</span>
                    <span class="pp-kpi__det">
                        <span class="pp-dot pp-dot--ok"></span>{{ $resumen['confirmados'] }} confirmados
                        <span class="pp-dot pp-dot--warn ms-2"></span>{{ $resumen['cotizaciones'] }} en cotización
                        @if ($resumen['cancelados'])<span class="pp-dot pp-dot--off ms-2"></span>{{ $resumen['cancelados'] }} cancelados @endif
                    </span>
                </div>
                <div class="pp-kpi">
                    <span class="pp-kpi__label">Pasajeros</span>
                    <span class="pp-kpi__valor">{{ $resumen['pax'] }}</span>
                    <span class="pp-kpi__det">En viajes no cancelados</span>
                </div>
                <div class="pp-kpi">
                    <span class="pp-kpi__label">Próxima salida</span>
                    @if ($resumen['proxima'])
                        @php $px = $resumen['proxima']; $dias = $px->diasParaInicio(); @endphp
                        <span class="pp-kpi__valor pp-kpi__valor--sm">
                            {{ \Illuminate\Support\Carbon::parse($px->inicio)->translatedFormat('d M') }}
                            <small>{{ $dias === 0 ? 'hoy' : ($dias === 1 ? 'mañana' : "en {$dias} días") }}</small>
                        </span>
                        <span class="pp-kpi__det text-truncate" title="{{ $px->nombre }}">{{ $px->nombre }}</span>
                    @else
                        <span class="pp-kpi__valor pp-kpi__valor--sm">—</span>
                        <span class="pp-kpi__det">Sin salidas pendientes</span>
                    @endif
                </div>
                <div class="pp-kpi">
                    <span class="pp-kpi__label">Cobranza de confirmados</span>
                    @php $pctCobro = $resumen['facturado'] > 0 ? (int) round($resumen['cobrado'] / $resumen['facturado'] * 100) : 0; @endphp
                    @if ($resumen['confirmados'] > 0)
                        <span class="pp-kpi__valor pp-kpi__valor--sm">{{ $money($resumen['porCobrar']) }} <small>por cobrar</small></span>
                        <span class="pp-barrita {{ $pctCobro >= 100 ? 'is-ok' : '' }}" aria-hidden="true"><span style="width: {{ min(100, $pctCobro) }}%"></span></span>
                        <span class="pp-kpi__det">{{ $pctCobro }}% cobrado de {{ $money($resumen['facturado']) }}</span>
                    @else
                        <span class="pp-kpi__valor pp-kpi__valor--sm">—</span>
                        <span class="pp-kpi__det">Aún no hay viajes confirmados</span>
                    @endif
                </div>
            </div>

            {{-- Línea de meses --}}
            <nav class="pp-meses mb-4" aria-label="Meses de {{ $anioActivo?->anio }}">
                <a href="{{ route('programas.por-periodo', ['anio_id' => $anioId]) }}" class="pp-mes pp-mes--todo {{ ! $mesId ? 'is-activo' : '' }}">
                    <span class="pp-mes__nombre">Todo</span>
                    <span class="pp-mes__n">{{ $monthCounts->sum() }}</span>
                    <span class="pp-mes__sub">el año</span>
                </a>
                @foreach ($meses as $mes)
                    @php
                        $c = (int) ($monthCounts[$mes->id] ?? 0);
                        $est = $monthEstados[$mes->id] ?? [];
                        $activo = (int) $mesId === (int) $mes->id;
                        $esHoy = $anioActivo && (int) $anioActivo->anio === $hoy->year && (int) $mes->numero === $hoy->month;
                    @endphp
                    <a href="{{ route('programas.por-periodo', ['anio_id' => $anioId, 'mes_id' => $mes->id]) }}"
                       class="pp-mes {{ $activo ? 'is-activo' : '' }} {{ $c === 0 ? 'is-vacio' : '' }}"
                       title="{{ ucfirst($mes->nombre) }}: {{ $c }} {{ $c === 1 ? 'viaje' : 'viajes' }}">
                        <span class="pp-mes__nombre">{{ $mesCorto[$mes->numero - 1] ?? $mes->nombre }}@if ($esHoy)<span class="pp-mes__hoy" title="Mes actual"></span>@endif</span>
                        <span class="pp-mes__n">{{ $c }}</span>
                        <span class="pp-mes__barra" aria-hidden="true">
                            @foreach (['confirmado' => 'ok', 'cotizacion' => 'warn', 'cancelado' => 'off'] as $e => $tono)
                                @if (! empty($est[$e]))
                                    <span class="pp-mes__seg pp-mes__seg--{{ $tono }}" style="width: {{ round($est[$e] / $maxMes * 100) }}%"></span>
                                @endif
                            @endforeach
                        </span>
                    </a>
                @endforeach
            </nav>

            {{-- Agenda --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h2 class="pp-h2 mb-0">{{ $periodo }} <span class="pp-h2__n" data-pp-contador>{{ $programas->count() }} {{ $programas->count() === 1 ? 'viaje' : 'viajes' }}</span></h2>
                @if ($programas->isNotEmpty())
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="pp-filtros" role="group" aria-label="Filtrar por estado">
                            <button type="button" class="pp-filtro is-activo" data-pp-filtro="">Todos</button>
                            <button type="button" class="pp-filtro" data-pp-filtro="confirmado"><span class="pp-dot pp-dot--ok"></span>Confirmados</button>
                            <button type="button" class="pp-filtro" data-pp-filtro="cotizacion"><span class="pp-dot pp-dot--warn"></span>Cotización</button>
                            @if ($resumen['cancelados'])
                                <button type="button" class="pp-filtro" data-pp-filtro="cancelado"><span class="pp-dot pp-dot--off"></span>Cancelados</button>
                            @endif
                        </div>
                        <div class="pp-buscar">
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <input type="search" class="form-control form-control-sm" placeholder="Buscar viaje, código o cliente" data-pp-buscar aria-label="Buscar viaje">
                        </div>
                    </div>
                @endif
            </div>

            @if ($programas->isEmpty())
                <div class="pp-vacio">
                    <i class="far fa-calendar" aria-hidden="true"></i>
                    <p class="fw-semibold mb-1">No hay viajes en {{ $mesActivo ? $mesActivo->nombre . ' de ' . $anioActivo?->anio : $anioActivo?->anio }}</p>
                    <p class="small mb-3">Crea una cotización o asígnale este periodo a un programa existente.</p>
                    @if ($canEdit)
                        <a href="{{ route('programas.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1"></i>Nuevo programa</a>
                    @endif
                </div>
            @else
                <div class="pp-agenda" data-pp-agenda>
                    @foreach ($meses as $mes)
                        @continue(! isset($grupos[$mes->id]))
                        <section class="pp-grupo" data-pp-grupo>
                            @unless ($mesId)
                                <h3 class="pp-grupo__titulo">
                                    <a href="{{ route('programas.por-periodo', ['anio_id' => $anioId, 'mes_id' => $mes->id]) }}">{{ ucfirst($mes->nombre) }}</a>
                                    <span>{{ $grupos[$mes->id]->count() }}</span>
                                </h3>
                            @endunless

                            @foreach ($grupos[$mes->id] as $programa)
                                @php
                                    $fase = $programa->faseViaje();
                                    $estado = $programa->estado;
                                    $cobranza = $programa->cobranza();
                                    $dias = $programa->diasParaInicio();
                                    $svcTotal = $programa->servicios->count();
                                    $svcOk = $programa->servicios->where('estado', 'confirmado')->count();
                                    $tareasPend = $programa->tareas->where('completada', false)->count();
                                    $inicio = $programa->inicio ? \Illuminate\Support\Carbon::parse($programa->inicio) : null;
                                    $pax = $programa->paxs->count() ?: (int) $programa->cantidad_pax;
                                    $urlPrincipal = $canEdit ? route('programas.edit', $programa) : route('programas.ficha', $programa);
                                    [$estadoTxt, $estadoCls] = $estadoPill[$estado] ?? [ucfirst((string) $estado), 'pp-pill--off'];

                                    // Acción principal según la fase del viaje y el área de quien mira.
                                    $principal = match (true) {
                                        $fase === 'finalizado' && $verCotizacion => [route('programas.edit', [$programa, 'tab' => 'precios']), 'fa-chart-line', 'Métricas'],
                                        $fase === 'finalizado' => [route('programas.edit', [$programa, 'tab' => 'pagos']), 'fa-wallet', 'Pagos'],
                                        $rol === 'contabilidad' => [route('programas.edit', [$programa, 'tab' => 'pagos']), 'fa-dollar-sign', 'Pagos'],
                                        $rol === 'reservas' => [route('programas.rooming', $programa), 'fa-bed', 'Rooming'],
                                        default => [route('operaciones.index', ['q' => $programa->codigo]), 'fa-clipboard-check', 'Operación'],
                                    };
                                @endphp
                                <article class="pp-viaje {{ $estado === 'cancelado' ? 'is-cancelado' : '' }}"
                                         data-pp-estado="{{ $estado }}"
                                         data-pp-texto="{{ \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($programa->nombre . ' ' . $programa->codigo . ' ' . ($programa->cliente?->nombre ?? ''))) }}">
                                    {{-- Fecha de salida --}}
                                    <div class="pp-fecha {{ $fase === 'en_curso' ? 'is-encurso' : '' }}">
                                        @if ($inicio)
                                            <span class="pp-fecha__dia">{{ $inicio->format('d') }}</span>
                                            <span class="pp-fecha__mes">{{ $mesCorto[$inicio->month - 1] }}</span>
                                            @if ($programa->duracionDias())<span class="pp-fecha__dur">{{ $programa->duracionDias() }} días</span>@endif
                                        @else
                                            <span class="pp-fecha__dia">—</span>
                                            <span class="pp-fecha__dur">Sin fechas</span>
                                        @endif
                                    </div>

                                    {{-- Viaje --}}
                                    <div class="pp-viaje__main">
                                        <div class="pp-viaje__tags">
                                            <span class="pp-codigo">{{ $programa->codigo }}</span>
                                            <span class="pp-pill {{ $estadoCls }}">{{ $estadoTxt }}</span>
                                            @if ($fase === 'en_curso')
                                                <span class="pp-pill pp-pill--live"><span class="pp-pulso"></span>En servicio</span>
                                            @elseif ($fase === 'proximo' && $dias !== null && $estado !== 'cancelado')
                                                <span class="pp-pill pp-pill--info">{{ $dias === 0 ? 'Sale hoy' : ($dias === 1 ? 'Sale mañana' : "Sale en {$dias} días") }}</span>
                                            @elseif ($fase === 'finalizado')
                                                <span class="pp-pill pp-pill--off"><i class="fas fa-flag-checkered me-1"></i>Finalizado</span>
                                            @endif
                                        </div>
                                        <a href="{{ $urlPrincipal }}" class="pp-viaje__nombre">{{ $programa->nombre }}</a>
                                        <div class="pp-viaje__meta">
                                            <span><i class="far fa-user" aria-hidden="true"></i>{{ $programa->cliente?->nombre ?? 'Sin cliente' }}</span>
                                            <span><i class="fas fa-users" aria-hidden="true"></i>{{ $pax }} pax</span>
                                            @if ($programa->agentes->isNotEmpty())
                                                <span><i class="fas fa-user-tie" aria-hidden="true"></i>{{ $programa->agentes->pluck('nombre')->join(', ') }}</span>
                                            @endif
                                            @if ($inicio && $programa->fin)
                                                <span class="d-none d-md-inline"><i class="far fa-calendar" aria-hidden="true"></i>{{ $inicio->format('d/m') }} – {{ \Illuminate\Support\Carbon::parse($programa->fin)->format('d/m/Y') }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Estado operativo --}}
                                    <div class="pp-viaje__estado">
                                        @if ($estado === 'cancelado')
                                            <span class="small text-body-secondary">Viaje cancelado</span>
                                        @else
                                            <div class="pp-cobro">
                                                <span>Cobrado</span>
                                                <strong class="{{ $cobranza['porcentaje'] >= 100 ? 'text-success' : '' }}">{{ $cobranza['porcentaje'] }}%</strong>
                                            </div>
                                            <span class="pp-barrita {{ $cobranza['porcentaje'] >= 100 ? 'is-ok' : '' }} {{ $cobranza['saldoVencido'] ? 'is-alerta' : '' }}" title="{{ $money($cobranza['pagado']) }} de {{ $money($cobranza['total']) }}">
                                                <span style="width: {{ min(100, $cobranza['porcentaje']) }}%"></span>
                                            </span>
                                            <div class="pp-chips">
                                                <span title="Servicios confirmados"><i class="fas fa-clipboard-check" aria-hidden="true"></i>{{ $svcOk }}/{{ $svcTotal }}</span>
                                                @if ($tareasPend > 0)
                                                    <span class="is-warn" title="Tareas pendientes"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i>{{ $tareasPend }} {{ $tareasPend === 1 ? 'tarea' : 'tareas' }}</span>
                                                @else
                                                    <span class="is-ok" title="Sin tareas pendientes"><i class="fas fa-check" aria-hidden="true"></i>Al día</span>
                                                @endif
                                                @if ($cobranza['saldoVencido'] && $fase !== 'finalizado')
                                                    <span class="is-alerta" title="Pasó la fecha límite del saldo ({{ $cobranza['vencimientoSaldo']?->format('d/m/Y') }})"><i class="fas fa-clock" aria-hidden="true"></i>Saldo vencido</span>
                                                @endif
                                                @if ($fase === 'finalizado' && $cobranza['saldo'] > 0.01)
                                                    <span class="is-alerta" title="Saldo pendiente"><i class="fas fa-exclamation-circle" aria-hidden="true"></i>{{ $money($cobranza['saldo']) }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Acciones --}}
                                    <div class="pp-viaje__acciones">
                                        @if ($estado !== 'cancelado')
                                            <a href="{{ $principal[0] }}" class="btn btn-sm btn-outline-primary pp-btn"><i class="fas {{ $principal[1] }} me-1" aria-hidden="true"></i>{{ $principal[2] }}</a>
                                        @endif
                                        <div class="dropdown">
                                            <button class="btn btn-sm pp-mas" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Más acciones de {{ $programa->nombre }}">
                                                <i class="fas fa-ellipsis-h" aria-hidden="true"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow">
                                                @if ($canEdit)
                                                    <li><a class="dropdown-item" href="{{ route('programas.edit', $programa) }}"><i class="fas fa-edit fa-fw me-2 text-primary"></i>Editar programa</a></li>
                                                @endif
                                                <li><a class="dropdown-item" href="{{ route('programas.ficha', $programa) }}"><i class="fas fa-id-card fa-fw me-2 text-primary"></i>Ficha operativa</a></li>
                                                @if ($fase !== 'finalizado' && $estado !== 'cancelado')
                                                    <li><a class="dropdown-item" href="{{ route('operaciones.index', ['q' => $programa->codigo]) }}"><i class="fas fa-clipboard-check fa-fw me-2 text-secondary"></i>Hoja de operaciones</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('programas.rooming', $programa) }}"><i class="fas fa-bed fa-fw me-2 text-secondary"></i>Rooming list</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('programas.edit', [$programa, 'tab' => 'tareas']) }}"><i class="fas fa-tasks fa-fw me-2 text-secondary"></i>Tareas</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('programas.edit', [$programa, 'tab' => 'alojamiento']) }}"><i class="fas fa-hotel fa-fw me-2 text-secondary"></i>Hoteles</a></li>
                                                @endif
                                                <li><a class="dropdown-item" href="{{ route('programas.edit', [$programa, 'tab' => 'pagos']) }}"><i class="fas fa-wallet fa-fw me-2 text-success"></i>Pagos y cobros</a></li>
                                                @if ($verCotizacion)
                                                    <li><a class="dropdown-item" href="{{ route('programas.edit', [$programa, 'tab' => 'precios']) }}"><i class="fas fa-chart-line fa-fw me-2 text-success"></i>Costos y margen</a></li>
                                                @endif
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item" href="{{ route('itinerario', $programa) }}" target="_blank" rel="noopener"><i class="fas fa-external-link-alt fa-fw me-2 text-secondary"></i>Itinerario web</a></li>
                                                <li><a class="dropdown-item" href="{{ route('programas.pdf', $programa) }}" data-pdf-preview="{{ route('programas.pdf', [$programa, 'ver' => 1]) }}" data-pdf-title="{{ $programa->nombre }}"><i class="fas fa-file-pdf fa-fw me-2 text-danger"></i>PDF del programa</a></li>
                                                <li>
                                                    <button type="button" class="dropdown-item" data-historial-modal
                                                        data-programa-nombre="{{ $programa->nombre }}" data-programa-codigo="{{ $programa->codigo }}"
                                                        data-historial-url="{{ route('programas.historial', $programa) }}">
                                                        <i class="fas fa-history fa-fw me-2 text-secondary"></i>Historial
                                                    </button>
                                                </li>
                                                @if ($canEdit)
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item" href="{{ route('programas.duplicar', $programa) }}"><i class="fas fa-copy fa-fw me-2 text-secondary"></i>Duplicar viaje</a></li>
                                                    <li>
                                                        <form action="{{ route('programas.plantilla.store', $programa) }}" method="POST">
                                                            @csrf
                                                            <button type="submit" class="dropdown-item"><i class="fas fa-bookmark fa-fw me-2 text-secondary"></i>Guardar como plantilla</button>
                                                        </form>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </section>
                    @endforeach
                    <div class="pp-vacio d-none" data-pp-sin-resultados>
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <p class="mb-0">Ningún viaje coincide con el filtro.</p>
                    </div>
                </div>
            @endif
        @endif
    @endif
</div>

@include('programas.partials.modal-historial')

<style>
    .pp { --pp-borde: var(--bs-border-color); --pp-sup: var(--bs-body-bg); --pp-sup2: var(--bs-tertiary-bg);
          --pp-ok: #198754; --pp-warn: #d97706; --pp-off: #94a3b8; --pp-live: #0f766e; --pp-radio: 12px; }
    .pp-volver { font-size: .8rem; color: var(--bs-secondary-color); text-decoration: none; }
    .pp-volver:hover { color: var(--bs-primary); }
    .pp-titulo { font-size: 1.6rem; font-weight: 700; letter-spacing: -.01em; margin: .15rem 0 .1rem; color: var(--bs-emphasis-color); }
    .pp-sub { font-size: .85rem; color: var(--bs-secondary-color); }

    /* Barra del año */
    .pp-barra { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; }
    .pp-anios { display: inline-flex; align-items: center; gap: .25rem; padding: .25rem; border: 1px solid var(--pp-borde); border-radius: 999px; background: var(--pp-sup); }
    .pp-anio { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .9rem; border-radius: 999px; font-weight: 600; font-size: .9rem; color: var(--bs-body-color); text-decoration: none; }
    .pp-anio:hover { background: var(--pp-sup2); color: var(--bs-emphasis-color); }
    .pp-anio__n { font-size: .7rem; font-weight: 700; padding: .05rem .45rem; border-radius: 999px; background: var(--pp-sup2); color: var(--bs-secondary-color); }
    .pp-anio.is-activo { background: var(--bs-primary-bg-subtle); color: var(--bs-primary-text-emphasis); box-shadow: inset 0 0 0 1px var(--bs-primary-border-subtle); }
    .pp-anio.is-activo .pp-anio__n { background: var(--bs-primary-border-subtle); color: var(--bs-primary-text-emphasis); }
    .pp-flecha { width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; color: var(--bs-secondary-color); text-decoration: none; font-size: .75rem; }
    .pp-flecha:hover { background: var(--pp-sup2); color: var(--bs-emphasis-color); }
    .pp-flecha.disabled { opacity: .3; pointer-events: none; }
    .pp-aviso { font-size: .8rem; font-weight: 600; padding: .35rem .75rem; border-radius: 999px; text-decoration: none;
                color: var(--bs-warning-text-emphasis); background: var(--bs-warning-bg-subtle); border: 1px solid var(--bs-warning-border-subtle); }
    .pp-aviso:hover { filter: brightness(.97); color: var(--bs-warning-text-emphasis); }

    /* Resumen */
    .pp-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; }
    .pp-kpi { display: flex; flex-direction: column; gap: .2rem; min-width: 0; padding: .9rem 1rem; border: 1px solid var(--pp-borde); border-radius: var(--pp-radio); background: var(--pp-sup); }
    .pp-kpi__label { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .05em; color: var(--bs-secondary-color); }
    .pp-kpi__valor { font-size: 1.75rem; font-weight: 700; line-height: 1.1; color: var(--bs-emphasis-color); font-variant-numeric: tabular-nums; }
    .pp-kpi__valor--sm { font-size: 1.3rem; }
    .pp-kpi__valor small { font-size: .78rem; font-weight: 500; color: var(--bs-secondary-color); margin-left: .25rem; }
    .pp-kpi__det { font-size: .78rem; color: var(--bs-secondary-color); }
    .pp-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: .3rem; vertical-align: 1px; }
    .pp-dot--ok { background: var(--pp-ok); } .pp-dot--warn { background: var(--pp-warn); } .pp-dot--off { background: var(--pp-off); }
    .pp-barrita { display: block; height: 6px; border-radius: 999px; background: var(--pp-sup2); overflow: hidden; margin: .2rem 0; }
    .pp-barrita > span { display: block; height: 100%; border-radius: inherit; background: var(--bs-primary); }
    .pp-barrita.is-ok > span { background: var(--pp-ok); }
    .pp-barrita.is-alerta > span { background: var(--bs-danger); }

    /* Línea de meses */
    .pp-meses { display: grid; grid-template-columns: repeat(13, minmax(0, 1fr)); gap: .4rem; }
    .pp-mes { display: flex; flex-direction: column; gap: .15rem; padding: .55rem .6rem .5rem; border: 1px solid var(--pp-borde); border-radius: 10px;
              background: var(--pp-sup); text-decoration: none; color: var(--bs-body-color); transition: border-color .15s, transform .15s; min-width: 0; }
    .pp-mes:hover { border-color: rgba(var(--bs-primary-rgb), .5); transform: translateY(-1px); color: var(--bs-emphasis-color); }
    .pp-mes__nombre { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--bs-secondary-color); display: flex; align-items: center; gap: .3rem; }
    .pp-mes__n { font-size: 1.25rem; font-weight: 700; line-height: 1; color: var(--bs-emphasis-color); font-variant-numeric: tabular-nums; }
    .pp-mes__sub { font-size: .7rem; color: var(--bs-secondary-color); }
    .pp-mes__barra { display: flex; height: 4px; border-radius: 999px; background: var(--pp-sup2); overflow: hidden; margin-top: .2rem; }
    .pp-mes__seg--ok { background: var(--pp-ok); } .pp-mes__seg--warn { background: var(--pp-warn); } .pp-mes__seg--off { background: var(--pp-off); }
    .pp-mes__hoy { width: 6px; height: 6px; border-radius: 50%; background: var(--bs-primary); box-shadow: 0 0 0 3px rgba(var(--bs-primary-rgb), .2); }
    .pp-mes.is-vacio .pp-mes__n { color: var(--bs-secondary-color); opacity: .55; }
    .pp-mes.is-activo { border-color: var(--bs-primary); background: rgba(var(--bs-primary-rgb), .1); box-shadow: inset 0 0 0 1px var(--bs-primary); }
    .pp-mes.is-activo .pp-mes__nombre { color: var(--bs-primary); }

    /* Agenda */
    .pp-h2 { font-size: 1.15rem; font-weight: 700; color: var(--bs-emphasis-color); }
    .pp-h2__n { font-size: .8rem; font-weight: 600; color: var(--bs-secondary-color); margin-left: .4rem; }
    .pp-filtros { display: inline-flex; padding: .2rem; gap: .15rem; border: 1px solid var(--pp-borde); border-radius: 999px; background: var(--pp-sup); }
    .pp-filtro { border: 0; background: none; padding: .3rem .75rem; border-radius: 999px; font-size: .8rem; font-weight: 600; color: var(--bs-secondary-color); }
    .pp-filtro:hover { color: var(--bs-emphasis-color); }
    .pp-filtro.is-activo { background: var(--pp-sup2); color: var(--bs-emphasis-color); box-shadow: 0 1px 2px rgba(0,0,0,.08); }
    .pp-buscar { position: relative; }
    .pp-buscar i { position: absolute; left: .7rem; top: 50%; transform: translateY(-50%); font-size: .75rem; color: var(--bs-secondary-color); }
    .pp-buscar input { padding-left: 2rem; border-radius: 999px; min-width: 240px; }
    .pp-agenda { border: 1px solid var(--pp-borde); border-radius: var(--pp-radio); background: var(--pp-sup); overflow: hidden; margin-bottom: 2rem; }
    .pp-grupo__titulo { display: flex; align-items: center; gap: .5rem; margin: 0; padding: .55rem 1rem; font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
                        background: var(--pp-sup2); color: var(--bs-secondary-color); border-bottom: 1px solid var(--pp-borde); }
    .pp-grupo + .pp-grupo .pp-grupo__titulo { border-top: 1px solid var(--pp-borde); }
    .pp-grupo__titulo a { color: inherit; text-decoration: none; } .pp-grupo__titulo a:hover { color: var(--bs-primary); }
    .pp-grupo__titulo span { font-size: .7rem; padding: 0 .45rem; border-radius: 999px; background: var(--pp-sup); }
    .pp-viaje { display: grid; grid-template-columns: 64px minmax(0, 1fr) 230px auto; align-items: center; gap: 1.1rem; padding: .9rem 1rem; border-bottom: 1px solid var(--pp-borde); }
    .pp-grupo .pp-viaje:last-child { border-bottom: 0; }
    .pp-viaje:hover { background: rgba(var(--bs-primary-rgb), .035); }
    .pp-viaje[hidden], .pp-grupo[hidden] { display: none !important; }
    .pp-viaje.is-cancelado { opacity: .55; }
    .pp-viaje.is-cancelado .pp-viaje__nombre { text-decoration: line-through; }
    .pp-fecha { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: .45rem .2rem; border-radius: 10px; border: 1px solid var(--pp-borde); background: var(--pp-sup2); text-align: center; }
    .pp-fecha.is-encurso { border-color: var(--pp-live); background: rgba(15, 118, 110, .1); }
    .pp-fecha__dia { font-size: 1.35rem; font-weight: 700; line-height: 1; color: var(--bs-emphasis-color); font-variant-numeric: tabular-nums; }
    .pp-fecha__mes { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--bs-primary); }
    .pp-fecha__dur { font-size: .64rem; color: var(--bs-secondary-color); margin-top: .1rem; }
    .pp-viaje__tags { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; margin-bottom: .2rem; }
    .pp-codigo { font-family: var(--bs-font-monospace); font-size: .7rem; font-weight: 600; color: var(--bs-secondary-color); }
    .pp-pill { display: inline-flex; align-items: center; gap: .3rem; font-size: .68rem; font-weight: 700; padding: .12rem .5rem; border-radius: 999px; border: 1px solid transparent; }
    .pp-pill--ok { color: var(--bs-success-text-emphasis); background: var(--bs-success-bg-subtle); border-color: var(--bs-success-border-subtle); }
    .pp-pill--warn { color: var(--bs-warning-text-emphasis); background: var(--bs-warning-bg-subtle); border-color: var(--bs-warning-border-subtle); }
    .pp-pill--off { color: var(--bs-secondary-color); background: var(--pp-sup2); border-color: var(--pp-borde); }
    .pp-pill--info { color: var(--bs-primary-text-emphasis); background: var(--bs-primary-bg-subtle); border-color: var(--bs-primary-border-subtle); }
    .pp-pill--live { color: #fff; background: var(--pp-live); }
    .pp-pulso { width: 6px; height: 6px; border-radius: 50%; background: #5eead4; animation: pp-pulso 1.6s infinite; }
    @keyframes pp-pulso { 0%,100% { opacity: 1; } 50% { opacity: .35; } }
    @media (prefers-reduced-motion: reduce) { .pp-pulso { animation: none; } .pp-mes { transition: none; } }
    .pp-viaje__nombre { display: block; font-weight: 700; font-size: .98rem; color: var(--bs-emphasis-color); text-decoration: none; line-height: 1.3; }
    .pp-viaje__nombre:hover { color: var(--bs-primary); }
    .pp-viaje__meta { display: flex; flex-wrap: wrap; gap: .25rem .9rem; margin-top: .25rem; font-size: .78rem; color: var(--bs-secondary-color); }
    .pp-viaje__meta i { margin-right: .3rem; opacity: .75; }
    .pp-cobro { display: flex; justify-content: space-between; font-size: .75rem; color: var(--bs-secondary-color); }
    .pp-cobro strong { color: var(--bs-emphasis-color); font-variant-numeric: tabular-nums; }
    .pp-chips { display: flex; flex-wrap: wrap; gap: .3rem .7rem; font-size: .74rem; color: var(--bs-secondary-color); }
    .pp-chips i { margin-right: .25rem; }
    .pp-chips .is-warn { color: var(--bs-warning-text-emphasis); font-weight: 600; }
    .pp-chips .is-ok { color: var(--bs-success-text-emphasis); }
    .pp-chips .is-alerta { color: var(--bs-danger-text-emphasis); font-weight: 600; }
    .pp-viaje__acciones { display: flex; align-items: center; gap: .35rem; justify-content: flex-end; }
    .pp-btn { border-radius: 8px; font-weight: 600; white-space: nowrap; }
    .pp-mas { width: 32px; height: 31px; padding: 0; border-radius: 8px; border: 1px solid var(--pp-borde); color: var(--bs-secondary-color); }
    .pp-mas:hover, .pp-mas[aria-expanded="true"] { background: var(--pp-sup2); color: var(--bs-emphasis-color); }
    .pp-vacio { text-align: center; padding: 3rem 1rem; color: var(--bs-secondary-color); border: 1px dashed var(--pp-borde); border-radius: var(--pp-radio); }
    .pp-vacio > i { font-size: 2rem; opacity: .4; display: block; margin-bottom: .75rem; }
    .pp-agenda .pp-vacio { border: 0; }

    @media (max-width: 1199.98px) {
        .pp-meses { grid-template-columns: repeat(7, minmax(0, 1fr)); }
        .pp-viaje { grid-template-columns: 60px minmax(0, 1fr) 190px auto; }
    }
    @media (max-width: 991.98px) {
        .pp-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pp-viaje { grid-template-columns: 56px minmax(0, 1fr) auto; }
        .pp-viaje__estado { grid-column: 2 / -1; grid-row: 2; }
    }
    @media (max-width: 575.98px) {
        .pp-meses { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .pp-kpis { grid-template-columns: minmax(0, 1fr); }
        .pp-buscar input { min-width: 0; width: 100%; }
        .pp-buscar { flex: 1 1 100%; }
        .pp-viaje { grid-template-columns: 52px minmax(0, 1fr); gap: .75rem; }
        .pp-viaje__estado, .pp-viaje__acciones { grid-column: 1 / -1; }
        .pp-viaje__acciones { justify-content: flex-start; }
    }
</style>

<script>
(function () {
    const agenda = document.querySelector('[data-pp-agenda]');
    if (!agenda) return;
    const filtros = document.querySelectorAll('[data-pp-filtro]');
    const buscar = document.querySelector('[data-pp-buscar]');
    const contador = document.querySelector('[data-pp-contador]');
    const vacio = agenda.querySelector('[data-pp-sin-resultados]');
    let estado = '';

    const normalizar = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

    function aplicar() {
        const q = normalizar(buscar?.value.trim() || '');
        let visibles = 0;
        agenda.querySelectorAll('[data-pp-grupo]').forEach((grupo) => {
            let enGrupo = 0;
            grupo.querySelectorAll('.pp-viaje').forEach((fila) => {
                const ok = (!estado || fila.dataset.ppEstado === estado) && (!q || fila.dataset.ppTexto.includes(q));
                fila.hidden = !ok;
                if (ok) enGrupo++;
            });
            grupo.hidden = enGrupo === 0;
            visibles += enGrupo;
        });
        vacio.classList.toggle('d-none', visibles > 0);
        if (contador) contador.textContent = `${visibles} ${visibles === 1 ? 'viaje' : 'viajes'}`;
    }

    filtros.forEach((btn) => btn.addEventListener('click', () => {
        estado = btn.dataset.ppFiltro;
        filtros.forEach((b) => b.classList.toggle('is-activo', b === btn));
        aplicar();
    }));
    buscar?.addEventListener('input', aplicar);
})();
</script>
@endsection
