@extends('layouts.app')
@section('titulo', 'Editar servicio del tarifario: ' . $servicio->codigo)

@php
    $esEscala = $servicio->tipo_calculo === 'escala_pax';
    $secciones = \App\Models\TarifarioServicio::SECCIONES_ESCALA;
    $notaSeccion = [
        'normal'       => 'Tarifa regular por pasajero.',
        'nino'         => 'Vacío: el niño paga como adulto.',
        'feriado'      => 'Vacío: en feriado se cobra la regular.',
        'feriado_nino' => 'Vacío: se usa la de adulto feriado.',
    ];
    $valorEscala = fn (string $sec, int $pax) => old("escala.$sec.$pax", $servicio->escala($sec)[(string) $pax] ?? null);
@endphp

@section('contenido')
<div class="container-fluid px-3 px-md-4 py-3" style="max-width: {{ $esEscala ? '1100px' : '900px' }};">

    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">Inicio</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tarifario-maestro.index') }}" class="text-decoration-none">Tarifario</a></li>
            <li class="breadcrumb-item"><a href="{{ route('tarifario-maestro.show', $servicio) }}" class="text-decoration-none">{{ $servicio->codigo }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">Editar</li>
        </ol>
    </nav>

    <form method="POST" action="{{ route('tarifario-maestro.update', $servicio) }}" data-tm-form>
        @csrf
        @method('PUT')

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <span class="badge bg-dark font-monospace mb-1">{{ $servicio->codigo }}</span>
                <h1 class="h4 fw-bold mb-0">Editar servicio del tarifario</h1>
                <small class="text-muted">{{ $servicio->categoria_nombre }} · {{ \App\Models\TarifarioServicio::TIPOS_CALCULO[$servicio->tipo_calculo] ?? $servicio->tipo_calculo }}</small>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('tarifario-maestro.show', $servicio) }}" class="btn btn-outline-secondary btn-sm">Cancelar</a>
                <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold"><i class="fas fa-save me-1"></i> Guardar cambios</button>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger py-2 mb-3">
                <ul class="mb-0 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Datos generales --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3 p-md-4">
                <h2 class="h6 fw-bold mb-3"><i class="fas fa-info-circle text-primary me-2"></i>Datos del servicio</h2>
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-semibold" for="tm-nombre">Nombre del servicio / experiencia <span class="text-danger">*</span></label>
                        <input type="text" id="tm-nombre" name="nombre" class="form-control" value="{{ old('nombre', $servicio->nombre) }}" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="tm-categoria">Categoría <span class="text-danger">*</span></label>
                        <select id="tm-categoria" name="categoria" class="form-select" required>
                            @foreach ($categorias ?? \App\Models\TarifarioCategoria::mapa() as $slug => $nom)
                                <option value="{{ $slug }}" @selected(old('categoria', $servicio->categoria) === $slug)>{{ $nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-semibold" for="tm-lugares">Lugares de visita / atractivos</label>
                        <input type="text" id="tm-lugares" name="lugares_visita" class="form-control" value="{{ old('lugares_visita', $servicio->lugares_visita) }}" placeholder="Ej. Awana Kancha, Pisac y Ollantaytambo">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold" for="tm-duracion">Duración estimada (horas)</label>
                        <input type="number" id="tm-duracion" step="0.5" min="0" name="duracion_horas" class="form-control" value="{{ old('duracion_horas', $servicio->duracion_horas) }}" placeholder="8">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold" for="tm-descripcion">Descripción y notas operativas</label>
                        <textarea id="tm-descripcion" name="descripcion" rows="3" class="form-control">{{ old('descripcion', $servicio->descripcion) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Comisión --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3 p-md-4">
                <h2 class="h6 fw-bold mb-3"><i class="fas fa-percent text-primary me-2"></i>Comisión de agencia</h2>
                <div class="row g-3 align-items-center">
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold" for="tm-comision">Porcentaje de comisión <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" id="tm-comision" step="0.01" min="0" max="100" name="comision_pct" class="form-control" value="{{ old('comision_pct', $servicio->comision_pct) }}" required data-tm-comision>
                            <span class="input-group-text">%</span>
                        </div>
                        <small class="text-muted" style="font-size: 0.72rem;">11% por defecto en Aracari (13% en algunas rutas). Las propinas van con 0%.</small>
                    </div>
                    <div class="col-12 col-md-7">
                        <input type="hidden" name="aplica_igv_comision" value="0">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="aplica_igv_comision" value="1" id="aplica_igv_comision" data-tm-igv
                                   @checked(old('aplica_igv_comision', $servicio->aplica_igv_comision))>
                            <label class="form-check-label small fw-semibold" for="aplica_igv_comision">Aplicar IGV (18%) sobre la comisión</label>
                            <small class="text-muted d-block" style="font-size: 0.72rem;">Venta = costo neto + comisión + 18% de la comisión.</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tarifas --}}
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3 p-md-4">
                @if ($esEscala)
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h2 class="h6 fw-bold mb-1"><i class="fas fa-table text-primary me-2"></i>Tabla de tarifas de 1 a 20 pasajeros</h2>
                            <p class="small text-muted mb-0">
                                Costo neto <strong>por pasajero</strong> en USD según el tamaño del grupo, igual que en las hojas del Excel
                                (XP / XP NIÑOS, MAPI / MAPI NIÑOS…). Debajo de cada número se ve el precio de venta con la comisión.
                            </p>
                        </div>
                    </div>

                    @if (is_array($servicio->desglose) && $servicio->desglose !== [])
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="fas fa-info-circle me-1"></i>
                            Este servicio también guarda sus partes de la hoja (transporte, guía, entradas…), que se proponen al agregarlo a un programa.
                            Si cambias esta tabla, revisa esas partes en el programa: siguen saliendo con los montos de la hoja.
                        </div>
                    @endif

                    <div class="table-responsive tm-escala border rounded-3">
                        <table class="table table-sm align-middle mb-0 text-center">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="text-start ps-3" style="width: 80px;">Pax</th>
                                    @foreach ($secciones as $sec => $etiqueta)
                                        <th scope="col" class="tm-escala__col tm-escala__col--{{ $sec }}">
                                            <div class="fw-bold">{{ $etiqueta }}</div>
                                            <div class="fw-normal text-muted" style="font-size: 0.7rem;">{{ $notaSeccion[$sec] }}</div>
                                            <div class="d-flex justify-content-center gap-1 mt-1">
                                                @if ($sec !== 'normal')
                                                    @php $origen = $sec === 'feriado_nino' ? 'feriado' : 'normal'; @endphp
                                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;"
                                                            data-tm-copiar="{{ $sec }}" data-tm-desde="{{ $origen }}"
                                                            title="Copiar los valores de {{ $secciones[$origen] }} para empezar a editar">
                                                        <i class="far fa-copy"></i> Copiar de {{ mb_strtolower($secciones[$origen]) }}
                                                    </button>
                                                    <span class="text-muted">·</span>
                                                @endif
                                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-danger" style="font-size: 0.72rem;"
                                                        data-tm-vaciar="{{ $sec }}" title="Vaciar esta columna">
                                                    <i class="fas fa-eraser"></i> Vaciar
                                                </button>
                                            </div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @for ($p = 1; $p <= 20; $p++)
                                    <tr>
                                        <th scope="row" class="text-start ps-3 font-monospace fw-semibold">{{ $p }}</th>
                                        @foreach ($secciones as $sec => $etiqueta)
                                            <td class="tm-escala__col tm-escala__col--{{ $sec }}">
                                                <div class="input-group input-group-sm mx-auto" style="max-width: 150px;">
                                                    <span class="input-group-text px-2">$</span>
                                                    <input type="number" step="0.01" min="0" inputmode="decimal"
                                                           class="form-control font-monospace text-end @error("escala.$sec.$p") is-invalid @enderror"
                                                           name="escala[{{ $sec }}][{{ $p }}]" value="{{ $valorEscala($sec, $p) }}"
                                                           aria-label="{{ $etiqueta }}, {{ $p }} pax"
                                                           data-tm-celda data-sec="{{ $sec }}" data-pax="{{ $p }}">
                                                </div>
                                                <small class="text-muted font-monospace d-block" style="font-size: 0.68rem;" data-tm-venta></small>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                    <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">
                        Si para un tamaño de grupo no hay precio, se usa el del grupo más grande que sí tenga.
                    </small>
                @elseif ($servicio->tipo_calculo === 'por_persona')
                    <h2 class="h6 fw-bold mb-3"><i class="fas fa-user text-primary me-2"></i>Tarifa por persona</h2>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold" for="tm-adulto">Tarifa adulto (USD)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" id="tm-adulto" step="0.01" min="0" name="precio_adulto" class="form-control" value="{{ old('precio_adulto', $servicio->precio_adulto) }}">
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold" for="tm-nino">Tarifa niño / estudiante (USD)</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" id="tm-nino" step="0.01" min="0" name="precio_nino" class="form-control" value="{{ old('precio_nino', $servicio->precio_nino) }}">
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Vacío: el niño paga como adulto.</small>
                        </div>
                    </div>
                @else
                    <h2 class="h6 fw-bold mb-3"><i class="fas fa-users text-primary me-2"></i>Tarifa por grupo</h2>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold" for="tm-grupo">Costo total del grupo (USD) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number" id="tm-grupo" step="0.01" min="0" name="costo_grupo" class="form-control" value="{{ old('costo_grupo', $servicio->costo_grupo) }}" required>
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Se reparte entre todos los pasajeros (adultos y niños por igual).</small>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('tarifario-maestro.show', $servicio) }}" class="btn btn-outline-secondary btn-sm">Cancelar</a>
            <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold"><i class="fas fa-save me-1"></i> Guardar cambios</button>
        </div>
    </form>
