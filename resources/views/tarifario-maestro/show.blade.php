@extends('layouts.app')
@section('titulo', 'Tarifario: ' . $servicio->codigo . ' · ' . $servicio->nombre)

@php
    $tieneNino = $servicio->tieneTarifaNino();
    $tipo = $servicio->tipo_calculo;
    $esEscala = $tipo === 'escala_pax' && ! empty($servicio->precios_escalonados);
    $esc = [];
    foreach (array_keys(\App\Models\TarifarioServicio::SECCIONES_ESCALA) as $sec) {
        $esc[$sec] = $servicio->escala($sec);
    }
    $hayFeriado = $esEscala && ($esc['feriado'] !== [] || $esc['feriado_nino'] !== []);
    $mostrarTabla = $esEscala || in_array($tipo, ['por_persona', 'por_grupo'], true);
    $columnas = array_values(array_filter(['normal', 'nino', $hayFeriado ? 'feriado' : null, $hayFeriado ? 'feriado_nino' : null]));
    $maxPax = 20;
    if ($esEscala) {
        $claves = collect($esc)->flatMap(fn ($s) => array_map('intval', array_keys($s)));
        $maxPax = max(1, min(20, (int) ($claves->max() ?? 20)));
    }

    /**
     * Costo neto por persona de una columna para N pax: [valor, repite_adulto]. En las escalas se muestra lo que
     * dice la hoja; si falta la columna de niño, se repite la de adulto (así se cobra) y se marca en gris.
     */
    $celda = function (string $sec, int $p) use ($esEscala, $esc, $servicio, $tieneNino): array {
        if ($esEscala) {
            $v = $esc[$sec][(string) $p] ?? null;
            if ($v !== null) {
                return [(float) $v, false];
            }
            $respaldo = ['nino' => 'normal', 'feriado_nino' => 'feriado'][$sec] ?? null;
            if ($respaldo && $esc[$sec] === []) {
                $r = $esc[$respaldo][(string) $p] ?? null;

                return [$r === null ? null : (float) $r, true];
            }

            return [null, false];
        }
        $nino = str_contains($sec, 'nino');

        return [$servicio->calcularCosto($p, false, $nino ? 'nino' : 'adulto'), $nino && ! $tieneNino];
    };
    $iconoCat = match ($servicio->categoria) {
        'tour' => 'fa-map-marked-alt',
        'traslado' => 'fa-shuttle-van',
        'trek' => 'fa-hiking',
        'boleto' => 'fa-ticket-alt',
        'alimentacion' => 'fa-utensils',
        'viatico' => 'fa-hotel',
        'propina' => 'fa-hand-holding-usd',
        'ceremonia' => 'fa-fire',
        default => 'fa-calculator',
    };
    $usd = fn ($v) => '$' . number_format((float) $v, 2);
    $conComision = (float) $servicio->comision_pct > 0;
    $partes = $servicio->partesParaVista();
@endphp

