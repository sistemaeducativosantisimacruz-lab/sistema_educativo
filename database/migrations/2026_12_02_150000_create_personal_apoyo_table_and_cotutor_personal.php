<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_apoyo', function (Blueprint $table) {
            $table->id();
            $table->string('dni', 15)->unique();
            $table->string('nombres');
            $table->string('apellido_paterno');
            $table->string('apellido_materno');
            $table->string('celular', 20);
            $table->string('email')->nullable();
            $table->string('direccion')->nullable();
            $table->string('cargo', 60);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::table('grado_secciones', function (Blueprint $table) {
            $table->foreignId('cotutor_personal_id')
                ->nullable()
                ->after('cotutor_id')
                ->constrained('personal_apoyo')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('grado_secciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cotutor_personal_id');
        });

        Schema::dropIfExists('personal_apoyo');
    }
};
