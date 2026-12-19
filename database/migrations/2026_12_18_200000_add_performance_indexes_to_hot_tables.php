<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        $indexes = [
            // Eliminan escaneos secuenciales sobre 112k+ filas en Dashboard, Analítica y Reportes
            ['notas_bimestrales', 'idx_notas_est_bim_curso', ['estudiante_id', 'bimestre_id', 'curso_id']],
            ['notas_bimestrales', 'idx_notas_bim_curso_est', ['bimestre_id', 'curso_id', 'estudiante_id']],
            ['notas_bimestrales', 'idx_notas_comp_bim', ['competencia_id', 'bimestre_id']],

            // Consultas de Admisión y Entrevistas en paralelo
            ['entrevistas_admision', 'idx_entrevistas_ano_est_conf', ['ano_lectivo_postula', 'estado_entrevista', 'estado', 'resultado_conformidad']],
            ['entrevistas_admision', 'idx_entrevistas_docente_ano', ['docente_entrevistador_id', 'ano_lectivo_postula']],
            ['entrevistas_admision', 'idx_entrevistas_estudiante_id', ['estudiante_id']],
            ['entrevistas_admision', 'idx_entrevistas_matricula_id', ['matricula_id']],

            // Relaciones frecuentes en estudiantes, apoderados, matrículas y docentes
            ['apoderados', 'idx_apoderados_est_dni_apod', ['estudiante_dni', 'es_apoderado']],
            ['matriculas', 'idx_matriculas_gs_estado', ['grado_seccion_id', 'estado']],
            ['matriculas', 'idx_matriculas_ano_estado', ['ano_lectivo_id', 'estado']],
            ['docentes', 'idx_docentes_user_id', ['user_id']],
            ['docentes', 'idx_docentes_entrevistador', ['es_entrevistador']],
            ['estudiantes', 'idx_estudiantes_estado', ['estado']],
        ];

        foreach ($indexes as [$table, $name, $cols]) {
            $colsSql = implode(', ', array_map(fn ($c) => "\"{$c}\"", $cols));
            if ($driver === 'pgsql' || $driver === 'sqlite') {
                DB::statement("CREATE INDEX IF NOT EXISTS \"{$name}\" ON \"{$table}\" ({$colsSql})");
            } else {
                try {
                    DB::statement("CREATE INDEX `{$name}` ON `{$table}` (" . implode(', ', array_map(fn ($c) => "`{$c}`", $cols)) . ")");
                } catch (\Throwable $e) {
                    // Ignorar si ya existe
                }
            }
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        $names = [
            ['notas_bimestrales', 'idx_notas_est_bim_curso'],
            ['notas_bimestrales', 'idx_notas_bim_curso_est'],
            ['notas_bimestrales', 'idx_notas_comp_bim'],
            ['entrevistas_admision', 'idx_entrevistas_ano_est_conf'],
            ['entrevistas_admision', 'idx_entrevistas_docente_ano'],
            ['entrevistas_admision', 'idx_entrevistas_estudiante_id'],
            ['entrevistas_admision', 'idx_entrevistas_matricula_id'],
            ['apoderados', 'idx_apoderados_est_dni_apod'],
            ['matriculas', 'idx_matriculas_gs_estado'],
            ['matriculas', 'idx_matriculas_ano_estado'],
            ['docentes', 'idx_docentes_user_id'],
            ['docentes', 'idx_docentes_entrevistador'],
            ['estudiantes', 'idx_estudiantes_estado'],
        ];

        foreach ($names as [$table, $name]) {
            if ($driver === 'pgsql' || $driver === 'sqlite') {
                DB::statement("DROP INDEX IF EXISTS \"{$name}\"");
            } else {
                try {
                    DB::statement("DROP INDEX `{$name}` ON `{$table}`");
                } catch (\Throwable $e) {
                    // Ignorar si no existe
                }
            }
        }
    }
};
