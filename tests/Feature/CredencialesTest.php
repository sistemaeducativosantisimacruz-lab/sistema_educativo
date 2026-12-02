<?php

namespace Tests\Feature;

use App\Models\Directivo;
use App\Models\Docente;
use App\Models\Estudiante;
use App\Models\PersonalApoyo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CredencialesTest extends TestCase
{
    private User $adminUser;
    private User $directivoUser;
    private User $docenteUser;
    private User $estudianteUser;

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
            $table->timestamp('email_verified_at')->nullable();
            $table->string('dni')->nullable();
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->softDeletes();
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

        $adminRole = Role::create(['nombre' => 'admin']);
        $directivoRole = Role::create(['nombre' => 'directivo']);
        $docenteRole = Role::create(['nombre' => 'docente']);
        $estudianteRole = Role::create(['nombre' => 'estudiante']);

        $this->adminUser = User::create([
            'name' => 'Administrador Principal',
            'email' => 'admin@colegio.edu.pe',
            'dni' => '00000001',
            'password' => Hash::make('Admin123!'),
            'role_id' => $adminRole->id,
        ]);
        $this->adminUser->forceFill(['email_verified_at' => now()])->save();

        $this->directivoUser = User::create([
            'name' => 'Directora Elena',
            'email' => 'elena@colegio.edu.pe',
            'dni' => '22222222',
            'password' => Hash::make('22222222'),
            'role_id' => $directivoRole->id,
            'must_change_password' => false,
        ]);

        Directivo::create([
            'user_id' => $this->directivoUser->id,
            'dni' => '22222222',
            'nombres' => 'ELENA',
            'apellidos' => 'TORRES VERA',
            'cargo' => 'Director(a)',
            'activo' => true,
        ]);

        $this->docenteUser = User::create([
            'name' => 'Carlos Mendoza',
            'email' => '11111111@sistema.edu.pe',
            'dni' => '11111111',
            'password' => Hash::make('ClaveSecreta99'),
            'role_id' => $docenteRole->id,
            'must_change_password' => false,
        ]);

        Docente::create([
            'user_id' => $this->docenteUser->id,
            'dni' => '11111111',
            'nombres' => 'CARLOS',
            'apellido_paterno' => 'MENDOZA',
            'apellido_materno' => 'QUISPE',
            'nivel' => 'primaria',
            'tipo' => 'polidocente',
            'activo' => true,
        ]);

        $this->estudianteUser = User::create([
            'name' => 'Lucia Perez',
            'email' => '77777777',
            'dni' => '77777777',
            'password' => Hash::make('77777777'),
            'role_id' => $estudianteRole->id,
            'must_change_password' => true,
        ]);

        Estudiante::create([
            'user_id' => $this->estudianteUser->id,
            'dni' => '77777777',
            'codigo_estudiante' => 'EST-777',
            'nombres' => 'LUCIA',
            'apellido_paterno' => 'PEREZ',
            'apellido_materno' => 'GOMEZ',
            'nivel' => 'secundaria',
        ]);

        $personalRole = Role::create(['nombre' => 'personal_apoyo']);
        $personalUser = User::create([
            'name' => 'Marco Salas',
            'email' => null,
            'dni' => '55555555',
            'password' => Hash::make('55555555'),
            'role_id' => $personalRole->id,
            'must_change_password' => true,
        ]);

        PersonalApoyo::create([
            'user_id' => $personalUser->id,
            'dni' => '55555555',
            'nombres' => 'MARCO',
            'apellido_paterno' => 'SALAS',
            'apellido_materno' => 'RUIZ',
            'celular' => '999888777',
            'cargo' => 'CIST',
            'activo' => true,
        ]);
    }

    public function test_solo_admin_puede_ver_credenciales_con_cuatro_secciones(): void
    {
        // Directivo recibe 403
        $this->actingAs($this->directivoUser)
            ->get(route('admin.credenciales.index'))
            ->assertStatus(403);

        // Docente recibe 403
        $this->actingAs($this->docenteUser)
            ->get(route('admin.credenciales.index'))
            ->assertStatus(403);

        // Admin accede y ve las 4 secciones y los registros correspondientes
        $resp = $this->actingAs($this->adminUser)
            ->get(route('admin.credenciales.index'));

        $resp->assertOk()
            ->assertSee('Plana Docente')
            ->assertSee('Equipo Directivo')
            ->assertSee('Otro Personal')
            ->assertSee('Estudiantes')
            ->assertSee('11111111')
            ->assertSee('MENDOZA QUISPE, CARLOS')
            ->assertSee('Personalizada (cifrada)')
            ->assertSee('22222222')
            ->assertSee('55555555')
            ->assertSee('77777777')
            ->assertSee('Inicial (DNI)')
            ->assertSee('Sin correo registrado');
    }

    public function test_admin_recibe_codigo_y_puede_cambiar_contrasena_de_usuario_sin_correo(): void
    {
        Mail::fake();
        Cache::flush();

        // Enviar código OTP para estudiante sin correo real
        $otpResponse = $this->actingAs($this->adminUser)
            ->postJson(route('admin.credenciales.enviar-codigo'), [
                'user_id' => $this->estudianteUser->id,
            ]);

        $otpResponse->assertOk()
            ->assertJsonFragment([
                'message' => 'Código enviado correctamente al correo del administrador (admin@colegio.edu.pe).',
            ]);

        $cachedCode = Cache::get("admin_reset_otp_{$this->adminUser->id}_{$this->estudianteUser->id}");
        $this->assertNotNull($cachedCode);
        $this->assertEquals(6, strlen($cachedCode));

        // Código incorrecto es rechazado
        $failResp = $this->actingAs($this->adminUser)
            ->patch(route('admin.credenciales.update-password', $this->estudianteUser), [
                'tab' => 'estudiantes',
                'codigo' => '000000',
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ]);

        $failResp->assertRedirect(route('admin.credenciales.index', ['tab' => 'estudiantes']));
        $failResp->assertSessionHasErrors('codigo', null, 'credencialesPassword');
        $this->assertTrue(Hash::check('77777777', $this->estudianteUser->fresh()->password));

        // Código generado para estudiante NO sirve para otro usuario (ej. docenteUser)
        $crossUserFail = $this->actingAs($this->adminUser)
            ->patch(route('admin.credenciales.update-password', $this->docenteUser), [
                'tab' => 'docentes',
                'codigo' => $cachedCode,
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ]);

        $crossUserFail->assertSessionHasErrors('codigo', null, 'credencialesPassword');

        // Con código correcto actualiza la contraseña del estudiante
        $okResp = $this->actingAs($this->adminUser)
            ->patch(route('admin.credenciales.update-password', $this->estudianteUser), [
                'tab' => 'estudiantes',
                'codigo' => $cachedCode,
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ]);

        $okResp->assertRedirect(route('admin.credenciales.index', ['tab' => 'estudiantes']));
        $okResp->assertSessionHas('success');

        $updatedStudent = $this->estudianteUser->fresh();
        $this->assertTrue(Hash::check('NuevaClave123', $updatedStudent->password));
        $this->assertFalse($updatedStudent->must_change_password);
        $this->assertNull(Cache::get("admin_reset_otp_{$this->adminUser->id}_{$this->estudianteUser->id}"));
    }

    public function test_admin_sin_correo_verificado_no_puede_generar_codigo(): void
    {
        $this->adminUser->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($this->adminUser)
            ->postJson(route('admin.credenciales.enviar-codigo'), [
                'user_id' => $this->estudianteUser->id,
            ])
            ->assertStatus(403)
            ->assertJsonStructure(['error']);
    }

    public function test_busqueda_independiente_en_credenciales(): void
    {
        $resp = $this->actingAs($this->adminUser)
            ->get(route('admin.credenciales.index', [
                'tab' => 'estudiantes',
                'search_estudiantes' => '77777777',
            ]));

        $resp->assertOk()
            ->assertSee('PEREZ GOMEZ, LUCIA');
    }
}
