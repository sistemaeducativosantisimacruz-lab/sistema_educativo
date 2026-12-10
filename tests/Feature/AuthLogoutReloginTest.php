<?php

namespace Tests\Feature;

use App\Models\AnoLectivo;
use App\Models\Docente;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthLogoutReloginTest extends TestCase
{
    private User $adminUser;
    private User $docenteUser;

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
            $table->string('email')->nullable()->unique();
            $table->string('dni')->nullable()->unique();
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('personal_apoyo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('cargo')->nullable();
            $table->boolean('activo')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('estudiantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('sexo', 1)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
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
            $table->string('cargo')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('anos_lectivos', function (Blueprint $table) {
            $table->id();
            $table->integer('anio');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('bimestres', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ano_lectivo_id');
            $table->integer('numero');
            $table->string('estado')->default('abierto');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->timestamps();
        });

        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id');
            $table->foreignId('grado_seccion_id');
            $table->foreignId('ano_lectivo_id');
            $table->string('estado')->default('matriculado');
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
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('mensualidades', function (Blueprint $table) {
            $table->id();
            $table->integer('mes');
            $table->integer('anio');
            $table->string('estado');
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

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        $adminRole = Role::create(['nombre' => 'admin']);
        $docenteRole = Role::create(['nombre' => 'docente']);
        AnoLectivo::create(['anio' => 2026, 'activo' => true]);

        $this->adminUser = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'dni' => '00000001',
            'password' => bcrypt('secret123'),
            'role_id' => $adminRole->id,
            'must_change_password' => false,
        ]);

        $this->docenteUser = User::create([
            'name' => 'Docente Test',
            'email' => 'docente@test.com',
            'dni' => '12345678',
            'password' => bcrypt('12345678'),
            'role_id' => $docenteRole->id,
            'must_change_password' => true,
        ]);

        Docente::create([
            'user_id' => $this->docenteUser->id,
            'dni' => '12345678',
            'apellido_paterno' => 'Castillo',
            'apellido_materno' => 'Chiroque',
            'nombres' => 'Neyma',
            'nivel' => 'primaria',
            'tipo' => 'polidocente',
            'es_entrevistador' => true,
            'activo' => true,
        ]);
    }

    public function test_logout_invalida_sesion_y_permite_relogueo_inmediato_con_otro_usuario(): void
    {
        // 1. Login como admin
        $loginPage = $this->get('/login');
        $loginPage->assertStatus(200);
        $this->assertStringContainsString('no-store', (string) $loginPage->headers->get('Cache-Control'));

        $respLogin1 = $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'secret123',
        ]);
        $respLogin1->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->adminUser);

        // Verificar que la sesión se guarda en DB y luego es eliminada al cerrar sesión
        $this->get('/admin/dashboard')->assertStatus(200);

        // 2. Logout: debe invalidar sesión y enviar directo a /login sin caché
        $respLogout = $this->post('/logout');
        $respLogout->assertRedirect('/login');
        $this->assertStringContainsString('no-store', (string) $respLogout->headers->get('Cache-Control'));
        $this->assertGuest();

        // 3. Re-login inmediato con docente (aun con must_change_password = true)
        $respLogin2 = $this->post('/login', [
            'email' => '12345678',
            'password' => '12345678',
        ]);
        $respLogin2->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->docenteUser);

        // Seguir flujo post-login del docente sin bloqueo forzado de cambio de contraseña
        $this->get('/dashboard')->assertRedirect('/docente/dashboard');
        $this->get('/docente/dashboard')->assertStatus(200);
        $this->get('/profile')->assertStatus(200);
    }

    public function test_docente_sin_correo_y_clave_inicial_puede_configurar_correo_y_contrasena_en_mi_perfil(): void
    {
        $docenteSinCorreo = User::create([
            'name' => 'PETTER CORREA TEST',
            'email' => null,
            'dni' => '40785161',
            'password' => Hash::make('40785161'),
            'role_id' => $this->docenteUser->role_id,
            'must_change_password' => true,
        ]);

        // Puede abrir Mi Perfil sin errores aun cuando email es null
        $this->actingAs($docenteSinCorreo)->get('/profile')->assertStatus(200);

        // Puede asignar su correo desde Mi Perfil
        $this->actingAs($docenteSinCorreo)
            ->patch('/profile', [
                'email' => 'petter.correa@colegio.edu.pe',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $docenteSinCorreo->refresh();
        $this->assertSame('petter.correa@colegio.edu.pe', $docenteSinCorreo->email);

        // Puede cambiar su contraseña desde Mi Perfil y limpia must_change_password
        $this->actingAs($docenteSinCorreo)
            ->put('/password', [
                'current_password' => '40785161',
                'password' => 'NuevaClave#2027',
                'password_confirmation' => 'NuevaClave#2027',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHasNoErrors();

        $docenteSinCorreo->refresh();
        $this->assertFalse((bool) $docenteSinCorreo->must_change_password);
        $this->assertTrue(Hash::check('NuevaClave#2027', $docenteSinCorreo->password));
    }

    public function test_login_ignora_intended_de_otro_rol_y_redirige_a_dashboard(): void
    {
        // Simular que url.intended quedó apuntando a /admin/dashboard antes de que entre un docente
        $respLogin = $this->withSession(['url.intended' => '/admin/dashboard'])
            ->post('/login', [
                'email' => '12345678',
                'password' => '12345678',
            ]);

        $respLogin->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($this->docenteUser);
    }
}
