<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Habilita acceso RLS acotado exclusivamente a la fila heartbeat
     * 'supabase_keepalive_heartbeat' en la tabla cache para el rol anon.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("DROP POLICY IF EXISTS keepalive_heartbeat_select ON public.cache");
        DB::statement("DROP POLICY IF EXISTS keepalive_heartbeat_insert ON public.cache");
        DB::statement("DROP POLICY IF EXISTS keepalive_heartbeat_update ON public.cache");

        DB::statement("CREATE POLICY keepalive_heartbeat_select ON public.cache FOR SELECT TO anon USING (key = 'supabase_keepalive_heartbeat')");
        DB::statement("CREATE POLICY keepalive_heartbeat_insert ON public.cache FOR INSERT TO anon WITH CHECK (key = 'supabase_keepalive_heartbeat')");
        DB::statement("CREATE POLICY keepalive_heartbeat_update ON public.cache FOR UPDATE TO anon USING (key = 'supabase_keepalive_heartbeat') WITH CHECK (key = 'supabase_keepalive_heartbeat')");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("DROP POLICY IF EXISTS keepalive_heartbeat_select ON public.cache");
        DB::statement("DROP POLICY IF EXISTS keepalive_heartbeat_insert ON public.cache");
        DB::statement("DROP POLICY IF EXISTS keepalive_heartbeat_update ON public.cache");
    }
};
