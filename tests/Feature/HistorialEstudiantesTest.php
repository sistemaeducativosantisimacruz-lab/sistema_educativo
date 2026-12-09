<?php

namespace Tests\Feature;

use App\Models\AnoLectivo;
use App\Models\Bimestre;
use App\Models\Competencia;
use App\Models\Curso;
use App\Models\EntrevistaAdmision;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\MovimientoMatricula;
use App\Models\NotaBimestral;
use App\Models\Role;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HistorialEstudiantesTest extends TestCase
{
    private User $adminUser;
    private AnoLectivo $ano2026;
    private AnoLectivo $ano2027;
    private AnoLectivo $ano2028;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamps();
        });

        Schema::create('directivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('nombres')->nullable();
            $table->string('apellido_paterno')->nullable();
            $table->string('cargo')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('nombres');
            $table->string('apellido_paterno')->nullable();
            $table->string('dni', 15)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('anos_lectivos', function (Blueprint $table) {
            $table->id();
            $table->integer('anio');
            $table->boolean('activo')->default(false);
            $table->timestamps();
        });

        Schema::create('bimestres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ano_lectivo_id');
            $table->integer('numero');
            $table->string('estado')->default('cerrado');
            $table->timestamps();
        });

        Schema::create('grados', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nivel');
            $table->integer('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('secciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::create('grado_secciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grado_id');
            $table->foreignId('seccion_id');
            $table->foreignId('ano_lectivo_id');
            $table->boolean('activo')->default(true);
            $table->foreignId('tutor_id')->nullable();
            $table->foreignId('cotutor_id')->nullable();
            $table->foreignId('cotutor_personal_id')->nullable();
            $table->timestamps();
        });

        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('dni', 15)->unique();
            $table->string('codigo_estudiante')->nullable();
            $table->string('apellido_paterno');
            $table->string('apellido_materno')->nullable();
            $table->string('nombres');
            $table->date('fecha_nacimiento')->nullable();
            $table->char('sexo', 1)->default('M');
            $table->string('nivel', 20)->default('secundaria');
            $table->string('estado', 30)->default('activo');
            $table->string('colegio_inicial')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('apoderados', function (Blueprint $table) {
            $table->id();
            $table->string('estudiante_dni', 15);
            $table->string('parentesco', 50)->default('APODERADO');
            $table->string('dni', 15)->nullable();
            $table->string('nombres')->nullable();
            $table->string('apellido_paterno')->nullable();
            $table->string('apellido_materno')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('direccion')->nullable();
            $table->boolean('es_apoderado')->default(false);
            $table->timestamps();
        });

        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id');
            $table->foreignId('grado_seccion_id');
            $table->foreignId('ano_lectivo_id');
            $table->string('estado', 30)->default('matriculado');
            $table->string('tipo_matricula', 30)->default('Regular');
            $table->date('fecha_baja')->nullable();
            $table->string('motivo_baja')->nullable();
            $table->text('observaciones_baja')->nullable();
            $table->timestamps();
        });

        Schema::create('movimiento_matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id');
            $table->string('tipo_movimiento', 30);
            $table->date('fecha_movimiento');
            $table->string('motivo')->nullable();
            $table->text('observaciones')->nullable();
            $table->foreignId('user_id')->nullable();
            $table->timestamps();
        });

        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nivel')->default('secundaria');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('competencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id');
            $table->string('nombre');
            $table->integer('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('notas_bimestrales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id');
            $table->foreignId('curso_id');
            $table->foreignId('competencia_id');
            $table->foreignId('bimestre_id');
            $table->string('nota', 10)->nullable();
            $table->timestamps();
        });

        Schema::create('entrevistas_admision', function (Blueprint $table) {
            $table->id();
            $table->integer('ano_lectivo_postula');
            $table->string('nivel', 20)->default('secundaria');
            $table->string('grado_postula', 50);
            $table->string('estudiante_dni', 15);
            $table->string('estudiante_nombres', 100);
            $table->string('estudiante_apellido_paterno', 100)->nullable();
            $table->string('estudiante_apellido_materno', 100)->nullable();
            $table->char('estudiante_sexo', 1)->nullable();
            $table->date('estudiante_fecha_nacimiento')->nullable();
            $table->string('colegio_procedencia')->nullable();
            $table->string('padre_dni')->nullable();
            $table->string('padre_nombres')->nullable();
            $table->string('padre_telefono')->nullable();
            $table->string('madre_dni')->nullable();
            $table->string('madre_nombres')->nullable();
            $table->string('madre_telefono')->nullable();
            $table->string('apoderado_dni')->nullable();
            $table->string('apoderado_nombres')->nullable();
            $table->string('apoderado_parentesco')->nullable();
            $table->string('apoderado_telefono')->nullable();
            $table->json('respuestas_cuestionario')->nullable();
            $table->string('resultado_conformidad', 30)->nullable();
            $table->string('estado', 30)->default('nuevo_ingresante');
            $table->string('estado_entrevista', 30)->default('completada');
            $table->foreignId('docente_entrevistador_id')->nullable();
            $table->date('fecha_entrevista')->nullable();
            $table->foreignId('estudiante_id')->nullable();
            $table->foreignId('matricula_id')->nullable();
            $table->foreignId('grado_seccion_asignada_id')->nullable();
            $table->timestamps();
        });

        $adminRole = Role::create(['nombre' => 'admin', 'descripcion' => 'Administrador']);
        $this->adminUser = User::create([
            'name' => 'Admin Prueba',
            'email' => 'admin@santacruz.edu.pe',
            'dni' => '10000001',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
        ]);

        $this->ano2026 = AnoLectivo::create(['anio' => 2026, 'activo' => false]);
        $this->ano2027 = AnoLectivo::create(['anio' => 2027, 'activo' => false]);
        $this->ano2028 = AnoLectivo::create(['anio' => 2028, 'activo' => true]);
    }

    public function test_buscador_historico_filtra_por_dni_nombre_estado_y_ano_egreso(): void
    {
        $grado5 = Grado::create(['nombre' => '5to Secundaria', 'nivel' => 'secundaria', 'orden' => 11]);
        $grado2 = Grado::create(['nombre' => '2do Secundaria', 'nivel' => 'secundaria', 'orden' => 8]);
        $seccionB = Seccion::create(['nombre' => 'B']);

        $gs5B2027 = GradoSeccion::create(['grado_id' => $grado5->id, 'seccion_id' => $seccionB->id, 'ano_lectivo_id' => $this->ano2027->id, 'activo' => true]);
        $gs2B2028 = GradoSeccion::create(['grado_id' => $grado2->id, 'seccion_id' => $seccionB->id, 'ano_lectivo_id' => $this->ano2028->id, 'activo' => true]);

        $estEgresado = Estudiante::create([
            'dni' => '72110011',
            'nombres' => 'LUCIA',
            'apellido_paterno' => 'NUÑEZ',
            'apellido_materno' => 'SALAS',
            'fecha_nacimiento' => '2010-02-01',
            'sexo' => 'F',
            'nivel' => 'secundaria',
            'estado' => 'egresado',
        ]);
        Matricula::create([
            'estudiante_id' => $estEgresado->id,
            'grado_seccion_id' => $gs5B2027->id,
            'ano_lectivo_id' => $this->ano2027->id,
            'estado' => 'egresado',
        ]);

        $estRetirado = Estudiante::create([
            'dni' => '72110022',
            'nombres' => 'MARCOS',
            'apellido_paterno' => 'PAREDES',
            'apellido_materno' => 'RUIZ',
            'fecha_nacimiento' => '2013-04-10',
            'sexo' => 'M',
            'nivel' => 'secundaria',
            'estado' => 'retirado',
        ]);
        Matricula::create([
            'estudiante_id' => $estRetirado->id,
            'grado_seccion_id' => $gs2B2028->id,
            'ano_lectivo_id' => $this->ano2028->id,
            'estado' => 'retirado',
            'motivo_baja' => 'Traslado',
        ]);

        // 1. Filtro por estado=egresado y año de egreso 2027
        $resp = $this->actingAs($this->adminUser)->get(route('admin.historial.index', [
            'estado' => 'egresado',
            'ano_egreso' => 2027,
        ]));
        $resp->assertStatus(200);
        $resp->assertSee('72110011');
        $resp->assertDontSee('72110022');

        // 2. Búsqueda por DNI o nombre en cualquier orden (NUNEZ LUCIA)
        $respNombre = $this->actingAs($this->adminUser)->get(route('admin.historial.index', [
            'search' => 'NUÑEZ LUCIA',
        ]));
        $respNombre->assertStatus(200);
        $respNombre->assertSee('72110011');
        $respNombre->assertDontSee('72110022');
    }

    public function test_historial_muestra_libretas_por_ano_entrevistas_y_exporta_excel_historico(): void
    {
        $grado4 = Grado::create(['nombre' => '4to Secundaria', 'nivel' => 'secundaria', 'orden' => 10]);
        $grado5 = Grado::create(['nombre' => '5to Secundaria', 'nivel' => 'secundaria', 'orden' => 11]);
        $seccionB = Seccion::create(['nombre' => 'B']);

        $gs4B2026 = GradoSeccion::create(['grado_id' => $grado4->id, 'seccion_id' => $seccionB->id, 'ano_lectivo_id' => $this->ano2026->id, 'activo' => true]);
        $gs5B2027 = GradoSeccion::create(['grado_id' => $grado5->id, 'seccion_id' => $seccionB->id, 'ano_lectivo_id' => $this->ano2027->id, 'activo' => true]);

        $bim2026 = Bimestre::create(['ano_lectivo_id' => $this->ano2026->id, 'numero' => 1, 'estado' => 'cerrado']);
        $bim2027 = Bimestre::create(['ano_lectivo_id' => $this->ano2027->id, 'numero' => 1, 'estado' => 'cerrado']);

        $curso = Curso::create(['nombre' => 'Matemática', 'nivel' => 'secundaria', 'activo' => true]);
        $comp = Competencia::create(['curso_id' => $curso->id, 'nombre' => 'Resuelve problemas de cantidad', 'orden' => 1]);

        $est = Estudiante::create([
            'dni' => '75001122',
            'nombres' => 'VALERIA',
            'apellido_paterno' => 'TORRES',
            'apellido_materno' => 'VEGA',
            'fecha_nacimiento' => '2010-08-20',
            'sexo' => 'F',
            'nivel' => 'secundaria',
            'estado' => 'egresado',
        ]);

        Matricula::create(['estudiante_id' => $est->id, 'grado_seccion_id' => $gs4B2026->id, 'ano_lectivo_id' => $this->ano2026->id, 'estado' => 'promovido']);
        $mat2027 = Matricula::create(['estudiante_id' => $est->id, 'grado_seccion_id' => $gs5B2027->id, 'ano_lectivo_id' => $this->ano2027->id, 'estado' => 'egresado']);

        MovimientoMatricula::create([
            'matricula_id' => $mat2027->id,
            'tipo_movimiento' => 'egreso',
            'fecha_movimiento' => '2027-12-20',
            'motivo' => 'Egreso automático de 5to Secundaria (2027)',
        ]);

        NotaBimestral::create(['estudiante_id' => $est->id, 'curso_id' => $curso->id, 'competencia_id' => $comp->id, 'bimestre_id' => $bim2026->id, 'nota' => 'A']);
        NotaBimestral::create(['estudiante_id' => $est->id, 'curso_id' => $curso->id, 'competencia_id' => $comp->id, 'bimestre_id' => $bim2027->id, 'nota' => 'AD']);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2026,
            'nivel' => 'secundaria',
            'grado_postula' => '4to Secundaria',
            'estudiante_id' => $est->id,
            'estudiante_dni' => '75001122',
            'estudiante_nombres' => 'VALERIA',
            'estudiante_apellido_paterno' => 'TORRES',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'matriculado',
            'estado_entrevista' => 'completada',
        ]);

        // 1. Dossier muestra ambos años, entrevista y nota del año seleccionado (2026)
        $show2026 = $this->actingAs($this->adminUser)->get(route('admin.historial.show', [
            'estudiante' => $est->id,
            'ano_lectivo_id' => $this->ano2026->id,
        ]));
        $show2026->assertStatus(200);
        $show2026->assertSee('Año 2026');
        $show2026->assertSee('Año 2027');
        $show2026->assertSee('4to Secundaria');
        $show2026->assertSee('5to Secundaria');
        $show2026->assertSee('Resuelve problemas de cantidad');
        $show2026->assertSee('Ver Ficha Completa');
        $show2026->assertSee('Egreso automático de 5to Secundaria (2027)');

        // 2. Descarga Excel de la libreta histórica de 2026 (aunque 2028 sea el año activo)
        $excelResp = $this->actingAs($this->adminUser)->get(route('admin.rendimiento.exportar_estudiante', [
            'estudiante_id' => $est->id,
            'ano_lectivo_id' => $this->ano2026->id,
        ]));
        $excelResp->assertStatus(200);
        $disposition = (string) $excelResp->headers->get('content-disposition');
        $this->assertStringContainsString('Reporte_Estudiante_75001122_2026_', $disposition);
    }
}