</div>

@if ($esEscala)
<style>
    .tm-escala { max-height: 70vh; overflow: auto; }
    .tm-escala thead th { position: sticky; top: 0; z-index: 2; }
    .tm-escala__col { min-width: 150px; }
    .tm-escala__col--nino, .tm-escala__col--feriado_nino { background-color: rgba(var(--bs-info-rgb), 0.06); }
    .tm-escala__col--feriado, .tm-escala__col--feriado_nino { border-left: 2px solid var(--bs-border-color); }
</style>
<script>
(function () {
    const form = document.querySelector('[data-tm-form]');
    if (!form) return;
    const celdas = (sec) => form.querySelectorAll(`[data-tm-celda][data-sec="${sec}"]`);
    const comision = form.querySelector('[data-tm-comision]');
    const igv = form.querySelector('[data-tm-igv]');

    function venta(costo) {
        const pct = (parseFloat(comision?.value) || 0) / 100;
        const fee = costo * pct;
        return costo + fee + (igv?.checked ? fee * 0.18 : 0);
    }

    function pintar(input) {
        const out = input.closest('td').querySelector('[data-tm-venta]');
        const v = parseFloat(input.value);
        // Sin comisión la venta es igual al neto: no se repite el número.
        const sinComision = !(parseFloat(comision?.value) > 0);
        out.textContent = isNaN(v) || sinComision ? '' : `venta $${venta(v).toFixed(2)}`;
    }

    const todas = () => form.querySelectorAll('[data-tm-celda]').forEach(pintar);

    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-tm-celda]')) pintar(e.target);
        if (e.target === comision) todas();
    });
    igv?.addEventListener('change', todas);

    form.querySelectorAll('[data-tm-copiar]').forEach((btn) => btn.addEventListener('click', () => {
        const destino = celdas(btn.dataset.tmCopiar);
        const origen = celdas(btn.dataset.tmDesde);
        destino.forEach((input, i) => { input.value = origen[i]?.value ?? ''; pintar(input); });
    }));

    form.querySelectorAll('[data-tm-vaciar]').forEach((btn) => btn.addEventListener('click', () => {
        celdas(btn.dataset.tmVaciar).forEach((input) => { input.value = ''; pintar(input); });
    }));

    todas();
})();
</script>
@endif
@endsection
