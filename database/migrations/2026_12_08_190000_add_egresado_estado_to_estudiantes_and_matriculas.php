<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Agrega el estado 'egresado' (y asegura 'matriculado' en estudiantes)
     * para diferenciar egresados de 5to de Secundaria de estudiantes retirados.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE estudiantes MODIFY COLUMN estado ENUM('activo', 'matriculado', 'retirado', 'egresado') NOT NULL DEFAULT 'activo'");
            DB::statement("ALTER TABLE matriculas MODIFY COLUMN estado ENUM('matriculado', 'promovido', 'retirado', 'egresado') NOT NULL DEFAULT 'matriculado'");
            DB::statement("ALTER TABLE movimiento_matriculas MODIFY COLUMN tipo_movimiento ENUM('retiro', 'reincorporacion', 'cambio_seccion', 'egreso') NOT NULL");
        } elseif ($driver === 'pgsql') {
            DB::statement("ALTER TABLE estudiantes DROP CONSTRAINT IF EXISTS estudiantes_estado_check");
            DB::statement("ALTER TABLE estudiantes ADD CONSTRAINT estudiantes_estado_check CHECK (estado::text = ANY (ARRAY['activo'::character varying, 'matriculado'::character varying, 'retirado'::character varying, 'egresado'::character varying]::text[]))");

            DB::statement("ALTER TABLE matriculas DROP CONSTRAINT IF EXISTS matriculas_estado_check");
            DB::statement("ALTER TABLE matriculas ADD CONSTRAINT matriculas_estado_check CHECK (estado::text = ANY (ARRAY['matriculado'::character varying, 'promovido'::character varying, 'retirado'::character varying, 'egresado'::character varying]::text[]))");

            DB::statement("ALTER TABLE movimiento_matriculas DROP CONSTRAINT IF EXISTS movimiento_matriculas_tipo_movimiento_check");
            DB::statement("ALTER TABLE movimiento_matriculas ADD CONSTRAINT movimiento_matriculas_tipo_movimiento_check CHECK (tipo_movimiento::text = ANY (ARRAY['retiro'::character varying, 'reincorporacion'::character varying, 'cambio_seccion'::character varying, 'egreso'::character varying]::text[]))");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE estudiantes MODIFY COLUMN estado ENUM('activo', 'retirado') NOT NULL DEFAULT 'activo'");
            DB::statement("ALTER TABLE matriculas MODIFY COLUMN estado ENUM('matriculado', 'promovido', 'retirado') NOT NULL DEFAULT 'matriculado'");
            DB::statement("ALTER TABLE movimiento_matriculas MODIFY COLUMN tipo_movimiento ENUM('retiro', 'reincorporacion', 'cambio_seccion') NOT NULL");
        } elseif ($driver === 'pgsql') {
            DB::statement("ALTER TABLE estudiantes DROP CONSTRAINT IF EXISTS estudiantes_estado_check");
            DB::statement("ALTER TABLE estudiantes ADD CONSTRAINT estudiantes_estado_check CHECK (estado::text = ANY (ARRAY['activo'::character varying, 'retirado'::character varying]::text[]))");

            DB::statement("ALTER TABLE matriculas DROP CONSTRAINT IF EXISTS matriculas_estado_check");
            DB::statement("ALTER TABLE matriculas ADD CONSTRAINT matriculas_estado_check CHECK (estado::text = ANY (ARRAY['matriculado'::character varying, 'promovido'::character varying, 'retirado'::character varying]::text[]))");

            DB::statement("ALTER TABLE movimiento_matriculas DROP CONSTRAINT IF EXISTS movimiento_matriculas_tipo_movimiento_check");
            DB::statement("ALTER TABLE movimiento_matriculas ADD CONSTRAINT movimiento_matriculas_tipo_movimiento_check CHECK (tipo_movimiento::text = ANY (ARRAY['retiro'::character varying, 'reincorporacion'::character varying, 'cambio_seccion'::character varying]::text[]))");
        }
    }
};
