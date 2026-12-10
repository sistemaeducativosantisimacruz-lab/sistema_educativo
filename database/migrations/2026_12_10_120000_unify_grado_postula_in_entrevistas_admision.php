<?php

use App\Models\EntrevistaAdmision;
use App\Services\EntrevistaImportService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unifica los nombres históricos de grado_postula (ej. "1° Primaria" / "1ero Primaria" -> "1ro Primaria")
     * según el catálogo oficial de la tabla grados.
     */
    public function up(): void
    {
        if (!Schema::hasTable('entrevistas_admision') || !Schema::hasTable('grados')) {
            return;
        }

        EntrevistaAdmision::select('id', 'nivel', 'grado_postula')
            ->orderBy('id')
            ->chunkById(200, function ($lote) {
                foreach ($lote as $ent) {
                    $canonico = EntrevistaImportService::normalizarGradoPostula($ent->grado_postula, $ent->nivel);
                    if ($canonico !== '' && $canonico !== $ent->grado_postula) {
                        EntrevistaAdmision::where('id', $ent->id)->update([
                            'grado_postula' => $canonico,
                        ]);
                    }
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Normalización idempotente de texto; no requiere reversión destructiva.
    }
};
