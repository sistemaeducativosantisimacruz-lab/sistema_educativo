<?php

namespace Tests\Feature;

use App\Models\AnoLectivo;
use App\Models\AsignacionDocente;
use App\Models\Bimestre;
use App\Models\Competencia;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\NotaBimestral;
use App\Models\Role;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocenteSeccionesYTutoresTest extends TestCase
{
    private User $adminUser;
    private User $docenteUser1;
    private User $docenteUser2;
    private Docente $docente1;
    private Docente $docente2;
    private AnoLectivo $anoLectivo;
    private GradoSeccion $gs4A;
    private GradoSeccion $gs4B;
    private Estudiante $estudiante;
    private Curso $cursoTutoria;
    private Curso $cursoMatematica;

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
            $table->string('dni')->nullable();
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('directivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('nombres')->nullable();
            $table->string('apellidos')->nullable();
            $table->string('cargo')->nullable();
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
            $table->string('estado')->default('abierto');
            $table->timestamps();
        });

        Schema::create('grados', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('nivel');
            $table->integer('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('secciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->timestamps();
        });

        Schema::create('personal_apoyo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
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

        Schema::create('grado_secciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grado_id');
            $table->foreignId('seccion_id');
            $table->foreignId('ano_lectivo_id');
            $table->foreignId('tutor_id')->nullable();
            $table->foreignId('cotutor_id')->nullable();
            $table->foreignId('cotutor_personal_id')->nullable();
            $table->integer('vacantes_totales')->default(30);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('codigo')->nullable();
            $table->string('nivel');
            $table->boolean('activo')->default(true);
            $table->boolean('es_taller')->default(false);
            $table->timestamps();
        });

        Schema::create('competencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curso_id');
            $table->string('nombre');
            $table->integer('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->foreignId('curso_id')->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('apellido_paterno', 50)->nullable();
            $table->string('apellido_materno', 50)->nullable();
            $table->string('nombres', 50)->nullable();
            $table->string('nivel', 20)->nullable();
            $table->string('tipo', 20)->nullable();
            $table->string('celular', 20)->nullable();
            $table->boolean('es_entrevistador')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('docente_cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('docente_id');
            $table->foreignId('curso_id');
            $table->timestamps();
        });

        Schema::create('asignaciones_docente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('docente_id');
            $table->foreignId('grado_seccion_id');
            $table->foreignId('curso_id')->nullable();
            $table->foreignId('ano_lectivo_id');
            $table->boolean('activo')->default(true);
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
            $table->string('nivel', 20)->default('primaria');
            $table->string('estado', 20)->default('matriculado');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id');
            $table->foreignId('grado_seccion_id');
            $table->foreignId('ano_lectivo_id');
            $table->string('estado', 30)->default('matriculado');
            $table->timestamps();
        });

        Schema::create('notas_bimestrales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id');
            $table->foreignId('curso_id');
            $table->foreignId('competencia_id');
            $table->foreignId('bimestre_id');
            $table->string('nota', 5)->nullable();
            $table->text('conclusion_descriptiva')->nullable();
            $table->timestamps();
        });

        $adminRole = Role::create(['nombre' => 'admin', 'descripcion' => 'Administrador']);
        $docenteRole = Role::create(['nombre' => 'docente', 'descripcion' => 'Docente']);

        $this->adminUser = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
        ]);

        $this->anoLectivo = AnoLectivo::create(['anio' => 2026, 'activo' => true]);
        $bimestre = Bimestre::create(['ano_lectivo_id' => $this->anoLectivo->id, 'numero' => 1, 'estado' => 'abierto']);

        $grado4 = Grado::create(['nombre' => '4to Primaria', 'nivel' => 'primaria', 'orden' => 4]);
        $secA = Seccion::create(['nombre' => 'A']);
        $secB = Seccion::create(['nombre' => 'B']);

        $this->cursoTutoria = Curso::create(['nombre' => 'Tutoría', 'nivel' => 'primaria', 'activo' => true]);
        $this->cursoMatematica = Curso::create(['nombre' => 'Matemática', 'nivel' => 'primaria', 'activo' => true]);
        $comp = Competencia::create(['curso_id' => $this->cursoMatematica->id, 'nombre' => 'Resuelve problemas', 'orden' => 1]);

        $this->docenteUser1 = User::create([
            'name' => 'Docente Uno',
            'email' => 'doc1@test.com',
            'password' => bcrypt('password'),
            'role_id' => $docenteRole->id,
        ]);
        $this->docente1 = Docente::create([
            'user_id' => $this->docenteUser1->id,
            'dni' => '11111111',
            'apellido_paterno' => 'Calle',
            'apellido_materno' => 'Castillo',
            'nombres' => 'Sofia',
            'nivel' => 'primaria',
            'tipo' => 'polidocente',
            'activo' => true,
        ]);

        $this->docenteUser2 = User::create([
            'name' => 'Docente Dos',
            'email' => 'doc2@test.com',
            'password' => bcrypt('password'),
            'role_id' => $docenteRole->id,
        ]);
        $this->docente2 = Docente::create([
            'user_id' => $this->docenteUser2->id,
            'dni' => '22222222',
            'apellido_paterno' => 'Encalada',
            'apellido_materno' => 'Pacherres',
            'nombres' => 'Karla',
            'nivel' => 'primaria',
            'tipo' => 'polidocente',
            'activo' => true,
        ]);

        $this->gs4A = GradoSeccion::create([
            'grado_id' => $grado4->id,
            'seccion_id' => $secA->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'tutor_id' => $this->docente1->id,
            'activo' => true,
        ]);

        $this->gs4B = GradoSeccion::create([
            'grado_id' => $grado4->id,
            'seccion_id' => $secB->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'tutor_id' => null,
            'activo' => true,
        ]);

        $this->estudiante = Estudiante::create([
            'dni' => '71234567',
            'codigo_estudiante' => 'EST-001',
            'apellido_paterno' => 'Perez',
            'apellido_materno' => 'Lopez',
            'nombres' => 'Juan',
            'nivel' => 'primaria',
        ]);

        Matricula::create([
            'estudiante_id' => $this->estudiante->id,
            'grado_seccion_id' => $this->gs4A->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);

        NotaBimestral::create([
            'estudiante_id' => $this->estudiante->id,
            'curso_id' => $this->cursoMatematica->id,
            'competencia_id' => $comp->id,
            'bimestre_id' => $bimestre->id,
            'nota' => 'AD',
        ]);
    }

    public function test_docente_puede_ver_estudiantes_y_notas_de_su_seccion_sin_error_500(): void
    {
        $respEstudiantes = $this->actingAs($this->docenteUser1)
            ->get(route('docente.seccion.estudiantes', $this->gs4A->id));

        $respEstudiantes->assertStatus(200);
        $respEstudiantes->assertSee('PEREZ LOPEZ, JUAN');

        $respNotas = $this->actingAs($this->docenteUser1)
            ->get(route('docente.estudiante.notas', [
                'grado_seccion_id' => $this->gs4A->id,
                'estudiante_id' => $this->estudiante->id,
            ]));

        $respNotas->assertStatus(200);
        $respNotas->assertSee('Resuelve problemas');

        // Docente no asignado a gs4A recibe 403
        $respDenegado = $this->actingAs($this->docenteUser2)
            ->get(route('docente.seccion.estudiantes', $this->gs4A->id));

        $respDenegado->assertStatus(403);
    }

    public function test_get_tutores_y_update_tutores_enlazan_modelo_y_impiden_tutor_duplicado(): void
    {
        // 1. getTutores devuelve el tutor real (antes devolvía null por parámetro $gradoSeccione)
        $respGet = $this->actingAs($this->adminUser)
            ->getJson(route('admin.grado-secciones.get-tutores', $this->gs4A->id));

        $respGet->assertStatus(200)
            ->assertJson([
                'tutor_id' => $this->docente1->id,
            ]);

        // 2. Intentar asignar a docente1 (ya tutor de 4to A) como tutor de 4to B: rechazado con mensaje limpio, no error null
        $respDuplicado = $this->actingAs($this->adminUser)
            ->from(route('admin.grado-secciones.index'))
            ->patch(route('admin.grado-secciones.tutores', $this->gs4B->id), [
                'tutor_id' => $this->docente1->id,
                'cotutor_id' => null,
            ]);

        $respDuplicado->assertRedirect(route('admin.grado-secciones.index'));
        $respDuplicado->assertSessionHas('error', 'El docente seleccionado ya está asignado como tutor en otra sección.');
        $this->assertNull($this->gs4B->fresh()->tutor_id);

        // 3. Asignar a docente2 como tutor de 4to B: éxito
        $respValido = $this->actingAs($this->adminUser)
            ->patch(route('admin.grado-secciones.tutores', $this->gs4B->id), [
                'tutor_id' => $this->docente2->id,
                'cotutor_id' => null,
            ]);

        $respValido->assertRedirect(route('admin.grado-secciones.index'));
        $respValido->assertSessionHas('success');
        $this->assertEquals($this->docente2->id, $this->gs4B->fresh()->tutor_id);
    }

    public function test_update_docentes_y_docente_asignar_impiden_tutor_en_dos_secciones(): void
    {
        // 1. Desde modal Detalle (updateDocentes): intentar asignar Tutoría de 4to B a docente1 (ya tutor de 4to A) -> 422
        $respDetalle = $this->actingAs($this->adminUser)
            ->patchJson(route('admin.grado-secciones.update-docentes', $this->gs4B->id), [
                'asignaciones' => [
                    [
                        'curso_id' => $this->cursoTutoria->id,
                        'docente_id' => $this->docente1->id,
                    ],
                ],
            ]);

        $respDetalle->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'El docente seleccionado ya está asignado como tutor en otra sección.',
            ]);
        $this->assertNull($this->gs4B->fresh()->tutor_id);

        // 2. Desde Admin -> Docentes -> Asignar secciones a docente polidocente: intentar asignar 4to B a docente1 (ya tutor de 4to A)
        $respAsignar = $this->actingAs($this->adminUser)
            ->from(route('admin.docentes.show', $this->docente1->id))
            ->post(route('admin.docentes.asignar', $this->docente1->id), [
                'asignaciones' => [
                    ['grado_seccion_id' => $this->gs4B->id],
                ],
            ]);

        $respAsignar->assertRedirect(route('admin.docentes.show', $this->docente1->id));
        $respAsignar->assertSessionHas('conflictos');
        $this->assertNull($this->gs4B->fresh()->tutor_id);
    }
}
