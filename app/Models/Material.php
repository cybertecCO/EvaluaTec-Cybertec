<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    use HasFactory;

    protected $table = 'materiales';

    protected $fillable = [
        'capacitacion_id',
        'titulo',
        'tipo',
        'archivo_path',
        'nombre_original',
        'extension',
        'tamano_bytes',
        'obligatorio',
        'orden',
    ];

    protected $casts = [
        'obligatorio' => 'boolean',
    ];

    public const TIPO_DOCUMENTO = 'documento';
    public const TIPO_DIAPOSITIVA = 'diapositiva';
    public const TIPO_FOTO = 'foto';

    public const TIPOS = [
        self::TIPO_DOCUMENTO,
        self::TIPO_DIAPOSITIVA,
        self::TIPO_FOTO,
    ];

    /**
     * Extensión → tipo, para clasificar automáticamente el archivo subido
     * sin pedirle al administrador que elija una categoría a mano. Los
     * documentos solo admiten PDF (no Word/RTF/TXT): así se ve siempre en
     * la ventana de vista previa sin depender de ninguna conversión.
     */
    private const EXTENSIONES_POR_TIPO = [
        'pdf' => self::TIPO_DOCUMENTO,
        'ppt' => self::TIPO_DIAPOSITIVA,
        'pptx' => self::TIPO_DIAPOSITIVA,
        'jpg' => self::TIPO_FOTO,
        'jpeg' => self::TIPO_FOTO,
        'png' => self::TIPO_FOTO,
        'gif' => self::TIPO_FOTO,
        'bmp' => self::TIPO_FOTO,
    ];

    public static function extensionesAceptadas(): array
    {
        return array_keys(self::EXTENSIONES_POR_TIPO);
    }

    public static function tipoParaExtension(string $extension): string
    {
        return self::EXTENSIONES_POR_TIPO[strtolower($extension)] ?? self::TIPO_DOCUMENTO;
    }

    public function capacitacion(): BelongsTo
    {
        return $this->belongsTo(Capacitacion::class);
    }

    /**
     * Si se puede mostrar el contenido real en la ventana de vista previa
     * (imagen o PDF) o si solo queda ofrecer la descarga: PowerPoint no
     * tiene un visor nativo en el navegador sin depender de un servicio
     * externo (Office/Google), lo que expondría el archivo por una URL
     * pública — esta app nunca sirve archivos así.
     */
    public function esPrevisualizableEnNavegador(): bool
    {
        return $this->tipo === self::TIPO_FOTO || $this->extension === 'pdf';
    }

    public function tamanoLegible(): string
    {
        $bytes = $this->tamano_bytes;

        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 1).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024).' KB';
        }

        return $bytes.' B';
    }
}
