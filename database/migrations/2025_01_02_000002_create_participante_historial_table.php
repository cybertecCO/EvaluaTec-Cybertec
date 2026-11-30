<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participante_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->constrained('participantes')->cascadeOnDelete();
            $table->string('campo');
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();
            $table->foreignId('empresa_id_en_momento')->nullable()->constrained('empresas')->nullOnDelete();
            $table->string('origen')->default('manual'); // 'manual' | 'importacion'
            $table->string('created_by')->nullable(); // "Administrador #id" o similar, sin FK dura
            $table->timestamp('created_at')->useCurrent();

            $table->index('participante_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('participante_historial');
    }
};
