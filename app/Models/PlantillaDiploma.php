<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlantillaDiploma extends Model
{
    use HasFactory;

    protected $table = 'plantillas_diploma';

    protected $fillable = [
        'empresa_id',
        'nombre',
        'html_o_config',
        'activa',
    ];

    protected $casts = [
        'html_o_config' => 'array',
        'activa' => 'boolean',
    ];

    public const MODO_HTML = 'html';
    public const MODO_IMAGEN = 'imagen';

    /**
     * Marcadores disponibles para ambos modos de plantilla (HTML libre o
     * imagen con campos posicionados): fuente única de verdad, usada tanto
     * para la ayuda en pantalla como para validar los campos colocados en el
     * editor visual. Ver ServicioCertificados::renderizarHtml() para el
     * significado/origen real de cada uno.
     */
    public const TOKENS = [
        '{{nombre_participante}}' => 'Nombre del participante',
        '{{numero_documento}}' => 'Número de documento',
        '{{evaluacion_nombre}}' => 'Nombre de la evaluación',
        '{{capacitacion_linea}}' => 'Línea de capacitación (en blanco si no aplica)',
        '{{empresa_nombre}}' => 'Nombre de la empresa',
        '{{porcentaje}}' => 'Porcentaje obtenido',
        '{{fecha}}' => 'Fecha',
        '{{codigo_unico}}' => 'Código único',
        '{{url_verificacion}}' => 'URL de verificación',
        self::TOKEN_QR => 'Código QR de verificación',
    ];

    /**
     * No es texto: se dibuja como un código QR real (único por diploma) que
     * lleva a su página de verificación. Su "tamaño" es el lado en px.
     */
    public const TOKEN_QR = '{{qr_verificacion}}';

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function esGlobal(): bool
    {
        return $this->empresa_id === null;
    }

    public function orientacion(): string
    {
        return $this->html_o_config['orientacion'] ?? 'landscape';
    }

    public function html(): string
    {
        return $this->html_o_config['html'] ?? '';
    }

    public function modo(): string
    {
        return $this->html_o_config['modo'] ?? self::MODO_HTML;
    }

    public function esImagen(): bool
    {
        return $this->modo() === self::MODO_IMAGEN;
    }

    public function imagenFondoPath(): ?string
    {
        return $this->html_o_config['imagen_fondo_path'] ?? null;
    }

    /**
     * [ancho, alto] de la hoja en px: la forma de la imagen de fondo (ver
     * ServicioRenderizadorPlantilla::dimensionesParaImagen). Las plantillas
     * guardadas antes de esto usan carta según su orientación.
     *
     * @return array{0: int, 1: int}
     */
    public function dimensiones(): array
    {
        $ancho = (int) ($this->html_o_config['ancho'] ?? 0);
        $alto = (int) ($this->html_o_config['alto'] ?? 0);

        if ($ancho > 0 && $alto > 0) {
            return [$ancho, $alto];
        }

        return $this->orientacion() === 'portrait' ? [816, 1056] : [1056, 816];
    }

    /**
     * @return array<int, array{token: string, top: float, left: float, tamano: int, color: string, negrita: bool, alineacion: string}>
     */
    public function campos(): array
    {
        return $this->html_o_config['campos'] ?? [];
    }
}
