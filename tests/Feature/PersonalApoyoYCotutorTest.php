<?php

namespace Tests\Feature;

use App\Models\AnoLectivo;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\PersonalApoyo;
use App\Models\Role;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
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
}