@section('contenido')
<div class="container-fluid px-3 px-md-4 py-3">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Inicio</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tarifario-maestro.index') }}" class="text-decoration-none">Tarifario</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $servicio->codigo }}</li>
        </ol>
    </nav>

    @if (session('exito'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm mb-3" role="alert">
            <i class="fas fa-check-circle"></i>
            <div>{{ session('exito') }}</div>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    {{-- Encabezado --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                <div class="d-flex align-items-start gap-3 min-w-0">
                    <div class="bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px;">
                        <i class="fas {{ $iconoCat }} fs-4"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <span class="badge bg-dark text-white font-monospace px-2 py-1">{{ $servicio->codigo }}</span>
                            <span class="badge bg-light text-dark border px-2 py-1">{{ $servicio->categoria_nombre }}</span>
                            @if ($servicio->duracion_horas)
                                <span class="badge bg-light text-muted border px-2 py-1"><i class="far fa-clock me-1"></i>{{ (float) $servicio->duracion_horas }} h</span>
                            @endif
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                Comisión {{ (float) $servicio->comision_pct }}%{{ $servicio->aplica_igv_comision ? ' + IGV' : '' }}
                            </span>
                            @if ($tieneNino)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1"><i class="fas fa-child me-1"></i>Tarifa de niño</span>
                            @endif
                        </div>
                        <h1 class="h4 fw-bold mb-1">{{ $servicio->nombre }}</h1>
                        @if ($servicio->lugares_visita)
                            <p class="text-muted small mb-0"><i class="fas fa-map-marker-alt text-primary me-1"></i>{{ $servicio->lugares_visita }}</p>
                        @endif
                    </div>
                </div>

                <div class="d-flex gap-2 flex-shrink-0">
                    <a href="{{ route('tarifario-maestro.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Catálogo</a>
                    @can('proveedores.gestionar')
                        <a href="{{ route('tarifario-maestro.edit', $servicio) }}" class="btn btn-primary btn-sm"><i class="fas fa-edit me-1"></i> Editar tarifas</a>
                    @endcan
                </div>
            </div>

            @if ($servicio->descripcion)
                <div class="mt-3 pt-3 border-top small text-muted">{{ $servicio->descripcion }}</div>
            @endif
        </div>
    </div>

    {{-- Simulador --}}
    <div class="card border-0 shadow-sm rounded-3 mb-3 border-top border-4 border-primary">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="fas fa-calculator text-primary me-2"></i>Simulador de cotización</h2>
                <small class="text-muted">Venta = costo neto + {{ (float) $servicio->comision_pct }}% de comisión{{ $servicio->aplica_igv_comision ? ' + 18% IGV de la comisión' : '' }}</small>
            </div>

            <div class="row g-3 align-items-stretch">
                <div class="col-12 col-lg-4">
                    <div class="p-3 bg-body-tertiary rounded-3 border h-100">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0" for="sim-adultos"><i class="fas fa-user text-primary me-1"></i>Adultos</label>
                                <span class="badge bg-primary font-monospace px-2" id="sim-adultos-badge">2</span>
                            </div>
                            <input type="range" class="form-range" id="sim-adultos" min="1" max="20" value="2">
                        </div>
                        <div class="mb-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0" for="sim-ninos"><i class="fas fa-child text-info me-1"></i>Niños</label>
                                <span class="badge bg-info text-dark font-monospace px-2" id="sim-ninos-badge">0</span>
                            </div>
                            <input type="range" class="form-range" id="sim-ninos" min="0" max="19" value="0">
                        </div>
                        <div class="d-flex justify-content-between small text-muted" style="font-size: 0.72rem;">
                            <span>Grupo: <strong class="font-monospace" id="sim-total-pax">2</strong> pax (máx. 20)</span>
                        </div>
                        <div class="form-check form-switch mt-3 mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="sim-feriado">
                            <label class="form-check-label small fw-semibold" for="sim-feriado"><i class="fas fa-calendar-day text-warning me-1"></i>Feriado</label>
                        </div>
                        <small class="text-muted d-block mt-2" style="font-size: 0.72rem;" id="sim-nota">
                            @if (! $tieneNino)
                                Este servicio no tiene tarifa de niño: los niños pagan como adultos.
                            @elseif ($esEscala)
                                El grupo se cuenta con adultos + niños; a cada niño se le aplica su fila de la tabla de niños.
                            @endif
                        </small>
                    </div>
                </div>

                <div class="col-12 col-lg-8">
                    <div class="row g-2 h-100">
                        <div class="col-12 col-sm-6">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="small text-uppercase fw-semibold text-muted" style="font-size: 0.7rem;"><i class="fas fa-user me-1"></i>Por adulto</div>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <span class="fs-3 fw-bold text-primary font-monospace" id="res-venta-adulto">$0.00</span>
                                    <small class="text-muted">venta</small>
                                </div>
                                <small class="text-muted font-monospace" id="res-costo-adulto">Neto $0.00</small>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="border rounded-3 p-3 h-100 {{ $tieneNino ? 'bg-info-subtle border-info-subtle' : '' }}">
                                <div class="small text-uppercase fw-semibold text-muted" style="font-size: 0.7rem;"><i class="fas fa-child me-1"></i>Por niño</div>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <span class="fs-3 fw-bold text-info-emphasis font-monospace" id="res-venta-nino">$0.00</span>
                                    <small class="text-muted">venta</small>
                                </div>
                                <small class="text-muted font-monospace" id="res-costo-nino">Neto $0.00</small>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="bg-dark-subtle rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="small text-uppercase fw-bold" style="font-size: 0.72rem;"><i class="fas fa-users me-1"></i>Total venta del grupo</div>
                                    <small class="text-muted" id="res-grupo-detalle">2 adultos</small>
                                </div>
                                <div class="text-end">
                                    <div class="fs-3 fw-bolder font-monospace" id="res-venta-grupo">$0.00</div>
                                    <small class="text-muted font-monospace" id="res-costo-grupo">Neto $0.00 · comisión + IGV $0.00</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Qué incluye: cada parte de la hoja con su costo para el grupo del simulador --}}
    @if ($partes !== [])
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3 p-md-4 pb-2">
                <h2 class="h6 fw-bold mb-1"><i class="fas fa-list-ul text-primary me-2"></i>Qué incluye</h2>
                <small class="text-muted">
                    Detalle de la hoja del Excel para <strong id="inc-grupo">2 adultos · 2 pax</strong>. Mueve los controles del simulador para ver cómo cambia cada parte según la cantidad de personas.
                </small>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 tm-incluye" style="font-size: 0.88rem;">
                    <thead class="table-light small">
                        <tr>
                            <th class="ps-3">Concepto</th>
                            <th class="text-end"><i class="fas fa-user text-primary me-1"></i>Por adulto</th>
                            <th class="text-end tm-matriz__nino" data-col-nino><i class="fas fa-child text-info me-1"></i>Por niño</th>
                            <th class="text-end pe-3">Total del grupo</th>
                        </tr>
                    </thead>
                    <tbody id="inc-filas"></tbody>
                    <tfoot class="fw-bold">
                        <tr class="table-light">
                            <td class="ps-3">Total por persona</td>
                            <td class="text-end font-monospace" id="inc-tot-adulto"></td>
                            <td class="text-end font-monospace tm-matriz__nino" data-col-nino id="inc-tot-nino"></td>
                            <td class="text-end pe-3 font-monospace" id="inc-tot-grupo"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="px-3 px-md-4 py-2 small text-muted" id="inc-nota"></div>
        </div>
    @endif

    {{-- Tabla de 1 a 20 pax: adulto y niño (y feriado si la hoja lo tiene), en todos los tipos de servicio --}}
    @if ($mostrarTabla)
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3 p-md-4 pb-2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-1"><i class="fas fa-table text-primary me-2"></i>Precio por pasajero de 1 a {{ $maxPax }} pax · adultos y niños</h2>
                        <small class="text-muted">
                            @if ($tipo === 'por_persona')
                                Precio fijo por persona: no cambia con el tamaño del grupo.
                            @elseif ($tipo === 'por_grupo')
                                Costo del grupo {{ $usd($servicio->costo_grupo) }} repartido entre todos los pasajeros.
                            @else
                                Según el tamaño del grupo, como en la hoja del Excel.
                            @endif
                            USD por persona{{ $conComision ? '; arriba el costo neto y abajo la venta con comisión' : ', costo neto (sin comisión)' }}.
                            La fila del simulador queda resaltada.
                        </small>
                    </div>
                    @can('proveedores.gestionar')
                        <a href="{{ route('tarifario-maestro.edit', $servicio) }}" class="btn btn-outline-primary btn-sm"><i class="fas fa-pen me-1"></i> Editar tarifas</a>
                    @endcan
                </div>
                @unless ($tieneNino)
                    <div class="small text-muted mt-2">
                        <i class="fas fa-info-circle me-1"></i>Este servicio no tiene tarifa de niño: la columna <strong>Niño</strong> repite el precio de adulto (en gris), que es lo que se cobra.
                    </div>
                @endunless
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 text-center tm-matriz" style="font-size: 0.86rem;">
                    <thead class="table-light small">
                        @if ($hayFeriado)
                            <tr>
                                <th rowspan="2" class="text-start ps-3 align-middle">Pax</th>
                                <th colspan="2" class="text-uppercase" style="letter-spacing: .5px;">Regular</th>
                                <th colspan="2" class="text-uppercase tm-matriz__sep" style="letter-spacing: .5px;"><i class="fas fa-calendar-day text-warning me-1"></i>Feriado</th>
                            </tr>
                        @endif
                        <tr>
                            @unless ($hayFeriado)<th class="text-start ps-3">Pax</th>@endunless
                            @foreach ($columnas as $sec)
                                <th class="{{ str_contains($sec, 'nino') ? 'tm-matriz__nino' : '' }} {{ $sec === 'feriado' ? 'tm-matriz__sep' : '' }}">
                                    @if (str_contains($sec, 'nino'))
                                        <i class="fas fa-child text-info me-1"></i>Niño
                                    @else
                                        <i class="fas fa-user text-primary me-1"></i>Adulto
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @for ($p = 1; $p <= $maxPax; $p++)
                            <tr data-fila-pax="{{ $p }}">
                                <th scope="row" class="text-start ps-3 font-monospace">{{ $p }}</th>
                                @foreach ($columnas as $sec)
                                    @php [$v, $repite] = $celda($sec, $p); @endphp
                                    <td class="{{ str_contains($sec, 'nino') ? 'tm-matriz__nino' : '' }} {{ $sec === 'feriado' ? 'tm-matriz__sep' : '' }} {{ $repite ? 'tm-matriz__repite' : '' }}"
                                        @if ($repite) title="Sin tarifa de niño: paga como adulto" @endif>
                                        @if ($v === null)
                                            <span class="text-muted" title="Sin tarifa en la hoja para este tamaño de grupo">—</span>
                                        @elseif ($conComision)
                                            <div class="font-monospace text-muted">{{ $usd($v) }}</div>
                                            <div class="font-monospace fw-bold">{{ $usd($servicio->venta($v)) }}</div>
                                        @else
                                            <div class="font-monospace fw-bold">{{ $usd($v) }}</div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($servicio->categoria === 'boleto')
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3 p-md-4 small text-muted">
                <h2 class="h6 fw-bold mb-2 text-body"><i class="fas fa-info-circle text-primary me-2"></i>Requisitos</h2>
                <p class="mb-1"><strong class="text-body">Documentos:</strong> pasaporte vigente o DNI. Los menores de edad acreditan su identidad y parentesco.</p>
                <p class="mb-1"><strong class="text-body">Estudiantes:</strong> carné universitario vigente (SUNEDU) o ISIC.</p>
                <p class="mb-0"><strong class="text-body">Emisión:</strong> las entradas a Machu Picchu y Camino Inca son nominativas, intransferibles y no reembolsables.</p>
            </div>
        </div>
    @endif

</div>

<style>
    .tm-matriz .tm-matriz__nino, .tm-incluye .tm-matriz__nino { background-color: rgba(var(--bs-info-rgb), 0.06); }
    .tm-matriz .tm-matriz__sep { border-left: 2px solid var(--bs-border-color); }
    .tm-matriz tr.is-actual > * { background-color: rgba(var(--bs-primary-rgb), 0.12) !important; }
    .tm-matriz tr.is-actual th { color: var(--bs-primary); }
    .tm-matriz .tm-matriz__repite div { color: var(--bs-secondary-color) !important; font-weight: 400 !important; font-style: italic; }
</style>

<script>
(function () {
    const S = {
        tipo: @json($servicio->tipo_calculo),
        comision: {{ (float) $servicio->comision_pct }},
        igv: {{ $servicio->aplica_igv_comision ? 'true' : 'false' }},
        adulto: {{ (float) ($servicio->precio_adulto ?? 0) }},
        nino: {{ (float) ($servicio->precio_nino ?? 0) }},
        grupo: {{ (float) ($servicio->costo_grupo ?? 0) }},
        tieneNino: {{ $tieneNino ? 'true' : 'false' }},
        esc: @json((object) ($servicio->precios_escalonados ?? [])),
        partes: @json($partes),
    };
    const $ = (id) => document.getElementById(id);
    const money = (v) => '$' + v.toFixed(2);

    // Mismo orden de respaldo que TarifarioServicio::seccionParaCotizar.
    function seccion(feriado, nino) {
        const orden = nino && feriado ? ['feriado_nino', 'feriado', 'nino', 'normal']
            : nino ? ['nino', 'normal'] : feriado ? ['feriado', 'normal'] : ['normal'];
        for (const k of orden) {
            if (S.esc[k] && Object.keys(S.esc[k]).length) return S.esc[k];
        }
        return ['normal', 'feriado', 'nino', 'feriado_nino'].some((k) => k in S.esc) ? {} : S.esc;
    }

    function costo(pax, feriado, nino) {
        if (S.tipo === 'por_persona') return nino && S.nino > 0 ? S.nino : S.adulto;
        if (S.tipo === 'por_grupo') return S.grupo / Math.max(1, pax);
        const sec = seccion(feriado, nino && S.tieneNino);
        const k = String(Math.min(20, pax));
        if (sec[k] !== undefined) return parseFloat(sec[k]) || 0;
        const vals = Object.values(sec);
        return vals.length ? parseFloat(vals[vals.length - 1]) || 0 : S.adulto;
    }

    function venta(c) {
        const fee = c * S.comision / 100;
        return c + fee + (S.igv ? fee * 0.18 : 0);
    }

    const ICONOS = { traslado: 'fa-shuttle-van', guia: 'fa-user-tie', boleto: 'fa-ticket-alt', entrada: 'fa-ticket-alt',
        alimentacion: 'fa-utensils', viatico: 'fa-bed', componente: 'fa-hiking', equipo: 'fa-hiking', representante: 'fa-user-check' };

    function celda(texto, clases) {
        const td = document.createElement('td');
        td.className = clases;
        td.textContent = texto;
        return td;
    }

    // "Qué incluye": cada parte de la hoja para el grupo elegido.
    function pintarPartes(ad, ni, fer, cA, cN) {
        const cuerpo = $('inc-filas');
        if (!cuerpo) return;
        const pax = ad + ni;
        const sA = fer ? 'feriado' : 'normal';
        const sN = fer ? 'feriado_nino' : 'nino';
        const verNino = ni > 0 || S.tieneNino;
        document.querySelectorAll('[data-col-nino]').forEach((el) => { el.hidden = !verNino; });

        let totA = 0, totN = 0;
        cuerpo.replaceChildren();
        const filas = [...S.partes].sort((x, y) => x.adicional - y.adicional);
        let tituloAdicional = false;
        for (const p of filas) {
            const a = p.valores[sA][pax - 1];
            const n = p.valores[sN][pax - 1];
            if (!(a > 0) && !(n > 0)) continue;
            if (p.adicional && !tituloAdicional) {
                tituloAdicional = true;
                const tr = document.createElement('tr');
                const td = celda('No incluido en la tarifa (se suma aparte)', 'ps-3 small text-muted fst-italic');
                td.colSpan = 4;
                tr.append(td);
                cuerpo.append(tr);
            }
            const tr = document.createElement('tr');
            const nombre = document.createElement('td');
            nombre.className = 'ps-3';
            const icono = document.createElement('i');
            icono.className = `fas ${ICONOS[p.tipo] || 'fa-circle'} text-primary me-2 opacity-75`;
            icono.style.width = '1rem';
            nombre.append(icono, document.createTextNode(p.nombre));
            tr.append(nombre);
            tr.append(celda(a > 0 ? money(a) : '—', 'text-end font-monospace'));
            if (verNino) {
                const igual = Math.abs((n ?? 0) - (a ?? 0)) < 0.005;
                const td = celda(!(n > 0) ? 'No aplica' : money(n), 'text-end font-monospace tm-matriz__nino' + (igual || !(n > 0) ? ' text-muted' : ' fw-semibold text-info-emphasis'));
                if (!(n > 0)) td.classList.add('small');
                tr.append(td);
            }
            tr.append(celda(money(ad * (a || 0) + ni * (n || 0)), 'text-end pe-3 font-monospace'));
            if (p.adicional) tr.classList.add('text-muted');
            cuerpo.append(tr);
            if (!p.adicional) { totA += a || 0; totN += n || 0; }
        }

        $('inc-tot-adulto').textContent = money(totA);
        $('inc-tot-nino').textContent = money(totN);
        $('inc-tot-grupo').textContent = money(ad * totA + ni * totN);
        $('inc-grupo').textContent = `${ad} ${ad === 1 ? 'adulto' : 'adultos'}` + (ni ? ` + ${ni} ${ni === 1 ? 'niño' : 'niños'}` : '') + ` · ${pax} pax` + (fer ? ' · feriado' : '');

        const difA = Math.abs(totA - cA) > 0.05, difN = ni > 0 && Math.abs(totN - cN) > 0.05;
        $('inc-nota').textContent = difA || difN
            ? `Las partes suman ${money(totA)} por adulto${ni ? ` y ${money(totN)} por niño` : ''}; la tarifa del catálogo es ${money(cA)}${ni ? ` / ${money(cN)}` : ''}. La diferencia viene de la hoja.`
            : 'Costo neto por persona. Las partes suman exactamente la tarifa del catálogo.';
    }

    function actualizar(e) {
        const inAd = $('sim-adultos'), inNi = $('sim-ninos');
        // Máximo 20 pax en total: cada control limita al otro.
        let ad = Math.max(1, Math.min(20, parseInt(inAd.value, 10) || 1));
        let ni = Math.max(0, parseInt(inNi.value, 10) || 0);
        if (ad + ni > 20) {
            if (e && e.target === inNi) ad = 20 - ni; else ni = 20 - ad;
        }
        inAd.value = ad; inNi.value = ni;
        $('sim-adultos-badge').textContent = ad;
        $('sim-ninos-badge').textContent = ni;
        $('sim-total-pax').textContent = ad + ni;
        const fer = $('sim-feriado').checked;
        const pax = ad + ni;

        const cA = costo(pax, fer, false);
        const cN = costo(pax, fer, true);
        const netoGrupo = ad * cA + ni * cN;
        const ventaGrupo = ad * venta(cA) + ni * venta(cN);

        $('res-venta-adulto').textContent = money(venta(cA));
        $('res-costo-adulto').textContent = `Neto ${money(cA)}`;
        $('res-venta-nino').textContent = money(venta(cN));
        $('res-costo-nino').textContent = S.tieneNino ? `Neto ${money(cN)}` : `Neto ${money(cN)} · igual que adulto`;
        $('res-venta-grupo').textContent = money(ventaGrupo);
        $('res-costo-grupo').textContent = `Neto ${money(netoGrupo)} · comisión + IGV ${money(ventaGrupo - netoGrupo)}`;
        $('res-grupo-detalle').textContent = `${ad} ${ad === 1 ? 'adulto' : 'adultos'}` + (ni ? ` + ${ni} ${ni === 1 ? 'niño' : 'niños'}` : '') + ` · ${pax} pax` + (fer ? ' · feriado' : '');

        document.querySelectorAll('[data-fila-pax]').forEach((tr) => tr.classList.toggle('is-actual', Number(tr.dataset.filaPax) === Math.min(20, pax)));
        pintarPartes(ad, ni, fer, cA, cN);
    }

    ['sim-adultos', 'sim-ninos'].forEach((id) => $(id).addEventListener('input', actualizar));
    $('sim-feriado').addEventListener('change', actualizar);
    actualizar();
})();
</script>
@endsection
