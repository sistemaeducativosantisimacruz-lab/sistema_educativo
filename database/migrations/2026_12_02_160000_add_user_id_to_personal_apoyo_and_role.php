<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Crear rol 'personal_apoyo' si no existe
        $roleId = DB::table('roles')->where('nombre', 'personal_apoyo')->value('id');
        if (!$roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'nombre'      => 'personal_apoyo',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // 2. Agregar user_id a personal_apoyo
        if (Schema::hasTable('personal_apoyo') && !Schema::hasColumn('personal_apoyo', 'user_id')) {
            Schema::table('personal_apoyo', function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        // 3. Backfill de cuentas de usuario para personal_apoyo ya existente sin user_id
        if (Schema::hasTable('personal_apoyo')) {
            $registros = DB::table('personal_apoyo')->whereNull('user_id')->get();
            foreach ($registros as $persona) {
                $existingUser = DB::table('users')->where('dni', $persona->dni)->first();
                if ($existingUser) {
                    $userId = $existingUser->id;
                } else {
                    $nombreCompleto = mb_strtoupper(trim("{$persona->nombres} {$persona->apellido_paterno} {$persona->apellido_materno}"), 'UTF-8');
                    $userId = DB::table('users')->insertGetId([
                        'name'                 => $nombreCompleto,
                        'dni'                  => $persona->dni,
                        'email'                => $persona->email ?: null,
                        'password'             => Hash::make($persona->dni),
                        'role_id'              => $roleId,
                        'must_change_password' => true,
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ]);
                }

                DB::table('personal_apoyo')
                    ->where('id', $persona->id)
                    ->update(['user_id' => $userId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('personal_apoyo') && Schema::hasColumn('personal_apoyo', 'user_id')) {
            Schema::table('personal_apoyo', function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }

        DB::table('roles')->where('nombre', 'personal_apoyo')->delete();
    }
};
