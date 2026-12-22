<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TarifarioServicio extends Model
{
    protected $table = 'tarifario_servicios';

    public const CATEGORIAS = [
        'traslado'     => 'Traslados',
        'tour'         => 'Tours y Experiencias',
        'trek'         => 'Treks y Caminatas',
        'boleto'       => 'Boletos y Entradas Oficiales',
        'alimentacion' => 'Almuerzos y Picnics',
        'viatico'      => 'Viáticos Guía / Conductor',
        'propina'      => 'Cuadro de Propinas',
        'componente'   => 'Componentes y Logística',
        'otro'         => 'Otros Servicios',
    ];

    public const TIPOS_CALCULO = [
        'escala_pax'  => 'Escalonado según cantidad de pasajeros (1 a 20)',
        'por_persona' => 'Fijo por persona (Adulto / Niño)',
        'por_grupo'   => 'Fijo por grupo (se prorratea entre pasajeros)',
    ];

    /** Secciones de una escala de 1 a 20 pax, en el orden en que se muestran y editan. */
    public const SECCIONES_ESCALA = [
        'normal'       => 'Adulto',
        'nino'         => 'Niño',
        'feriado'      => 'Adulto · feriado',
        'feriado_nino' => 'Niño · feriado',
    ];

    protected $fillable = [
        'codigo',
        'categoria',
        'nombre',
        'descripcion',
        'lugares_visita',
        'duracion_horas',
        'tipo_calculo',
        'precio_adulto',
        'precio_nino',
        'costo_grupo',
        'comision_pct',
        'aplica_igv_comision',
        'moneda',
        'precios_escalonados',
        'desglose',
        'notas',
        'activo',
    ];

    protected $casts = [
        'duracion_horas'      => 'decimal:1',
        'precio_adulto'       => 'decimal:2',
        'precio_nino'         => 'decimal:2',
        'costo_grupo'         => 'decimal:2',
        'comision_pct'        => 'decimal:2',
        'aplica_igv_comision' => 'boolean',
        'precios_escalonados' => 'array',
        'desglose'            => 'array',
        'activo'              => 'boolean',
    ];

    public function scopeActivo(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeCategoria(Builder $query, string $categoria): Builder
    {
        return $query->where('categoria', $categoria);
    }

    /**
     * Calcula el costo neto unitario (por persona) para un grupo de N pasajeros.
     */
    public function calcularCosto(int $pax = 1, bool $esFeriado = false, ?string $tipoPax = 'adulto'): float
    {
        $pax = max(1, $pax);

        if ($this->tipo_calculo === 'por_persona') {
            if ($tipoPax === 'nino' && $this->precio_nino !== null) {
                return (float) $this->precio_nino;
            }
            return (float) ($this->precio_adulto ?? 0.0);
        }

        if ($this->tipo_calculo === 'por_grupo') {
            return round(((float) ($this->costo_grupo ?? 0.0)) / $pax, 2);
        }

        // Tipo: escala_pax (1 a 20 pasajeros)
        $tabla = $this->precios_escalonados;
        if (! is_array($tabla)) {
            return (float) ($this->precio_adulto ?? 0.0);
        }

        $seccion = self::seccionParaCotizar($tabla, $esFeriado, $tipoPax === 'nino');

        $paxKey = (string) min(20, $pax);

        if (isset($seccion[$paxKey])) {
            return (float) $seccion[$paxKey];
        }

        // Fallback a la clave más cercana o última
        if (! empty($seccion)) {
            $valores = array_values($seccion);
            return (float) end($valores);
        }

        return (float) ($this->precio_adulto ?? 0.0);
    }

    /**
     * Costo neto por pasajero para un grupo mixto: los precios fijos por persona se ponderan entre adultos y niños;
     * los escalonados y grupales se calculan con el total de pasajeros (como en la búsqueda del modal).
     */
    public function costoPorPax(int $adultos, int $ninos = 0, bool $esFeriado = false): float
    {
        $adultos = max(1, $adultos);
        $ninos = max(0, $ninos);
        $pax = $adultos + $ninos;

        if ($ninos > 0 && $this->tieneTarifaNino()) {
            ['adulto' => $adulto, 'nino' => $nino] = $this->costosPorTipo($adultos, $ninos, $esFeriado);

            return round((($adultos * $adulto) + ($ninos * $nino)) / $pax, 2);
        }

        return round($this->calcularCosto($pax, $esFeriado), 2);
    }

    /**
     * Costo neto de un adulto y de un niño dentro de un grupo de adultos + niños. En las escalas el tamaño del grupo
     * (transporte y guía repartidos) es el total de pasajeros; lo que cambia para el niño es su fila de la hoja "NIÑOS".
     *
     * @return array{adulto: float, nino: float}
     */
    public function costosPorTipo(int $adultos, int $ninos = 0, bool $esFeriado = false): array
    {
        $pax = max(1, $adultos) + max(0, $ninos);
        $adulto = $this->calcularCosto($pax, $esFeriado, 'adulto');

        return [
            'adulto' => round($adulto, 2),
            'nino' => round($this->tieneTarifaNino() ? $this->calcularCosto($pax, $esFeriado, 'nino') : $adulto, 2),
        ];
    }

    /**
     * Tiene un precio distinto para niños: tarifa CHD diferente a la de adulto en los fijos por persona, o escala
     * "niño" en los escalonados. Un CHD igual al adulto (p. ej. almuerzos) no cuenta como tarifa de niño.
     */
    public function tieneTarifaNino(): bool
    {
        if ($this->tipo_calculo === 'por_persona') {
            return (float) $this->precio_nino > 0 && abs((float) $this->precio_nino - (float) $this->precio_adulto) >= 0.005;
        }

        if ($this->tipo_calculo === 'escala_pax') {
            $tabla = $this->precios_escalonados;

            return is_array($tabla) && (! empty($tabla['nino']) || ! empty($tabla['feriado_nino']));
        }

        return false;
    }

    /** Escala guardada de una sección (normal, feriado, nino, feriado_nino), sin aplicar respaldos. */
    public function escala(string $seccion): array
    {
        $tabla = $this->precios_escalonados;

        return is_array($tabla) && is_array($tabla[$seccion] ?? null) ? $tabla[$seccion] : [];
    }

    /**
     * Escala de una parte del desglose (transporte, guía, entradas…) según feriado y tipo de pasajero. Una parte sin
     * la escala pedida usa la de adulto; una que solo tiene "feriado" (suplemento del guía) no existe en días normales.
     */
    public static function escalaDeParte(array $parte, bool $feriado, bool $nino): ?array
    {
        $e = fn (string $k) => is_array($parte[$k] ?? null) ? $parte[$k] : null;

        return match (true) {
            $nino && $feriado => $e('feriado_nino') ?? $e('feriado') ?? $e('nino') ?? $e('normal'),
            $nino => $e('nino') ?? $e('normal'),
            $feriado => $e('feriado') ?? $e('normal'),
            default => $e('normal'),
        };
    }

    /** Valor de una escala para N pax: null si la parte no aplica a ese tamaño de grupo; sobre la última, la última. */
    public static function valorEnEscala(?array $escala, int $pax): ?float
    {
        if (! $escala) {
            return null;
        }
        $claves = array_map('intval', array_keys($escala));
        if ($pax < min($claves)) {
            return null;
        }
        $clave = isset($escala[(string) $pax]) ? (string) $pax : (string) max(array_filter($claves, fn ($k) => $k <= $pax));

        return round((float) $escala[$clave], 2);
    }

    /**
     * Partes del servicio con su costo por pasajero de 1 a 20 pax para adulto, niño, feriado y niño feriado,
     * para mostrar "qué incluye". Las partes que toman el precio de otro código (p. ej. propinas) lo calculan con él.
     *
     * @return list<array{tipo: string, nombre: string, adicional: bool, valores: array<string, list<?float>>}>
     */
    public function partesParaVista(): array
    {
        if (! is_array($this->desglose) || $this->desglose === []) {
            return [];
        }

        $codigos = collect($this->desglose)->pluck('codigo')->filter()->unique();
        $catalogo = $codigos->isEmpty() ? collect() : self::query()->whereIn('codigo', $codigos)->get()->keyBy('codigo');
        $secciones = ['normal' => [false, false], 'nino' => [false, true], 'feriado' => [true, false], 'feriado_nino' => [true, true]];
        $partes = [];

        foreach ($this->desglose as $d) {
            $valores = [];
            foreach ($secciones as $sec => [$feriado, $nino]) {
                $fila = [];
                for ($p = 1; $p <= 20; $p++) {
                    if (! empty($d['codigo'])) {
                        $item = $catalogo->get($d['codigo']);
                        $fila[] = $item ? round($item->calcularCosto($p, $feriado, $nino ? 'nino' : 'adulto') * (int) ($d['cantidad'] ?? 1), 2) : null;
                    } else {
                        $fila[] = self::valorEnEscala(self::escalaDeParte($d, $feriado, $nino), $p);
                    }
                }
                $valores[$sec] = $fila;
            }

            $partes[] = [
                'tipo' => (string) ($d['tipo'] ?? 'otro'),
                'nombre' => (string) ($d['nombre'] ?? 'Parte'),
                'adicional' => ! empty($d['adicional']),
                'valores' => $valores,
            ];
        }

        return $partes;
    }

    /** Precio de venta (neto + comisión + IGV de la comisión) a partir de un costo neto. */
    public function venta(float $costoNeto): float
    {
        $comision = $costoNeto * ((float) ($this->comision_pct ?? 0) / 100);
        $igv = $this->aplica_igv_comision ? $comision * 0.18 : 0.0;

        return round($costoNeto + $comision + $igv, 2);
    }

    /**
     * Sección de la escala que se usa al cotizar. Si falta la del niño se cobra como adulto, y en feriado sin
     * escala "niño feriado" se usa la de adulto feriado: nunca se cotiza por debajo de lo que pide la hoja.
     */
    private static function seccionParaCotizar(array $tabla, bool $feriado, bool $nino): array
    {
        $orden = match (true) {
            $nino && $feriado => ['feriado_nino', 'feriado', 'nino', 'normal'],
            $nino => ['nino', 'normal'],
            $feriado => ['feriado', 'normal'],
            default => ['normal'],
        };

        foreach ($orden as $clave) {
            if (! empty($tabla[$clave]) && is_array($tabla[$clave])) {
                return $tabla[$clave];
            }
        }

        // Escalas antiguas sin secciones: la tabla es directamente {'1': costo, '2': …}.
        return array_intersect_key($tabla, self::SECCIONES_ESCALA) ? [] : $tabla;
    }

    /**
     * Devuelve el desglose financiero completo: Costo Neto, Comisión Agencia e IGV al Fee.
     */
    public function calcularFinanciero(int $pax = 1, bool $esFeriado = false, ?string $tipoPax = 'adulto'): array
    {
        $costoNeto = $this->calcularCosto($pax, $esFeriado, $tipoPax);
        $comisionPct = (float) ($this->comision_pct ?? 0.0);
        $comisionMonto = $comisionPct > 0 ? ($costoNeto * ($comisionPct / 100)) : 0.0;
        $igvMonto = ($this->aplica_igv_comision && $comisionMonto > 0) ? ($comisionMonto * 0.18) : 0.0;
        $totalVenta = $costoNeto + $comisionMonto + $igvMonto;

        return [
            'codigo'              => $this->codigo,
            'nombre'              => $this->nombre,
            'categoria'           => $this->categoria,
            'moneda'              => $this->moneda,
            'pax'                 => $pax,
            'es_feriado'          => $esFeriado,
            'tipo_pax'            => $tipoPax,
            'costo_neto'          => round($costoNeto, 2),
            'costo_unitario'      => round($costoNeto, 2),
            'comision_pct'        => $comisionPct,
            'comision_monto'      => round($comisionMonto, 2),
            'igv_monto'           => round($igvMonto, 2),
            'total_venta'         => round($totalVenta, 2),
            'precio_venta_pax'    => round($totalVenta, 2),
            'precio_venta_grupo'  => round($totalVenta * $pax, 2),
            'aplica_igv_comision' => $this->aplica_igv_comision,
        ];
    }

    public function categoriaRelacion()
    {
        return $this->belongsTo(TarifarioCategoria::class, 'categoria', 'slug');
    }

    public function getCategoriaNombreAttribute(): string
    {
        return TarifarioCategoria::mapa()[$this->categoria]
            ?? self::CATEGORIAS[$this->categoria]
            ?? ucfirst($this->categoria);
    }

    public function getCategoriaEtiquetaAttribute(): string
    {
        return $this->categoria_nombre;
    }
}
