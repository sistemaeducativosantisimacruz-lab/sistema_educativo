<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('directivos') && !Schema::hasColumn('directivos', 'es_entrevistador')) {
            Schema::table('directivos', function (Blueprint $table) {
                $table->boolean('es_entrevistador')->default(false)->after('activo');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('directivos') && Schema::hasColumn('directivos', 'es_entrevistador')) {
            Schema::table('directivos', function (Blueprint $table) {
                $table->dropColumn('es_entrevistador');
            });
        }
    }
};
