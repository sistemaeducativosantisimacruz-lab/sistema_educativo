<?php

namespace Tests\Feature;

use App\Models\AnoLectivo;
use App\Models\Bimestre;
use App\Models\Competencia;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\NotaBimestral;
use App\Models\PersonalApoyo;
use App\Models\Role;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PersonalApoyoYCotutorTest extends TestCase
{
    private User $adminUser;
    private AnoLectivo $anoLectivo;
    private GradoSeccion $gradoSeccion;
    private Docente $docentePrimaria;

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
            $table->string('telefono')->nullable();
            $table->string('correo')->nullable();
            $table->boolean('activo')->default(true);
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

        Schema::create('anos_lectivos', function (Blueprint $table) {
            $table->id();
            $table->integer('anio');
            $table->boolean('activo')->default(false);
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

        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id');
            $table->foreignId('grado_seccion_id');
            $table->foreignId('ano_lectivo_id');
            $table->string('estado')->default('activo');
            $table->timestamps();
        });

        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('codigo_estudiante')->nullable();
            $table->string('apellido_paterno', 50)->nullable();
            $table->string('apellido_materno', 50)->nullable();
            $table->string('nombres', 50)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->string('sexo', 10)->nullable();
            $table->string('nivel', 20)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('bimestres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ano_lectivo_id');
            $table->integer('numero');
            $table->string('estado')->default('abierto');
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
            $table->foreignId('competencia_id')->nullable();
            $table->foreignId('bimestre_id');
            $table->string('nota', 5)->nullable();
            $table->timestamps();
        });

        $adminRole = Role::create(['nombre' => 'admin']);
        $docenteRole = Role::create(['nombre' => 'docente']);

        $this->adminUser = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'dni' => '00000001',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
        ]);

        $docUser = User::create([
            'name' => 'Docente Uno',
            'email' => 'doc1@test.com',
            'dni' => '11111111',
            'password' => bcrypt('password'),
            'role_id' => $docenteRole->id,
        ]);

        $this->docentePrimaria = Docente::create([
            'user_id' => $docUser->id,
            'dni' => '11111111',
            'nombres' => 'CARLOS',
            'apellido_paterno' => 'MENDOZA',
            'apellido_materno' => 'QUISPE',
            'nivel' => 'primaria',
            'tipo' => 'polidocente',
            'activo' => true,
        ]);

        $this->anoLectivo = AnoLectivo::create([
            'anio' => 2026,
            'activo' => true,
        ]);

        $grado = Grado::create([
            'nombre' => '4to de Primaria',
            'nivel' => 'primaria',
            'orden' => 4,
        ]);

        $seccion = Seccion::create(['nombre' => 'A']);

        $this->gradoSeccion = GradoSeccion::create([
            'grado_id' => $grado->id,
            'seccion_id' => $seccion->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'activo' => true,
        ]);

        Curso::create([
            'nombre' => 'Tutoría',
            'nivel' => 'ambos',
            'activo' => true,
            'es_taller' => false,
        ]);
    }

    public function test_admin_puede_registrar_personal_de_apoyo_con_correo_y_direccion_opcionales(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.personal-apoyo.store'), [
                'cargo' => 'CIST',
                'dni' => '44556677',
                'nombres' => 'Lucia',
                'apellido_paterno' => 'Rojas',
                'apellido_materno' => 'Vega',
                'celular' => '987654321',
                'email' => '',
                'direccion' => '',
            ]);

        $response->assertRedirect(route('admin.docentes.index', ['tab' => 'personal']));

        $this->assertDatabaseHas('personal_apoyo', [
            'dni' => '44556677',
            'cargo' => 'CIST',
            'nombres' => 'LUCIA',
            'apellido_paterno' => 'ROJAS',
            'apellido_materno' => 'VEGA',
            'celular' => '987654321',
            'email' => null,
            'direccion' => null,
            'activo' => true,
        ]);
    }

    public function test_solo_cist_y_psicologo_salen_en_lista_cotutores_y_nunca_en_tutor_principal(): void
    {
        $cist = PersonalApoyo::create([
            'dni' => '40000001',
            'nombres' => 'Andres',
            'apellido_paterno' => 'Quispe',
            'apellido_materno' => 'Soto',
            'celular' => '999111222',
            'cargo' => 'CIST',
            'activo' => true,
        ]);

        $psicologa = PersonalApoyo::create([
            'dni' => '40000002',
            'nombres' => 'Elena',
            'apellido_paterno' => 'Torres',
            'apellido_materno' => 'Diaz',
            'celular' => '999111333',
            'cargo' => 'Psicólogo(a)',
            'activo' => true,
        ]);

        $mantenimiento = PersonalApoyo::create([
            'dni' => '40000003',
            'nombres' => 'Pedro',
            'apellido_paterno' => 'Lozano',
            'apellido_materno' => 'Ruiz',
            'celular' => '999111444',
            'cargo' => 'Personal de mantenimiento',
            'activo' => true,
        ]);

        $auxiliar = PersonalApoyo::create([
            'dni' => '40000004',
            'nombres' => 'Rosa',
            'apellido_paterno' => 'Paredes',
            'apellido_materno' => 'Campos',
            'celular' => '999111555',
            'cargo' => 'Auxiliar',
            'activo' => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.grado-secciones.index'));

        $response->assertOk();

        $cotutoresPersonal = $response->viewData('cotutoresPersonal');
        $docentesTutor = $response->viewData('docentes');

        $this->assertTrue($cotutoresPersonal->contains('id', $cist->id));
        $this->assertTrue($cotutoresPersonal->contains('id', $psicologa->id));
        $this->assertFalse($cotutoresPersonal->contains('id', $mantenimiento->id));
        $this->assertFalse($cotutoresPersonal->contains('id', $auxiliar->id));

        // Ningún personal de apoyo debe estar en la lista de docentes disponibles para tutor principal
        $this->assertFalse($docentesTutor->contains('dni', $cist->dni));
        $this->assertFalse($docentesTutor->contains('dni', $psicologa->dni));
    }

    public function test_puede_asignar_cist_y_psicologo_como_cotutor_pero_no_auxiliar_ni_mantenimiento(): void
    {
        $psicologa = PersonalApoyo::create([
            'dni' => '50000001',
            'nombres' => 'Valeria',
            'apellido_paterno' => 'Salas',
            'apellido_materno' => 'Mendez',
            'celular' => '988000111',
            'cargo' => 'Psicólogo(a)',
            'activo' => true,
        ]);

        $auxiliar = PersonalApoyo::create([
            'dni' => '50000002',
            'nombres' => 'Jorge',
            'apellido_paterno' => 'Perez',
            'apellido_materno' => 'Leon',
            'celular' => '988000222',
            'cargo' => 'Auxiliar',
            'activo' => true,
        ]);

        // Asignar Psicóloga como co-tutor junto con docente tutor
        $ok = $this->actingAs($this->adminUser)
            ->patch(route('admin.grado-secciones.tutores', $this->gradoSeccion), [
                'tutor_id' => $this->docentePrimaria->id,
                'cotutor_id' => 'personal:' . $psicologa->id,
            ]);

        $ok->assertRedirect(route('admin.grado-secciones.index'));

        $this->gradoSeccion->refresh();
        $this->assertEquals($this->docentePrimaria->id, $this->gradoSeccion->tutor_id);
        $this->assertNull($this->gradoSeccion->cotutor_id);
        $this->assertEquals($psicologa->id, $this->gradoSeccion->cotutor_personal_id);

        // Verificar respuesta JSON de getTutores y detalle
        $this->actingAs($this->adminUser)
            ->getJson(route('admin.grado-secciones.get-tutores', $this->gradoSeccion))
            ->assertOk()
            ->assertJson([
                'tutor_id' => $this->docentePrimaria->id,
                'cotutor_id' => 'personal:' . $psicologa->id,
            ]);

        $this->actingAs($this->adminUser)
            ->getJson(route('admin.grado-secciones.detalle', $this->gradoSeccion))
            ->assertOk()
            ->assertJsonPath('cotutor.cargo', 'Psicólogo(a)');

        // Intentar asignar Auxiliar como co-tutor debe fallar validación
        $fail = $this->actingAs($this->adminUser)
            ->patch(route('admin.grado-secciones.tutores', $this->gradoSeccion), [
                'tutor_id' => $this->docentePrimaria->id,
                'cotutor_id' => 'personal:' . $auxiliar->id,
            ]);

        $fail->assertSessionHasErrors('cotutor_id');
    }

    public function test_al_retirar_personal_se_desvincula_como_cotutor(): void
    {
        $cist = PersonalApoyo::create([
            'dni' => '60000001',
            'nombres' => 'Marco',
            'apellido_paterno' => 'Flores',
            'apellido_materno' => 'Nunez',
            'celular' => '977000111',
            'cargo' => 'CIST',
            'activo' => true,
        ]);

        $this->gradoSeccion->update([
            'cotutor_personal_id' => $cist->id,
        ]);

        $this->actingAs($this->adminUser)
            ->post(route('admin.personal-apoyo.retirar', $cist))
            ->assertRedirect(route('admin.docentes.index', ['tab' => 'personal']));

        $this->assertDatabaseHas('personal_apoyo', [
            'id' => $cist->id,
            'activo' => false,
        ]);

        $this->assertDatabaseHas('grado_secciones', [
            'id' => $this->gradoSeccion->id,
            'cotutor_personal_id' => null,
        ]);
    }

    public function test_vista_docentes_tab_personal_muestra_mas_personal(): void
    {
        PersonalApoyo::create([
            'dni' => '70000001',
            'nombres' => 'Marta',
            'apellido_paterno' => 'Campos',
            'apellido_materno' => 'Cruz',
            'celular' => '966111222',
            'cargo' => 'Psicólogo(a)',
            'activo' => true,
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.docentes.index', ['tab' => 'personal']));

        $response->assertOk()
            ->assertSee('Más Personal')
            ->assertSee('70000001')
            ->assertSee('Apto Co-tutor');
    }

    public function test_docente_ya_asignado_como_tutor_no_puede_ser_cotutor_pero_docente_libre_si(): void
    {
        $secB = Seccion::create(['nombre' => 'B']);
        $gradoSeccionB = GradoSeccion::create([
            'grado_id' => $this->gradoSeccion->grado_id,
            'seccion_id' => $secB->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'tutor_id' => null,
            'activo' => true,
        ]);

        // docentePrimaria queda como tutor de 4to A
        $this->gradoSeccion->update(['tutor_id' => $this->docentePrimaria->id]);

        $docUserLibre = User::create([
            'name' => 'Docente Libre',
            'email' => 'libre@test.com',
            'dni' => '22222222',
            'password' => bcrypt('password'),
            'role_id' => $this->docentePrimaria->user->role_id,
        ]);

        $docenteLibre = Docente::create([
            'user_id' => $docUserLibre->id,
            'dni' => '22222222',
            'nombres' => 'LUIS',
            'apellido_paterno' => 'PAREDES',
            'apellido_materno' => 'SILVA',
            'nivel' => 'primaria',
            'tipo' => 'polidocente',
            'activo' => true,
        ]);

        // Intentar asignar a docentePrimaria (ya tutor de 4to A) como co-tutor de 4to B -> rechazado
        $fail = $this->actingAs($this->adminUser)
            ->from(route('admin.grado-secciones.index'))
            ->patch(route('admin.grado-secciones.tutores', $gradoSeccionB), [
                'tutor_id' => null,
                'cotutor_id' => 'docente:' . $this->docentePrimaria->id,
            ]);

        $fail->assertRedirect(route('admin.grado-secciones.index'));
        $fail->assertSessionHas('error', 'El docente seleccionado ya está asignado como tutor en otra sección y no puede ser co-tutor.');
        $this->assertNull($gradoSeccionB->fresh()->cotutor_id);

        // Asignar a docenteLibre como co-tutor de 4to B -> éxito
        $ok = $this->actingAs($this->adminUser)
            ->patch(route('admin.grado-secciones.tutores', $gradoSeccionB), [
                'tutor_id' => null,
                'cotutor_id' => 'docente:' . $docenteLibre->id,
            ]);

        $ok->assertRedirect(route('admin.grado-secciones.index'));
        $this->assertEquals($docenteLibre->id, $gradoSeccionB->fresh()->cotutor_id);
    }

    public function test_personal_apoyo_crea_credenciales_y_cotutor_solo_puede_visualizar_no_subir_notas(): void
    {
        // 1. Registrar Psicóloga vía controlador -> debe crear cuenta User con clave inicial DNI
        $this->actingAs($this->adminUser)
            ->post(route('admin.personal-apoyo.store'), [
                'cargo' => 'Psicólogo(a)',
                'dni' => '77112233',
                'nombres' => 'Ana',
                'apellido_paterno' => 'Reyes',
                'apellido_materno' => 'Soto',
                'celular' => '987111222',
                'email' => '',
                'direccion' => '',
            ])
            ->assertRedirect(route('admin.docentes.index', ['tab' => 'personal']));

        $psicologa = PersonalApoyo::where('dni', '77112233')->firstOrFail();
        $this->assertNotNull($psicologa->user_id);
        $psicoUser = $psicologa->user;
        $this->assertEquals('personal_apoyo', $psicoUser->role->nombre);
        $this->assertTrue(Hash::check('77112233', $psicoUser->password));
        $this->assertTrue($psicoUser->must_change_password);
        $psicoUser->update(['must_change_password' => false]);

        // 2. Asignarla como co-tutora de gradoSeccion
        $this->gradoSeccion->update(['cotutor_personal_id' => $psicologa->id]);

        // Crear alumno, curso, competencia y nota en esa sección
        $curso = Curso::create(['nombre' => 'Matemática', 'nivel' => 'primaria', 'activo' => true]);
        $comp = Competencia::create(['curso_id' => $curso->id, 'nombre' => 'Resuelve problemas', 'orden' => 1]);
        $bim = Bimestre::create(['ano_lectivo_id' => $this->anoLectivo->id, 'numero' => 1, 'estado' => 'abierto']);
        $est = Estudiante::create([
            'dni' => '79999999',
            'codigo_estudiante' => 'EST-999',
            'apellido_paterno' => 'Vargas',
            'apellido_materno' => 'Cruz',
            'nombres' => 'Mateo',
            'nivel' => 'primaria',
        ]);
        Matricula::create([
            'estudiante_id' => $est->id,
            'grado_seccion_id' => $this->gradoSeccion->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);
        NotaBimestral::create([
            'estudiante_id' => $est->id,
            'curso_id' => $curso->id,
            'competencia_id' => $comp->id,
            'bimestre_id' => $bim->id,
            'nota' => 'AD',
        ]);

        // 3. Al iniciar sesión, /dashboard redirige a docente.dashboard y ve secciones asignadas (Co-tutor)
        $this->actingAs($psicoUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('docente.dashboard'));

        $this->actingAs($psicoUser)
            ->get(route('docente.dashboard'))
            ->assertOk()
            ->assertSee('REYES SOTO')
            ->assertSee('Secciones a cargo')
            ->assertDontSee('Importar Notas');

        $this->actingAs($psicoUser)
            ->get(route('docente.secciones'))
            ->assertOk()
            ->assertSee('Co-tutor (Solo Consulta)')
            ->assertSee('4to de Primaria');

        // 4. Puede visualizar estudiantes y notas de su sección
        $this->actingAs($psicoUser)
            ->get(route('docente.seccion.estudiantes', $this->gradoSeccion->id))
            ->assertOk()
            ->assertSee('VARGAS CRUZ, MATEO');

        $this->actingAs($psicoUser)
            ->get(route('docente.estudiante.notas', [$this->gradoSeccion->id, $est->id]))
            ->assertOk()
            ->assertSee('Resuelve problemas')
            ->assertSee('AD');

        // 5. NO puede subir Excel de notas (ni abrir /importar ni /preview ni /confirmar)
        $this->actingAs($psicoUser)->get(route('docente.importar'))->assertStatus(403);
        $this->actingAs($psicoUser)->post(route('docente.importar.preview'))->assertStatus(403);
        $this->actingAs($psicoUser)->post(route('docente.importar.confirmar'))->assertStatus(403);

        // 6. Tampoco puede ver una sección donde NO es co-tutora
        $otraSec = GradoSeccion::create([
            'grado_id' => $this->gradoSeccion->grado_id,
            'seccion_id' => Seccion::create(['nombre' => 'Z'])->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'activo' => true,
        ]);
        $this->actingAs($psicoUser)
            ->get(route('docente.seccion.estudiantes', $otraSec->id))
            ->assertStatus(403);

        // 7. Un docente co-tutor tampoco puede importar notas de su sección co-tutoreada
        $docLibreUser = User::create([
            'name' => 'Doc Cotutor',
            'email' => 'doccotutor@test.com',
            'dni' => '88112233',
            'password' => bcrypt('password'),
            'role_id' => $this->docentePrimaria->user->role_id,
        ]);
        $docLibre = Docente::create([
            'user_id' => $docLibreUser->id,
            'dni' => '88112233',
            'nombres' => 'JORGE',
            'apellido_paterno' => 'LUNA',
            'apellido_materno' => 'PAZ',
            'nivel' => 'primaria',
            'tipo' => 'polidocente',
            'activo' => true,
        ]);
        $this->gradoSeccion->update(['cotutor_personal_id' => null, 'cotutor_id' => $docLibre->id]);

        $this->actingAs($docLibreUser)
            ->get(route('docente.seccion.estudiantes', $this->gradoSeccion->id))
            ->assertOk();
        $this->actingAs($docLibreUser)
            ->get(route('docente.importar'))
            ->assertStatus(403);
    }
}
