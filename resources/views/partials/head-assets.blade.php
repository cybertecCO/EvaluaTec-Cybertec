<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

{{-- Tailwind vía CDN mientras se define el pipeline de build (Fase 9).
     Antes de producción: compilar Tailwind localmente con Vite y subir
     los assets ya construidos (ver docs/ARQUITECTURA.md, sección 5). --}}
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Inter', 'ui-sans-serif', 'system-ui'],
                    display: ['Poppins', 'ui-sans-serif', 'system-ui'],
                },
                colors: {
                    'cybertec-navy': '#181D5E',
                    'cybertec-blue': '#1B92D0',
                    'cybertec-graphite': '#1C1F26',
                    'cybertec-amber': '#F5A623',
                    'cybertec-acento': '#0F766E',
                    'cybertec-acento-claro': '#14B8A6',
                },
            },
        },
    };
</script>

<style>
    body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }

    /* Corrección global: los inputs no tenían borde ni relleno visibles
       (border-*-300 sin la utilidad `border` no dibuja ningún borde), lo
       que hacía que el campo y el cursor de texto fueran imperceptibles. */
    input:not([type="checkbox"]):not([type="radio"]):not([type="color"]):not([type="range"]),
    select,
    textarea {
        border-width: 1px;
        border-style: solid;
        border-color: #d1d5db;
        border-radius: 0.5rem;
        padding: 0.55rem 0.75rem;
        background-color: #ffffff;
        color: #111827;
        caret-color: #181D5E;
        line-height: 1.4;
    }

    input:disabled, select:disabled, textarea:disabled {
        background-color: #f3f4f6;
        color: #6b7280;
    }

    input:focus, select:focus, textarea:focus {
        outline: none;
        border-color: #1B92D0;
        box-shadow: 0 0 0 3px rgba(27, 146, 208, 0.18);
    }

    input[type="checkbox"], input[type="radio"] {
        accent-color: #181D5E;
    }

    ::selection { background-color: #1B92D0; color: #ffffff; }
</style>
