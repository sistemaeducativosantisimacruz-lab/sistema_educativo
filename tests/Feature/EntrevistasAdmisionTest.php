<?php

namespace Tests\Feature;

use App\Models\AnoLectivo;
use App\Models\Apoderado;
use App\Models\Bimestre;
use App\Models\Directivo;
use App\Models\Docente;
use App\Models\EntrevistaAdmision;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\MovimientoMatricula;
use App\Models\Role;
use App\Models\Seccion;
use App\Models\User;
use App\Services\EntrevistaImportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EntrevistasAdmisionTest extends TestCase
{
    private User $adminUser;
    private User $docenteUser1;
    private User $docenteUser2;
    private AnoLectivo $anoLectivo;
    private GradoSeccion $gradoSeccion;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Definir tablas mínimas en SQLite en memoria
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('dni')->nullable()->unique();
            $table->string('password');
            $table->foreignId('role_id')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('curso_id')->nullable();
            $table->string('nivel', 20)->nullable();
            $table->string('tipo', 30)->nullable();
            $table->string('dni', 15)->nullable();
            $table->string('celular', 30)->nullable();
            $table->string('apellido_paterno')->nullable();
            $table->string('apellido_materno')->nullable();
            $table->string('nombres')->nullable();
            $table->boolean('es_entrevistador')->default(false);
            $table->timestamps();
        });

        Schema::create('directivos', function (Blueprint $table) {
            $table->id();
            $table->string('dni', 8)->unique();
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('cargo', 60);
            $table->string('telefono', 20)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('email', 100)->nullable();
            $table->foreignId('user_id')->nullable();
            $table->boolean('activo')->default(true);
            $table->boolean('es_entrevistador')->default(false);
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
            $table->string('estado')->default('cerrado');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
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
            $table->string('apellido_paterno');
            $table->string('apellido_materno')->nullable();
            $table->string('nombres');
            $table->date('fecha_nacimiento');
            $table->char('sexo', 1)->default('M');
            $table->string('nivel', 20)->default('primaria');
            $table->string('estado', 20)->default('matriculado');
            $table->string('codigo_estudiante')->nullable();
            $table->string('colegio_inicial')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('apoderados', function (Blueprint $table) {
            $table->id();
            $table->string('estudiante_dni', 15);
            $table->string('parentesco', 50)->default('APODERADO');
            $table->string('dni', 15)->nullable();
            $table->string('nombres');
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

        Schema::create('entrevistas_admision', function (Blueprint $table) {
            $table->id();
            $table->integer('ano_lectivo_postula')->default(2027);
            $table->string('nivel', 20)->default('primaria');
            $table->string('grado_postula', 50);
            $table->string('estudiante_dni', 15)->index();
            $table->string('estudiante_nombres', 100);
            $table->string('estudiante_apellido_paterno', 100)->nullable();
            $table->string('estudiante_apellido_materno', 100)->nullable();
            $table->char('estudiante_sexo', 1)->nullable();
            $table->date('estudiante_fecha_nacimiento')->nullable();
            $table->string('colegio_procedencia', 150)->nullable();
            $table->string('padre_dni', 15)->nullable();
            $table->string('padre_nombres', 150)->nullable();
            $table->string('padre_telefono', 25)->nullable();
            $table->string('padre_ocupacion', 100)->nullable();
            $table->string('padre_grado_estudios', 100)->nullable();
            $table->text('padre_domicilio')->nullable();
            $table->string('madre_dni', 15)->nullable();
            $table->string('madre_nombres', 150)->nullable();
            $table->string('madre_telefono', 25)->nullable();
            $table->string('madre_ocupacion', 100)->nullable();
            $table->string('madre_grado_estudios', 100)->nullable();
            $table->text('madre_domicilio')->nullable();
            $table->string('apoderado_dni', 15)->nullable();
            $table->string('apoderado_nombres', 150)->nullable();
            $table->string('apoderado_telefono', 25)->nullable();
            $table->string('apoderado_ocupacion', 100)->nullable();
            $table->string('apoderado_grado_estudios', 100)->nullable();
            $table->text('apoderado_domicilio')->nullable();
            $table->string('apoderado_parentesco', 50)->nullable();
            $table->json('respuestas_cuestionario')->nullable();
            $table->json('hermanos_datos')->nullable();
            $table->foreignId('docente_entrevistador_id')->nullable();
            $table->date('fecha_entrevista')->nullable();
            $table->string('resultado_conformidad', 50)->nullable()->default(null);
            $table->string('estado', 30)->default('nuevo_ingresante');
            $table->string('estado_entrevista', 30)->default('completada');
            $table->text('observaciones')->nullable();
            $table->foreignId('estudiante_id')->nullable();
            $table->foreignId('matricula_id')->nullable();
            $table->foreignId('grado_seccion_asignada_id')->nullable();
            $table->string('archivo_excel_origen', 255)->nullable();
            $table->timestamps();
        });

        // 2. Poblar datos básicos
        $adminRole = Role::create(['nombre' => 'admin', 'descripcion' => 'Administrador']);
        $docenteRole = Role::create(['nombre' => 'docente', 'descripcion' => 'Docente']);
        Role::create(['nombre' => 'estudiante', 'descripcion' => 'Estudiante']);

        $this->adminUser = User::create([
            'name' => 'Director Admin',
            'email' => 'admin@santacruz.edu.pe',
            'dni' => '10000001',
            'password' => bcrypt('password'),
            'role_id' => $adminRole->id,
            'must_change_password' => false,
        ]);

        $this->docenteUser1 = User::create([
            'name' => 'Prof. María Entrevistadora',
            'email' => 'maria@santacruz.edu.pe',
            'dni' => '20000001',
            'password' => bcrypt('password'),
            'role_id' => $docenteRole->id,
            'must_change_password' => false,
        ]);
        Docente::create([
            'user_id' => $this->docenteUser1->id,
            'nombres' => 'María',
            'apellido_paterno' => 'Entrevistadora',
            'dni' => '20000001',
            'es_entrevistador' => true,
        ]);

        $this->docenteUser2 = User::create([
            'name' => 'Prof. Carlos Entrevistador',
            'email' => 'carlos@santacruz.edu.pe',
            'dni' => '20000002',
            'password' => bcrypt('password'),
            'role_id' => $docenteRole->id,
            'must_change_password' => false,
        ]);
        Docente::create([
            'user_id' => $this->docenteUser2->id,
            'nombres' => 'Carlos',
            'apellido_paterno' => 'Entrevistador',
            'dni' => '20000002',
            'es_entrevistador' => true,
        ]);

        $this->anoLectivo = AnoLectivo::create([
            'anio' => 2027,
            'activo' => true,
        ]);

        for ($i = 1; $i <= 4; $i++) {
            Bimestre::create([
                'ano_lectivo_id' => $this->anoLectivo->id,
                'numero' => $i,
                'estado' => 'cerrado',
            ]);
        }

        $grado = Grado::create([
            'nombre' => '1° Primaria',
            'nivel' => 'primaria',
            'orden' => 1,
        ]);

        $seccion = Seccion::create(['nombre' => 'A']);

        $this->gradoSeccion = GradoSeccion::create([
            'grado_id' => $grado->id,
            'seccion_id' => $seccion->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'activo' => true,
        ]);
    }

    public function test_admin_puede_ver_index_de_admision(): void
    {
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '78901234',
            'estudiante_nombres' => 'SEBASTIAN',
            'estudiante_apellido_paterno' => 'MENDOZA',
            'estudiante_apellido_materno' => 'ROJAS',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.admision.index'));

        $response->assertStatus(200);
        $response->assertSee('Admisión e Ingresantes 2027');
        $response->assertSee('MENDOZA ROJAS, SEBASTIAN');
        $response->assertSee('78901234');
        $response->assertSee('CONFORME');
        $response->assertSee('Nuevo Ingresante');
    }

    public function test_docente_ve_solo_sus_propias_entrevistas(): void
    {
        // Entrevista de docente 1
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '78901234',
            'estudiante_nombres' => 'ALUMNO DE MARIA',
            'estudiante_apellido_paterno' => 'GARCIA',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        // Entrevista de docente 2
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '11223344',
            'estudiante_nombres' => 'ALUMNO DE CARLOS',
            'estudiante_apellido_paterno' => 'LOPEZ',
            'docente_entrevistador_id' => $this->docenteUser2->id,
        ]);

        // Docente 1 ingresa a su panel
        $responseDocente1 = $this->actingAs($this->docenteUser1)->get(route('docente.admision.index'));
        $responseDocente1->assertStatus(200);
        $responseDocente1->assertSee('ALUMNO DE MARIA');
        $responseDocente1->assertDontSee('ALUMNO DE CARLOS');

        // Docente 2 ingresa a su panel
        $responseDocente2 = $this->actingAs($this->docenteUser2)->get(route('docente.admision.index'));
        $responseDocente2->assertStatus(200);
        $responseDocente2->assertSee('ALUMNO DE CARLOS');
        $responseDocente2->assertDontSee('ALUMNO DE MARIA');
    }

    public function test_docente_no_puede_ver_detalle_de_entrevista_ajena(): void
    {
        $entrevistaDocente2 = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '99887766',
            'estudiante_nombres' => 'POSTULANTE PRIVADO',
            'docente_entrevistador_id' => $this->docenteUser2->id,
        ]);

        $response = $this->actingAs($this->docenteUser1)->get(route('docente.admision.show', $entrevistaDocente2));
        $response->assertStatus(403);
    }

    public function test_descarga_plantilla_retorna_stream_valido(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.admision.plantilla', ['nivel' => 'primaria']));

        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type'), 'spreadsheet') || str_contains($response->headers->get('content-type'), 'octet-stream'));
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('Ficha_Entrevista_Admision_2027_Primaria.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_nuevo_postulante_esta_aislado_de_listas_matriculados(): void
    {
        $entrevista = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '77665544',
            'estudiante_nombres' => 'DIEGO ARMANDO',
            'estudiante_apellido_paterno' => 'MARADONA',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);

        // No debe existir registro en matriculas
        $this->assertDatabaseMissing('matriculas', [
            'ano_lectivo_id' => $this->anoLectivo->id,
        ]);

        // No debe existir en la tabla estudiantes oficial
        $this->assertDatabaseMissing('estudiantes', [
            'dni' => '77665544',
        ]);

        $this->assertEquals('nuevo_ingresante', $entrevista->estado);
    }

    public function test_admin_puede_matricular_postulante_creando_estudiante_apoderado_y_matricula(): void
    {
        $entrevista = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76543210',
            'estudiante_nombres' => 'MATEO ALESSANDRO',
            'estudiante_apellido_paterno' => 'TORRES',
            'estudiante_apellido_materno' => 'DEL SOLAR',
            'estudiante_fecha_nacimiento' => '2020-03-15',
            'colegio_procedencia' => 'Cuna Jardín Los Angelitos',
            'padre_dni' => '40506070',
            'padre_nombres' => 'ROBERTO TORRES',
            'padre_telefono' => '998877665',
            'padre_ocupacion' => 'INGENIERO',
            'madre_dni' => '40506071',
            'madre_nombres' => 'CARLA DEL SOLAR',
            'madre_telefono' => '998877666',
            'apoderado_dni' => '40506070',
            'apoderado_nombres' => 'ROBERTO TORRES',
            'apoderado_telefono' => '998877665',
            'apoderado_parentesco' => 'PADRE',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('admin.admision.matricular', $entrevista), [
            'grado_seccion_id' => $this->gradoSeccion->id,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Verificar que el postulante cambió de estado
        $entrevista->refresh();
        $this->assertEquals('matriculado', $entrevista->estado);
        $this->assertNotNull($entrevista->estudiante_id);
        $this->assertNotNull($entrevista->matricula_id);
        $this->assertEquals($this->gradoSeccion->id, $entrevista->grado_seccion_asignada_id);

        // Verificar tabla estudiantes
        $this->assertDatabaseHas('estudiantes', [
            'id' => $entrevista->estudiante_id,
            'dni' => '76543210',
            'nombres' => 'MATEO ALESSANDRO',
            'apellido_paterno' => 'TORRES',
            'apellido_materno' => 'DEL SOLAR',
            'estado' => 'matriculado',
        ]);

        // Verificar tabla users creada para el estudiante
        $this->assertDatabaseHas('users', [
            'dni' => '76543210',
            'email' => '76543210@santacruz.edu.pe',
        ]);

        // Verificar tabla matriculas
        $this->assertDatabaseHas('matriculas', [
            'id' => $entrevista->matricula_id,
            'estudiante_id' => $entrevista->estudiante_id,
            'grado_seccion_id' => $this->gradoSeccion->id,
            'estado' => 'matriculado',
        ]);

        // Verificar apoderados
        $this->assertDatabaseHas('apoderados', [
            'estudiante_dni' => '76543210',
            'dni' => '40506070',
            'parentesco' => 'PADRE',
        ]);
        $this->assertDatabaseHas('apoderados', [
            'estudiante_dni' => '76543210',
            'dni' => '40506071',
            'parentesco' => 'MADRE',
        ]);
    }

    public function test_servicio_separador_de_nombres_apellidos(): void
    {
        $service = new EntrevistaImportService();

        // Caso 1: Con coma "Apellidos, Nombres"
        [$n1, $p1, $m1] = $service->separarNombresApellidos('Flores Quispe, Andrea Nicole');
        $this->assertEquals('Andrea Nicole', $n1);
        $this->assertEquals('Flores', $p1);
        $this->assertEquals('Quispe', $m1);

        // Caso 2: Formato natural de 4 palabras
        [$n2, $p2, $m2] = $service->separarNombresApellidos('Lucas Matias Fernandez Rios');
        $this->assertEquals('Lucas Matias', $n2);
        $this->assertEquals('Fernandez', $p2);
        $this->assertEquals('Rios', $m2);

        // Caso 3: Formato de 3 palabras
        [$n3, $p3, $m3] = $service->separarNombresApellidos('Carlos Ramos Diaz');
        $this->assertEquals('Carlos', $n3);
        $this->assertEquals('Ramos', $p3);
        $this->assertEquals('Diaz', $m3);
    }

    public function test_importacion_archivo_excel_real_de_entrevista(): void
    {
        $realExcelPath = 'C:/Users/gadie/.gemini/antigravity/brain/65b33ff3-cda3-4d15-ae76-907badb7d685/.user_uploaded/media_1794240766212_b1400a82.xlsx';
        if (!file_exists($realExcelPath)) {
            $this->markTestSkipped('Archivo real no encontrado en el entorno.');
        }

        // Cargar la plantilla real y llenarla con datos de un postulante de prueba
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($realExcelPath);
        $sheet = $spreadsheet->getSheetByName('Ficha');
        $sheet->setCellValue('C7', '1° Primaria');
        $sheet->setCellValue('C9', 'QUISPE MAMANI, THIAGO VALENTINO');
        $sheet->setCellValue('C10', '2020-05-12');
        $sheet->setCellValue('C11', '74829103');
        $sheet->setCellValue('C12', 'CARLOS QUISPE');
        $sheet->setCellValue('C13', '40506071');
        $sheet->setCellValue('C17', '987654321');
        $sheet->setCellValue('C18', 'MARIA MAMANI');
        $sheet->setCellValue('C19', '40506072');
        $sheet->setCellValue('C80', 'CONFORME');

        $tempFile = tempnam(sys_get_temp_dir(), 'test_entrevista_') . '.xlsx';
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($tempFile);

        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempFile,
            'Ficha_Entrevista_Padres_Primaria_2027.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $service = new EntrevistaImportService();
        $resultado = $service->importarFicha($uploadedFile, $this->docenteUser1->id, 2027);

        $this->assertEquals('74829103', $resultado['dni']);
        $this->assertEquals('CONFORME', $resultado['conformidad']);

        $this->assertDatabaseHas('entrevistas_admision', [
            'id' => $resultado['id'],
            'estudiante_dni' => '74829103',
            'estudiante_apellido_paterno' => 'QUISPE',
            'estudiante_apellido_materno' => 'MAMANI',
            'estudiante_nombres' => 'THIAGO VALENTINO',
            'padre_nombres' => 'CARLOS QUISPE',
            'padre_dni' => '40506071',
            'madre_nombres' => 'MARIA MAMANI',
            'ano_lectivo_postula' => 2027,
            'estado' => 'nuevo_ingresante',
        ]);

        if (file_exists($tempFile)) {
            @unlink($tempFile);
        }
    }

    public function test_descarga_plantilla_secundaria_retorna_stream_valido(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.admision.plantilla', ['nivel' => 'secundaria']));

        $response->assertStatus(200);
        $this->assertStringContainsString('Ficha_Entrevista_Admision_2027_Secundaria.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_importacion_ficha_secundaria_guarda_cuestionario_completo(): void
    {
        $templatePath = resource_path('templates/plantilla_entrevista_secundaria_2027.xlsx');
        if (!file_exists($templatePath)) {
            $this->markTestSkipped('Plantilla de secundaria no encontrada.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('Ficha');

        // Llenar datos de prueba para Secundaria (sin columna F, solo columna C)
        $sheet->setCellValue('C7', '1° Secundaria');
        $sheet->setCellValue('C9', 'NAVARRO CASTILLO, MATIAS ADRIAN');
        $sheet->setCellValue('C10', 'Masculino');
        $sheet->setCellValue('C11', '2014-07-22');
        $sheet->setCellValue('C12', '72345678');
        $sheet->setCellValue('C13', 'PEDRO NAVARRO');
        $sheet->setCellValue('C14', '42345678');
        $sheet->setCellValue('C18', '976543210');
        $sheet->setCellValue('C19', 'LUCIA CASTILLO');
        $sheet->setCellValue('C20', '42345679');
        $sheet->setCellValue('C25', 'ROSA DIAZ');
        $sheet->setCellValue('C26', 'Tía');
        $sheet->setCellValue('C27', '45556677');
        $sheet->setCellValue('C44', 'Sí'); // sacramento_confirmacion (exclusivo de secundaria)
        $sheet->setCellValue('C72', 'Sí'); // compromiso pago S/ 50.00
        $sheet->setCellValue('C83', 'CONFORME');
        $sheet->setCellValue('C84', '2026-11-20');

        $tempFile = tempnam(sys_get_temp_dir(), 'test_sec_') . '.xlsx';
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($tempFile);

        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempFile,
            'Ficha_Entrevista_Padres_Secundaria_2027.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $service = new EntrevistaImportService();
        $resultado = $service->importarFicha($uploadedFile, $this->docenteUser1->id, 2027);

        $this->assertEquals('72345678', $resultado['dni']);
        $this->assertEquals('CONFORME', $resultado['conformidad']);

        $entrevista = EntrevistaAdmision::findOrFail($resultado['id']);
        $this->assertEquals('secundaria', $entrevista->nivel);
        $this->assertEquals('M', $entrevista->estudiante_sexo);
        $this->assertEquals('TÍA', $entrevista->apoderado_parentesco);
        $this->assertStringContainsString('Secundaria', $entrevista->grado_postula);
        $this->assertArrayHasKey('sacramento_confirmacion', $entrevista->respuestas_cuestionario);
        $this->assertEquals('Sí', $entrevista->respuestas_cuestionario['sacramento_confirmacion']);
        $this->assertEquals('Sí', $entrevista->respuestas_cuestionario['compromiso_pago'] ?? null);

        if (file_exists($tempFile)) {
            @unlink($tempFile);
        }
    }

    public function test_docente_sin_rol_entrevistador_recibe_403(): void
    {
        $roleDocente = Role::where('nombre', 'docente')->first();
        $docenteSinRol = User::create([
            'name' => 'Prof. Juan Regular',
            'email' => 'juan@santacruz.edu.pe',
            'dni' => '20000099',
            'password' => bcrypt('password'),
            'role_id' => $roleDocente->id,
            'must_change_password' => false,
        ]);
        Docente::create([
            'user_id' => $docenteSinRol->id,
            'nombres' => 'Juan',
            'apellido_paterno' => 'Regular',
            'dni' => '20000099',
            'es_entrevistador' => false,
        ]);

        $response = $this->actingAs($docenteSinRol)->get(route('docente.admision.index'));
        $response->assertStatus(403);
    }

    public function test_admin_puede_asignar_y_revocar_rol_entrevistador_a_docente(): void
    {
        $docente = Docente::where('dni', '20000001')->first();
        $this->assertTrue((bool)$docente->es_entrevistador);

        // Revocar
        $response = $this->actingAs($this->adminUser)->postJson(route('admin.admision.docentes.toggle', $docente));
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'es_entrevistador' => false,
        ]);

        $docente->refresh();
        $this->assertFalse((bool)$docente->es_entrevistador);

        // Volver a asignar
        $response2 = $this->actingAs($this->adminUser)->postJson(route('admin.admision.docentes.toggle', $docente));
        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'es_entrevistador' => true,
        ]);

        $docente->refresh();
        $this->assertTrue((bool)$docente->es_entrevistador);
    }

    public function test_buscar_estudiantes_retorna_datos_y_siguiente_grado(): void
    {
        $grado2 = Grado::create([
            'nombre' => '2° Primaria',
            'nivel' => 'primaria',
            'orden' => 2,
        ]);

        $estudiante = Estudiante::create([
            'dni' => '71112233',
            'nombres' => 'Alejandro',
            'apellido_paterno' => 'Castillo',
            'apellido_materno' => 'Navarro',
            'fecha_nacimiento' => '2018-04-10',
            'sexo' => 'M',
            'nivel' => 'primaria',
            'estado' => 'matriculado',
        ]);

        $seccion1 = GradoSeccion::first();
        Matricula::create([
            'estudiante_id' => $estudiante->id,
            'grado_seccion_id' => $seccion1->id,
            'ano_lectivo_id' => 1,
            'estado' => 'matriculado',
        ]);

        $response = $this->actingAs($this->adminUser)->getJson(route('admin.admision.buscar-estudiantes', ['q' => 'Castillo']));
        $response->assertStatus(200);
        $data = $response->json();
        $this->assertNotEmpty($data);
        $this->assertEquals('71112233', $data[0]['dni']);
        $this->assertEquals('M', $data[0]['sexo']);
        $this->assertEquals('2° Primaria', $data[0]['grado_siguiente']);
        $this->assertEquals(2028, $data[0]['ano_siguiente']);
        $this->assertTrue($data[0]['es_continuidad']);
    }

    public function test_guardar_progreso_en_linea_aplica_regla_de_genero_y_multichecks(): void
    {
        $payload = [
            'estudiante_dni' => '79998877',
            'estudiante_nombres' => 'Lucas Mateo',
            'estudiante_apellido_paterno' => 'Gómez',
            'estudiante_apellido_materno' => 'Pérez',
            'estudiante_sexo' => 'M',
            'estudiante_fecha_nacimiento' => '2019-03-15',
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'ano_lectivo_postula' => 2026,
            'padre_nombres' => 'Carlos Gómez',
            'padre_dni' => '10203040',
            'padre_grado_estudios' => 'Sin estudios',
            'madreGradoEstudios' => 'Superior universitario completo',
            'apoderado_grado_estudios' => 'Técnico incompleto',
            'vive_con' => ['Papá', 'Mamá', 'Tíos'],
            'eucaristia_dia' => ['Sábados', 'Domingos'],
            'hermanos_en_ie' => 'Sí',
            'hermanos_datos' => [
                ['dni' => '71112233', 'nombre' => 'Alejandro Castillo', 'grado' => '1ro Primaria A']
            ],
            'norma_corte_cabello' => 'Sí',
            'resultado_conformidad' => 'CONFORME',
        ];

        $response = $this->actingAs($this->adminUser)->postJson(route('admin.admision.guardar-en-linea'), $payload);
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'ano_lectivo_postula' => 2026,
        ]);
        $response->assertSessionHas('filtro_ano_postula', '2026');

        $entrevista = EntrevistaAdmision::where('estudiante_dni', '79998877')->first();
        $this->assertNotNull($entrevista);
        $this->assertEquals('en_progreso', $entrevista->estado_entrevista);
        $this->assertEquals('M', $entrevista->estudiante_sexo);
        $this->assertEquals('Papá, Mamá, Tíos', $entrevista->respuestas_cuestionario['vive_con']);
        $this->assertEquals('Sábados, Domingos', $entrevista->respuestas_cuestionario['eucaristia_dia']);
        // Regla: corte de cabello 'Sí', y cabello trenzado 'No aplica' para varones
        $this->assertEquals('Sí', $entrevista->respuestas_cuestionario['norma_corte_cabello']);
        $this->assertEquals('No aplica', $entrevista->respuestas_cuestionario['norma_cabello_trenzado']);
        // Grado de estudios
        $this->assertEquals('Sin estudios', $entrevista->padre_grado_estudios);
        $this->assertEquals('Superior universitario completo', $entrevista->madre_grado_estudios);
        $this->assertEquals('Técnico incompleto', $entrevista->apoderado_grado_estudios);
        // Detalle de hermanos
        $this->assertCount(1, $entrevista->hermanos_datos);
    }

    public function test_registrar_y_cerrar_entrevista_en_linea(): void
    {
        $entrevista = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2026,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '78881122',
            'estudiante_nombres' => 'Valeria',
            'estudiante_apellido_paterno' => 'Mendoza',
            'estudiante_apellido_materno' => 'Flores',
            'estudiante_sexo' => 'F',
            'estado_entrevista' => 'en_progreso',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        $payload = [
            'entrevista_id' => $entrevista->id,
            'estudiante_dni' => '78881122',
            'estudiante_nombres' => 'Valeria',
            'estudiante_apellido_paterno' => 'Mendoza',
            'estudiante_apellido_materno' => 'Flores',
            'estudiante_sexo' => 'F',
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'ano_lectivo_postula' => 2026,
            'padre_nombres' => 'Juan Mendoza',
            'resultado_conformidad' => 'CONFORME',
            'vive_con' => 'Papá, Mamá',
            'hermanos_en_ie' => 'No',
            'acuerdo_comunion' => 'Sí',
            'sacramento_bautizo' => 'Sí',
            'sacramento_eucaristia' => 'Sí',
            'eucaristia_importante' => 'Sí',
            'padres_casados' => 'Sí',
            'enfermedad' => 'No',
            'norma_horario' => 'Sí',
            'norma_cabello_trenzado' => 'Sí',
            'norma_uniforme' => 'Sí',
            'norma_asistencia' => 'Sí',
            'compromiso_pago' => 'Sí',
            'oblig_reuniones_aula' => 'Sí',
            'oblig_atencion_padres' => 'Sí',
            'oblig_escuela_padres' => 'Sí',
            'oblig_conservacion' => 'Sí',
            'oblig_multa_apafa' => 'Sí',
            'acuerdo_integracion_aulas' => 'Sí',
            'autoriza_comunicacion' => 'Sí',
            'autoriza_fotos_videos' => 'Sí',
            'autoriza_atencion_medica' => 'Sí',
            'autoriza_regresa_solo' => 'No',
            'recoge_nombre' => 'Rosa Flores',
        ];

        $response = $this->actingAs($this->docenteUser1)->postJson(
            route('docente.admision.cerrar', $entrevista),
            $payload
        );
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $entrevista->refresh();
        $this->assertEquals('completada', $entrevista->estado_entrevista);
        // Para mujeres: cabello trenzado 'Sí', y corte escolar 'No aplica'
        $this->assertEquals('Sí', $entrevista->respuestas_cuestionario['norma_cabello_trenzado']);
        $this->assertEquals('No aplica', $entrevista->respuestas_cuestionario['norma_corte_cabello']);
    }

    public function test_no_permite_conformidad_si_hay_campos_sin_marcar(): void
    {
        $entrevista = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2026,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '78889900',
            'estudiante_nombres' => 'Lucas',
            'estudiante_apellido_paterno' => 'Paredes',
            'estudiante_sexo' => 'M',
            'estado_entrevista' => 'en_progreso',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        $payloadIncompleto = [
            'entrevista_id' => $entrevista->id,
            'estudiante_dni' => '78889900',
            'estudiante_nombres' => 'Lucas',
            'estudiante_apellido_paterno' => 'Paredes',
            'estudiante_sexo' => 'M',
            'resultado_conformidad' => 'CONFORME',
            // Omitimos intencionalmente el resto de campos
        ];

        $response = $this->actingAs($this->docenteUser1)->postJson(
            route('docente.admision.cerrar', $entrevista),
            $payloadIncompleto
        );

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertStringContainsString('No se puede dar CONFORMIDAD si aún hay campos obligatorios sin marcar', $response->json('mensaje'));
    }

    public function test_matricular_postulante_respeta_sexo_y_promocion(): void
    {
        $entrevista = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2026,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '71122334',
            'estudiante_nombres' => 'Camila',
            'estudiante_apellido_paterno' => 'Suarez',
            'estudiante_apellido_materno' => 'Paredes',
            'estudiante_sexo' => 'F',
            'padre_nombres' => 'Carlos Suarez',
            'padre_dni' => '09988771',
            'estado_entrevista' => 'completada',
            'resultado_conformidad' => 'CONFORME',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        $service = app(EntrevistaImportService::class);
        $result = $service->matricularPostulante($entrevista, $this->gradoSeccion->id, $this->anoLectivo->id);

        $this->assertIsArray($result);
        $estudiante = Estudiante::find($result['estudiante_id']);
        $this->assertNotNull($estudiante);
        $this->assertEquals('71122334', $estudiante->dni);
        $this->assertEquals('F', $estudiante->sexo);
    }

    public function test_guardar_entrevista_con_multiples_personas_autorizadas_a_recoger(): void
    {
        $payload = [
            'estudiante_dni' => '79991122',
            'estudiante_nombres' => 'Mateo',
            'estudiante_apellido_paterno' => 'Castillo',
            'estudiante_apellido_materno' => 'Vargas',
            'estudiante_sexo' => 'M',
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'ano_lectivo_postula' => 2026,
            'padre_nombres' => 'Hernán Castillo',
            'autoriza_regresa_solo' => 'No',
            'personas_recogen' => [
                [
                    'nombre' => 'ROSA FLORES',
                    'parentesco' => 'ABUELA',
                    'dni' => '11223344'
                ],
                [
                    'nombre' => 'CARLOS MENDOZA',
                    'parentesco' => 'TÍO',
                    'dni' => '55667788'
                ]
            ],
        ];

        $response = $this->actingAs($this->adminUser)->postJson(route('admin.admision.guardar-en-linea'), $payload);
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'ano_lectivo_postula' => 2026,
        ]);
        $response->assertSessionHas('filtro_ano_postula', '2026');

        $entrevista = EntrevistaAdmision::where('estudiante_dni', '79991122')->first();
        $this->assertNotNull($entrevista);
        $this->assertEquals('No', $entrevista->respuestas_cuestionario['autoriza_regresa_solo']);
        $this->assertCount(2, $entrevista->respuestas_cuestionario['personas_recogen']);
        $this->assertStringContainsString('ROSA FLORES', $entrevista->respuestas_cuestionario['recoge_nombre']);
        $this->assertStringContainsString('CARLOS MENDOZA', $entrevista->respuestas_cuestionario['recoge_nombre']);
        $this->assertStringContainsString('11223344', $entrevista->respuestas_cuestionario['recoge_dni']);
        $this->assertStringContainsString('55667788', $entrevista->respuestas_cuestionario['recoge_dni']);
    }

    public function test_no_se_puede_matricular_continuidad_si_los_cuatro_bimestres_del_ano_activo_no_estan_cerrados(): void
    {
        // Reabrir el 4to bimestre del año activo (2027) para simular año lectivo aún en curso
        Bimestre::where('ano_lectivo_id', $this->anoLectivo->id)->where('numero', 4)->update(['estado' => 'abierto']);

        $entrevistaContinuidad = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2028,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '99887766',
            'estudiante_nombres' => 'POSTULANTE CONTINUIDAD',
            'estado' => 'nuevo_ingresante',
        ]);

        // 1. Intentar matricular continuidad (2028 > 2027) mediante controlador: debe ser bloqueado y redirigir con error
        $response = $this->actingAs($this->adminUser)->from(route('admin.admision.index'))->post(route('admin.admision.matricular', $entrevistaContinuidad), [
            'grado_seccion_id' => $this->gradoSeccion->id,
        ]);

        $response->assertRedirect(route('admin.admision.index'));
        $response->assertSessionHas('error');
        $this->assertEquals('nuevo_ingresante', $entrevistaContinuidad->fresh()->estado);

        // 2. Intentar matricular continuidad mediante servicio: debe lanzar excepción impidiendo la operación
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('La opción de matricular está bloqueada');
        app(EntrevistaImportService::class)->matricularPostulante($entrevistaContinuidad, $this->gradoSeccion->id, $this->anoLectivo->id);
    }

    public function test_si_permite_matricular_ano_activo_con_bimestres_abiertos_y_muestra_estado_correcto_en_vista(): void
    {
        // Simular año lectivo activo 2027 con bimestre 4 aún abierto
        Bimestre::where('ano_lectivo_id', $this->anoLectivo->id)->where('numero', 4)->update(['estado' => 'abierto']);

        $entrevistaActual = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76655443',
            'estudiante_nombres' => 'INGRESANTE ACTUAL',
            'estudiante_apellido_paterno' => 'ROJAS',
            'estudiante_apellido_materno' => 'PAZ',
            'estado' => 'nuevo_ingresante',
            'resultado_conformidad' => 'CONFORME',
        ]);

        $entrevistaContinuidad = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2028,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76655444',
            'estudiante_nombres' => 'POSTULANTE FUTURO',
            'estudiante_apellido_paterno' => 'LUNA',
            'estudiante_apellido_materno' => 'VEGA',
            'estado' => 'nuevo_ingresante',
            'resultado_conformidad' => 'CONFORME',
        ]);

        // En la vista filtrada al año activo (2027), debe habilitar el botón openAssign y no mostrar banner de bloqueo
        $vistaActual = $this->actingAs($this->adminUser)->get(route('admin.admision.index', ['ano_postula' => 2027]));
        $vistaActual->assertStatus(200);
        $vistaActual->assertSee('openAssign(', false);
        $vistaActual->assertDontSee('Matrícula de Continuidad');

        // En la vista filtrada al año de continuidad (2028), debe mostrar bloqueo y aviso de bimestres pendientes
        $vistaContinuidad = $this->actingAs($this->adminUser)->get(route('admin.admision.index', ['ano_postula' => 2028]));
        $vistaContinuidad->assertStatus(200);
        $vistaContinuidad->assertSee('Matrícula de Continuidad (2028) Bloqueada', false);
        $vistaContinuidad->assertSee('mostrarAvisoMatriculaBloqueada(', false);

        // Debe permitir matricular al postulante del año activo (2027) aun con bimestres abiertos
        $matResp = $this->actingAs($this->adminUser)->post(route('admin.admision.matricular', $entrevistaActual), [
            'grado_seccion_id' => $this->gradoSeccion->id,
        ]);
        $matResp->assertRedirect();
        $matResp->assertSessionHas('success');
        $this->assertEquals('matriculado', $entrevistaActual->fresh()->estado);

        // Y mantener bloqueada la del año de continuidad (2028)
        $this->assertEquals('nuevo_ingresante', $entrevistaContinuidad->fresh()->estado);
    }

    public function test_descargar_consolidado_retorna_archivo_excel_con_todas_las_hojas(): void
    {
        // 1. Estudiante de Primaria
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '71234567',
            'estudiante_nombres' => 'ANDRES',
            'estudiante_apellido_paterno' => 'GARCIA',
            'estudiante_apellido_materno' => 'LOPEZ',
            'estudiante_fecha_nacimiento' => '2020-05-10',
            'padre_nombres' => 'CARLOS GARCIA',
            'padre_ocupacion' => 'OBRERO',
            'madre_nombres' => 'LUCIA LOPEZ',
            'madre_ocupacion' => 'AMA DE CASA',
            'respuestas_cuestionario' => [
                'vive_con' => 'Papá y mamá',
                'sacramento_bautizo' => 'Sí',
                'enfermedad' => 'No',
                'padres_casados' => 'Sí',
                'estado_conyugal' => 'Civil',
            ],
            'estado' => 'nuevo_ingresante',
            'estado_entrevista' => 'completada',
        ]);

        // 2. Estudiante de Secundaria
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'secundaria',
            'grado_postula' => '1° Secundaria',
            'estudiante_dni' => '79886655',
            'estudiante_nombres' => 'MARIA',
            'estudiante_apellido_paterno' => 'TORRES',
            'estudiante_apellido_materno' => 'RIOS',
            'estudiante_fecha_nacimiento' => '2014-08-15',
            'padre_nombres' => 'JUAN TORRES',
            'padre_ocupacion' => 'MECANICO',
            'madre_nombres' => 'ELENA RIOS',
            'madre_ocupacion' => 'COMERCIANTE',
            'respuestas_cuestionario' => [
                'vive_con' => 'Papá y mamá',
                'sacramento_bautizo' => 'Sí',
                'sacramento_confirmacion' => 'Sí',
                'enfermedad' => 'No',
                'padres_casados' => 'Sí',
                'estado_conyugal' => 'Eclesiástico',
            ],
            'estado' => 'nuevo_ingresante',
            'estado_entrevista' => 'completada',
        ]);

        // 1. Descarga consolidado general (Todos los niveles y grados)
        $responseTodos = $this->actingAs($this->adminUser)->get(route('admin.admision.descargar_consolidado', [
            'ano_postula' => 2027,
            'nivel' => 'todos',
            'grado' => 'todos',
        ]));

        $responseTodos->assertStatus(200);
        $this->assertStringContainsString('CONSOLIDADO_ENTREVISTAS_MATRICULA_TODOS.xlsx', $responseTodos->headers->get('content-disposition'));

        // 2. Descarga consolidado Primaria 1°
        $responsePrimaria1ro = $this->actingAs($this->adminUser)->get(route('admin.admision.descargar_consolidado', [
            'ano_postula' => 2027,
            'nivel' => 'primaria',
            'grado' => '1°',
        ]));

        $responsePrimaria1ro->assertStatus(200);
        $this->assertStringContainsString('CONSOLIDADO_ENTREVISTAS_MATRICULA_PRIMARIA_1RO.xlsx', $responsePrimaria1ro->headers->get('content-disposition'));

        // 3. Descarga consolidado Secundaria 1°
        $responseSecundaria1ro = $this->actingAs($this->adminUser)->get(route('admin.admision.descargar_consolidado', [
            'ano_postula' => 2027,
            'nivel' => 'secundaria',
            'grado' => '1°',
        ]));

        $responseSecundaria1ro->assertStatus(200);
        $this->assertStringContainsString('CONSOLIDADO_ENTREVISTAS_MATRICULA_SECUNDARIA_1RO.xlsx', $responseSecundaria1ro->headers->get('content-disposition'));

        // 4. Si no hay entrevistas para el grado y nivel seleccionados, redirige con aviso
        $responseVacio = $this->actingAs($this->adminUser)->get(route('admin.admision.descargar_consolidado', [
            'ano_postula' => 2027,
            'nivel' => 'secundaria',
            'grado' => '5°',
        ]));
        $responseVacio->assertRedirect();
        $responseVacio->assertSessionHas('warning');
    }

    public function test_importacion_rechaza_plantilla_vacia_sin_estudiante(): void
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $spreadsheet->getActiveSheet();
        $ws->setTitle('Exportación');
        $ws->setCellValue('A1', 'grado');
        $ws->setCellValue('B1', 'est_nombres');
        $ws->setCellValue('C1', 'est_dni');
        $ws->setCellValue('A2', '1°');
        $ws->setCellValue('B2', '');
        $ws->setCellValue('C2', '');

        $tempPath = tempnam(sys_get_temp_dir(), 'test_empty_') . '.xlsx';
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($tempPath);

        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempPath,
            'plantilla_vacia.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('La plantilla de entrevista no contiene datos del estudiante');

        app(EntrevistaImportService::class)->importarFicha($uploadedFile, $this->adminUser->id, 2027);
    }

    public function test_modales_importacion_muestran_opciones_dinamicas_de_ano_actual_y_siguiente(): void
    {
        // En setUp() el año activo es 2027: debe mostrar 2027 y 2028
        $respAdmin = $this->actingAs($this->adminUser)->get(route('admin.admision.index'));
        $respAdmin->assertStatus(200);
        $respAdmin->assertSee('2027 — Año Lectivo Actual');
        $respAdmin->assertSee('2028 — Próximo Año (Postulación / Continuidad 2028)');

        $respDocente = $this->actingAs($this->docenteUser1)->get(route('docente.admision.index'));
        $respDocente->assertStatus(200);
        $respDocente->assertSee('2027 — Año Lectivo Actual');
        $respDocente->assertSee('2028 — Próximo Año (Postulación / Continuidad 2028)');

        // Si el año lectivo activo es 2026: debe mostrar dinámicamente 2026 y 2027
        $this->anoLectivo->update(['activo' => false]);
        AnoLectivo::create(['anio' => 2026, 'activo' => true]);

        $respAdmin2026 = $this->actingAs($this->adminUser)->get(route('admin.admision.index'));
        $respAdmin2026->assertStatus(200);
        $respAdmin2026->assertSee('2026 — Año Lectivo Actual');
        $respAdmin2026->assertSee('2027 — Próximo Año (Postulación / Continuidad 2027)');
    }

    public function test_consolidado_permite_filtrar_por_nivel_y_uno_o_varios_grados(): void
    {
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '81000001',
            'estudiante_nombres' => 'UNO PRIMARIA',
            'estudiante_apellido_paterno' => 'ALFA',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '81000002',
            'estudiante_nombres' => 'DOS PRIMARIA',
            'estudiante_apellido_paterno' => 'BETA',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '6° Primaria',
            'estudiante_dni' => '81000006',
            'estudiante_nombres' => 'SEIS PRIMARIA',
            'estudiante_apellido_paterno' => 'GAMMA',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'secundaria',
            'grado_postula' => '3° Secundaria',
            'estudiante_dni' => '82000003',
            'estudiante_nombres' => 'TRES SECUNDARIA',
            'estudiante_apellido_paterno' => 'DELTA',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        // 1. La vista principal muestra el botón y modal de filtro por nivel y grados múltiples
        $this->actingAs($this->adminUser)
            ->get(route('admin.admision.index'))
            ->assertOk()
            ->assertSee('Exportar Consolidado de Entrevistas')
            ->assertSee('Grados al que Postulan');

        // 2. Solo 1° de Primaria
        $resp1Prim = $this->actingAs($this->adminUser)->get(route('admin.admision.descargar_consolidado', [
            'ano_postula' => 2027,
            'nivel' => 'primaria',
            'grados' => ['1°'],
        ]));
        $resp1Prim->assertStatus(200);
        $this->assertStringContainsString(
            'CONSOLIDADO_ENTREVISTAS_MATRICULA_PRIMARIA_1RO.xlsx',
            $resp1Prim->headers->get('content-disposition')
        );

        ob_start();
        $resp1Prim->sendContent();
        $bytes1 = ob_get_clean();
        $tmp1 = tempnam(sys_get_temp_dir(), 'cons1_') . '.xlsx';
        file_put_contents($tmp1, $bytes1);
        $xlsx1 = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp1);
        $this->assertContains('BD Consolidada (1 Alumnos)', $xlsx1->getSheetNames());
        @unlink($tmp1);

        // 3. De 2° a 6° de Primaria (excluye 1° Primaria y excluye Secundaria)
        $resp2a6Prim = $this->actingAs($this->adminUser)->get(route('admin.admision.descargar_consolidado', [
            'ano_postula' => 2027,
            'nivel' => 'primaria',
            'grados' => ['2°', '3°', '4°', '5°', '6°'],
        ]));
        $resp2a6Prim->assertStatus(200);
        $this->assertStringContainsString(
            'CONSOLIDADO_ENTREVISTAS_MATRICULA_PRIMARIA_2DO_A_6TO.xlsx',
            $resp2a6Prim->headers->get('content-disposition')
        );

        ob_start();
        $resp2a6Prim->sendContent();
        $bytes2a6 = ob_get_clean();
        $tmp2 = tempnam(sys_get_temp_dir(), 'cons2a6_') . '.xlsx';
        file_put_contents($tmp2, $bytes2a6);
        $xlsx2 = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmp2);
        $this->assertContains('BD Consolidada (2 Alumnos)', $xlsx2->getSheetNames());
        @unlink($tmp2);

        // 4. De 2° a 5° de Secundaria
        $respSec = $this->actingAs($this->adminUser)->get(route('admin.admision.descargar_consolidado', [
            'ano_postula' => 2027,
            'nivel' => 'secundaria',
            'grados' => ['2°', '3°', '4°', '5°'],
        ]));
        $respSec->assertStatus(200);
        $this->assertStringContainsString(
            'CONSOLIDADO_ENTREVISTAS_MATRICULA_SECUNDARIA_2DO_A_5TO.xlsx',
            $respSec->headers->get('content-disposition')
        );
    }

    public function test_vista_index_admision_despacha_evento_consolidado_modal(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.admision.index'));

        $response->assertStatus(200);
        $response->assertSee("window.dispatchEvent(new CustomEvent('abrir-consolidado-modal'))", false);
        $response->assertSee('showConsolidadoModal', false);
        $response->assertSee('[x-cloak]', false);
    }

    public function test_importacion_ficha_primaria_con_sexo_y_edicion_en_linea_compatible(): void
    {
        $templatePath = resource_path('templates/plantilla_entrevista_primaria_2027.xlsx');
        if (!file_exists($templatePath)) {
            $this->markTestSkipped('Plantilla de primaria no encontrada.');
        }

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($templatePath);
        $sheet = $spreadsheet->getSheetByName('Ficha');

        $sheet->setCellValue('C7', '3° Primaria');
        $sheet->setCellValue('C9', 'GOMEZ PEREZ, LUCIA');
        $sheet->setCellValue('C10', 'Femenino');
        $sheet->setCellValue('C11', '2018-05-10');
        $sheet->setCellValue('C12', '76543210');
        $sheet->setCellValue('C13', 'CARLOS GOMEZ');
        $sheet->setCellValue('C14', '41112222');
        $sheet->setCellValue('C19', 'MARIA PEREZ');
        $sheet->setCellValue('C20', '41113333');
        $sheet->setCellValue('C25', 'ELENA GOMEZ');
        $sheet->setCellValue('C26', 'Abuela');
        $sheet->setCellValue('C27', '41114444');
        $sheet->setCellValue('C61', 'Sí'); // oblig_eucaristia (primaria)
        $sheet->setCellValue('C71', 'Sí'); // compromiso_pago S/ 40.00
        $sheet->setCellValue('C75', 'Sí'); // autoriza_actividades
        $sheet->setCellValue('C82', 'CONFORME');
        $sheet->setCellValue('C83', '2026-11-22');

        $tempFile = sys_get_temp_dir() . '/test_primaria_sexo_' . uniqid() . '.xlsx';
        \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempFile);

        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tempFile,
            'ficha_primaria_sexo.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $service = new EntrevistaImportService();
        $resultado = $service->importarFicha($uploadedFile, $this->adminUser->id, 2027);

        $entrevista = EntrevistaAdmision::findOrFail($resultado['id']);
        $this->assertEquals('primaria', $entrevista->nivel);
        $this->assertEquals('F', $entrevista->estudiante_sexo);
        $this->assertEquals('ABUELA', $entrevista->apoderado_parentesco);
        $this->assertEquals('Sí', $entrevista->respuestas_cuestionario['oblig_eucaristia'] ?? null);
        $this->assertEquals('Sí', $entrevista->respuestas_cuestionario['compromiso_pago'] ?? null);
        $this->assertEquals('Sí', $entrevista->respuestas_cuestionario['autoriza_actividades'] ?? null);

        $editResp = $this->actingAs($this->adminUser)->get(route('admin.admision.edit', $entrevista));
        $editResp->assertStatus(200);
        $editResp->assertSee('S/ 40.00', false);
        $editResp->assertSee('oblig_eucaristia', false);
        $editResp->assertSee('autoriza_actividades', false);
        $editResp->assertSee('estudianteSexo: &quot;F&quot;', false);
        $editResp->assertSee('apoderadoParentesco: &quot;ABUELA&quot;', false);

        if (file_exists($tempFile)) {
            @unlink($tempFile);
        }
    }

    public function test_edicion_en_linea_secundaria_incluye_texto_pension_y_sexo_importado(): void
    {
        $entrevistaSecundaria = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'secundaria',
            'grado_postula' => '1° Secundaria',
            'estudiante_dni' => '75554443',
            'estudiante_nombres' => 'Matias',
            'estudiante_apellido_paterno' => 'Navarro',
            'estudiante_apellido_materno' => 'Castillo',
            'estudiante_sexo' => 'M',
            'estado_entrevista' => 'completada',
            'docente_entrevistador_id' => $this->docenteUser1->id,
            'respuestas_cuestionario' => [
                'compromiso_pago' => 'Sí',
                'oblig_actividades_ie' => 'Sí',
                'autoriza_actividades' => 'Sí',
            ],
        ]);

        $editResp = $this->actingAs($this->adminUser)->get(route('admin.admision.edit', $entrevistaSecundaria));
        $editResp->assertStatus(200);
        $editResp->assertSee('S/ 50.00', false);
        $editResp->assertSee('patronato del año <span x-text="anoLectivo || 2027">2027</span>', false);
        $editResp->assertSee('oblig_actividades_ie', false);
        $editResp->assertSee('autoriza_actividades', false);
        $editResp->assertSee("'M'", false);
    }

    public function test_entrevista_en_linea_incluye_checks_apoderado_padre_madre_y_manual(): void
    {
        $createResp = $this->actingAs($this->adminUser)->get(route('admin.admision.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee('Es el apoderado', false);
        $createResp->assertSee('Es la apoderada', false);
        $createResp->assertSee("toggleApoderado('PADRE'", false);
        $createResp->assertSee("toggleApoderado('MADRE'", false);
        $createResp->assertSee('sincronizarDatosApoderado', false);

        // Guardar indicando madre como apoderada y verificar que conserva parentesco MADRE al editar
        $saveResp = $this->actingAs($this->adminUser)->postJson(route('admin.admision.guardar-en-linea'), [
            'estudiante_dni' => '74445556',
            'estudiante_nombres' => 'Sofía',
            'estudiante_apellido_paterno' => 'Rojas',
            'estudiante_apellido_materno' => 'Vega',
            'estudiante_sexo' => 'F',
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'ano_lectivo_postula' => 2027,
            'madre_dni' => '41234567',
            'madre_nombres' => 'María Vega',
            'madre_telefono' => '987654321',
            'apoderado_parentesco' => 'MADRE',
            'apoderado_dni' => '41234567',
            'apoderado_nombres' => 'María Vega',
            'apoderado_telefono' => '987654321',
        ]);
        $saveResp->assertStatus(200);

        $entrevista = EntrevistaAdmision::where('estudiante_dni', '74445556')->firstOrFail();
        $this->assertEquals('MADRE', $entrevista->apoderado_parentesco);
        $this->assertEquals('MARÍA VEGA', $entrevista->apoderado_nombres);

        $editResp = $this->actingAs($this->adminUser)->get(route('admin.admision.edit', $entrevista));
        $editResp->assertStatus(200);
        $editResp->assertSee('apoderadoParentesco: &quot;MADRE&quot;', false);
    }

    public function test_index_admision_autocorrige_ano_query_string_sin_entrevistas(): void
    {
        $this->anoLectivo->update(['activo' => false]);
        AnoLectivo::create(['anio' => 2026, 'activo' => true]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76667778',
            'estudiante_nombres' => 'Mateo',
            'estudiante_apellido_paterno' => 'Campos',
            'estudiante_apellido_materno' => 'Ruiz',
            'estudiante_sexo' => 'M',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        // Aunque el usuario recargue con ?ano_postula=2026 en la URL, debe auto-corregir a 2027 al no haber registros en 2026
        $resp = $this->actingAs($this->adminUser)->get(route('admin.admision.index', ['ano_postula' => 2026]));
        $resp->assertStatus(200);
        $resp->assertSee('76667778');
        $resp->assertSessionHas('filtro_ano_postula', '2027');
    }

    public function test_admision_show_html_redirige_a_edicion_y_bimestres_update_acepta_put(): void
    {
        $entrevista = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76668889',
            'estudiante_nombres' => 'Lucia',
            'estudiante_apellido_paterno' => 'Vega',
            'estudiante_sexo' => 'F',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        $showHtml = $this->actingAs($this->adminUser)->get(route('admin.admision.show', $entrevista));
        $showHtml->assertRedirect(route('admin.admision.edit', $entrevista));

        $bimestre = Bimestre::where('ano_lectivo_id', $this->anoLectivo->id)->firstOrFail();
        $bimView = $this->actingAs($this->adminUser)->get(route('admin.bimestres.index'));
        $bimView->assertStatus(200);
        $bimView->assertSee("name=\"_method\" value=\"PUT\"", false);

        $updBim = $this->actingAs($this->adminUser)->put(route('admin.bimestres.update', $bimestre), [
            'fecha_inicio' => '2027-03-05',
            'fecha_fin' => '2027-05-18',
        ]);
        $updBim->assertRedirect(route('admin.bimestres.index'));
        $this->assertEquals('2027-03-05', $bimestre->fresh()->fecha_inicio->format('Y-m-d'));
    }

    public function test_busqueda_hermanos_y_estudiantes_sin_tildes_y_en_cualquier_orden(): void
    {
        $est = Estudiante::create([
            'dni' => '74125896',
            'codigo_estudiante' => '20267412',
            'nombres' => 'LUCÍA VALERIA',
            'apellido_paterno' => 'NÚÑEZ',
            'apellido_materno' => 'CÓRDOVA',
            'fecha_nacimiento' => '2016-05-10',
            'sexo' => 'F',
            'nivel' => 'primaria',
            'estado' => 'matriculado',
        ]);

        Matricula::create([
            'estudiante_id' => $est->id,
            'grado_seccion_id' => $this->gradoSeccion->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);

        // 1. Búsqueda de hermanos / estudiantes en Admisión
        foreach (['Nuñez', 'Lucia Nuñez', 'Nuñez Cordova Lucia', 'Núñez, Lucía', '74125896'] as $termino) {
            $resp = $this->actingAs($this->adminUser)->getJson(route('admin.admision.buscar-estudiantes', ['q' => $termino]));
            $resp->assertStatus(200);
            $resp->assertJsonFragment(['dni' => '74125896']);
        }

        // 2. Filtro de búsqueda en Gestión Escolar -> Estudiantes
        foreach (['Nuñez', 'Lucia Nuñez', 'Nuñez Cordova Lucia', '74125896'] as $termino) {
            $respEst = $this->actingAs($this->adminUser)->get(route('admin.estudiantes.index', ['search' => $termino]));
            $respEst->assertStatus(200);
            $respEst->assertSee('74125896');
        }
    }

    public function test_filtro_entrevistas_ignora_tildes_y_permite_nombres_o_apellidos_en_cualquier_orden(): void
    {
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '79112233',
            'estudiante_nombres' => 'CARMENCITA SOFÍA',
            'estudiante_apellido_paterno' => 'NÚÑEZ',
            'estudiante_apellido_materno' => 'OLAZÁBAL',
            'estudiante_sexo' => 'F',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        foreach (['NUÑEZ', 'Carmencita Nuñez', 'Nuñez Olazabal Carmencita', '79112233'] as $termino) {
            $respAdmin = $this->actingAs($this->adminUser)->get(route('admin.admision.index', ['search' => $termino]));
            $respAdmin->assertStatus(200);
            $respAdmin->assertSee('79112233');

            $respDoc = $this->actingAs($this->docenteUser1)->get(route('docente.admision.index', ['search' => $termino]));
            $respDoc->assertStatus(200);
            $respDoc->assertSee('79112233');
        }
    }

    public function test_dos_docentes_entrevistadores_pueden_autoguardar_borrador_sin_dni_de_hasta_15_caracteres(): void
    {
        $r1 = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.guardar-en-linea'), [
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_nombres' => 'Postulante Uno',
        ]);
        $r2 = $this->actingAs($this->docenteUser2)->postJson(route('docente.admision.guardar-en-linea'), [
            'ano_lectivo_postula' => 2027,
            'nivel' => 'secundaria',
            'grado_postula' => '1° Secundaria',
            'estudiante_nombres' => 'Postulante Dos',
        ]);

        $r1->assertStatus(200)->assertJson(['success' => true]);
        $r2->assertStatus(200)->assertJson(['success' => true]);

        $e1 = EntrevistaAdmision::findOrFail($r1->json('entrevista_id'));
        $e2 = EntrevistaAdmision::findOrFail($r2->json('entrevista_id'));

        $this->assertNotEquals($e1->id, $e2->id);
        $this->assertStringStartsWith('BORRADOR-', $e1->estudiante_dni);
        $this->assertStringStartsWith('BORRADOR-', $e2->estudiante_dni);
        $this->assertLessThanOrEqual(15, strlen($e1->estudiante_dni));
        $this->assertLessThanOrEqual(15, strlen($e2->estudiante_dni));
        $this->assertNotEquals($e1->estudiante_dni, $e2->estudiante_dni);
    }

    public function test_entrevista_continuidad_otro_ano_no_sobrescribe_entrevista_matriculada_previa(): void
    {
        // 1. Estudiante nuevo entrevistado y matriculado durante 2026
        $ent2026 = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2026,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '75112233',
            'estudiante_nombres' => 'ANDREA',
            'estudiante_apellido_paterno' => 'SILVA',
            'estudiante_apellido_materno' => 'CRUZ',
            'estudiante_sexo' => 'F',
            'estado' => 'matriculado',
            'estado_entrevista' => 'completada',
            'resultado_conformidad' => 'CONFORME',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        // 2. Incluso si se inicia un nuevo borrador con su DNI sin cambiar aún el año (2026), NO debe sobrescribir la ficha 2026 matriculada
        $draftResp = $this->actingAs($this->docenteUser2)->postJson(route('docente.admision.guardar-en-linea'), [
            'ano_lectivo_postula' => 2026,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '75112233',
            'estudiante_nombres' => 'ANDREA',
            'estudiante_apellido_paterno' => 'SILVA',
            'estudiante_apellido_materno' => 'CRUZ',
            'estudiante_sexo' => 'F',
        ]);
        $draftResp->assertStatus(200)->assertJson(['success' => true]);
        $newId = $draftResp->json('entrevista_id');
        $this->assertNotEquals($ent2026->id, $newId);

        // 3. Al continuar y guardar como continuidad 2027, ambas entrevistas coexisten intactas
        $updResp = $this->actingAs($this->docenteUser2)->postJson(route('docente.admision.guardar-en-linea'), [
            'entrevista_id' => $newId,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '75112233',
            'estudiante_nombres' => 'ANDREA',
            'estudiante_apellido_paterno' => 'SILVA',
            'estudiante_apellido_materno' => 'CRUZ',
            'estudiante_sexo' => 'F',
        ]);
        $updResp->assertStatus(200)->assertJson(['ano_lectivo_postula' => 2027]);

        $ent2026Fresh = EntrevistaAdmision::findOrFail($ent2026->id);
        $ent2027Fresh = EntrevistaAdmision::findOrFail($newId);

        $this->assertEquals(2026, (int) $ent2026Fresh->ano_lectivo_postula);
        $this->assertEquals('1° Primaria', $ent2026Fresh->grado_postula);
        $this->assertEquals('matriculado', $ent2026Fresh->estado);

        $this->assertEquals(2027, (int) $ent2027Fresh->ano_lectivo_postula);
        $this->assertEquals('2° Primaria', $ent2027Fresh->grado_postula);
        $this->assertEquals(2, EntrevistaAdmision::where('estudiante_dni', '75112233')->count());
    }

    public function test_abrir_nuevo_ano_lectivo_replica_secciones_sin_docentes_tutores_ni_cotutores(): void
    {
        $grado2 = Grado::create(['nombre' => '2° Primaria', 'nivel' => 'primaria', 'orden' => 2]);
        $seccionB = Seccion::create(['nombre' => 'B']);
        $docenteId = Docente::first()->id;

        // En el año activo (2027), 1° B y 2° B tienen tutor y co-tutor asignados
        GradoSeccion::create([
            'grado_id' => $this->gradoSeccion->grado_id,
            'seccion_id' => $seccionB->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'activo' => true,
            'tutor_id' => $docenteId,
            'cotutor_id' => $docenteId,
        ]);
        GradoSeccion::create([
            'grado_id' => $grado2->id,
            'seccion_id' => $seccionB->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'activo' => true,
            'tutor_id' => $docenteId,
        ]);

        // Abrir el nuevo año lectivo 2028
        $resp = $this->actingAs($this->adminUser)->post(route('admin.anos-lectivos.store'), [
            'anio' => 2028,
            'replicar_secciones' => 1,
        ]);
        $resp->assertRedirect(route('admin.anos-lectivos.index'));
        $resp->assertSessionHas('success');

        $ano2028 = AnoLectivo::where('anio', 2028)->firstOrFail();
        $this->assertFalse($ano2028->activo);

        $secciones2028 = GradoSeccion::where('ano_lectivo_id', $ano2028->id)->get();
        $this->assertCount(3, $secciones2028); // 1° A, 1° B, 2° B

        // Ninguna sección copiada debe heredar tutor, co-tutor ni personal de apoyo
        foreach ($secciones2028 as $gs) {
            $this->assertNull($gs->tutor_id);
            $this->assertNull($gs->cotutor_id);
            $this->assertNull($gs->cotutor_personal_id);
            $this->assertTrue($gs->activo);
        }
    }

    public function test_continuidad_matricula_mantiene_misma_seccion_en_nuevo_ano_individual_y_masivo(): void
    {
        $grado1 = Grado::findOrFail($this->gradoSeccion->grado_id); // 1° Primaria
        $grado2 = Grado::create(['nombre' => '2° Primaria', 'nivel' => 'primaria', 'orden' => 2]);
        $seccionB = Seccion::create(['nombre' => 'B']);

        $gs1B2027 = GradoSeccion::create([
            'grado_id' => $grado1->id,
            'seccion_id' => $seccionB->id,
            'ano_lectivo_id' => $this->anoLectivo->id, // 2027
            'activo' => true,
        ]);
        GradoSeccion::create([
            'grado_id' => $grado2->id,
            'seccion_id' => $seccionB->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'activo' => true,
        ]);

        // Crear Año Lectivo 2028 replicando las secciones automáticamente (sin tutores/docentes)
        $this->actingAs($this->adminUser)->post(route('admin.anos-lectivos.store'), [
            'anio' => 2028,
            'replicar_secciones' => 1,
        ]);
        $ano2028 = AnoLectivo::where('anio', 2028)->firstOrFail();
        $gs2B2028 = GradoSeccion::where('ano_lectivo_id', $ano2028->id)
            ->where('grado_id', $grado2->id)
            ->where('seccion_id', $seccionB->id)
            ->firstOrFail();

        // Dos estudiantes cursando 1° Primaria B en 2027
        $est1 = Estudiante::create([
            'dni' => '70112233',
            'nombres' => 'SOFIA',
            'apellido_paterno' => 'TORRES',
            'apellido_materno' => 'DIAZ',
            'fecha_nacimiento' => '2019-04-10',
            'sexo' => 'F',
            'nivel' => 'primaria',
            'estado' => 'matriculado',
        ]);
        Matricula::create([
            'estudiante_id' => $est1->id,
            'grado_seccion_id' => $gs1B2027->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);

        $est2 = Estudiante::create([
            'dni' => '70112244',
            'nombres' => 'DIEGO',
            'apellido_paterno' => 'PEREZ',
            'apellido_materno' => 'RUIZ',
            'fecha_nacimiento' => '2019-06-15',
            'sexo' => 'M',
            'nivel' => 'primaria',
            'estado' => 'matriculado',
        ]);
        Matricula::create([
            'estudiante_id' => $est2->id,
            'grado_seccion_id' => $gs1B2027->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);

        // Entrevistas de continuidad 2028 + 1 externo sin matrícula previa
        $entInd = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2028,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_id' => $est1->id,
            'estudiante_dni' => '70112233',
            'estudiante_nombres' => 'SOFIA',
            'estudiante_apellido_paterno' => 'TORRES',
            'estudiante_sexo' => 'F',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);
        $entLote = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2028,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '70112244', // Incluso sin estudiante_id prellenado
            'estudiante_nombres' => 'DIEGO',
            'estudiante_apellido_paterno' => 'PEREZ',
            'estudiante_sexo' => 'M',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);
        $entExterno = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2028,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '70998877',
            'estudiante_nombres' => 'EXTERNO',
            'estudiante_apellido_paterno' => 'NUEVO',
            'estudiante_sexo' => 'M',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);

        // Borrador en progreso (CONFORME pero no Completada) y NO CONFORME (Completada pero no CONFORME) -> deben ser excluidos del masivo
        $estBorrador = Estudiante::create([
            'dni' => '70112255',
            'nombres' => 'LUCAS',
            'apellido_paterno' => 'BORRADOR',
            'fecha_nacimiento' => '2019-07-01',
            'sexo' => 'M',
            'nivel' => 'primaria',
            'estado' => 'matriculado',
        ]);
        Matricula::create([
            'estudiante_id' => $estBorrador->id,
            'grado_seccion_id' => $gs1B2027->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);
        $entBorrador = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2028,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '70112255',
            'estudiante_nombres' => 'LUCAS',
            'estudiante_apellido_paterno' => 'BORRADOR',
            'estudiante_sexo' => 'M',
            'estado_entrevista' => 'en_progreso',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);

        $estNoConforme = Estudiante::create([
            'dni' => '70112266',
            'nombres' => 'MARIA',
            'apellido_paterno' => 'NOCONFORME',
            'fecha_nacimiento' => '2019-08-01',
            'sexo' => 'F',
            'nivel' => 'primaria',
            'estado' => 'matriculado',
        ]);
        Matricula::create([
            'estudiante_id' => $estNoConforme->id,
            'grado_seccion_id' => $gs1B2027->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);
        $entNoConforme = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2028,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '70112266',
            'estudiante_nombres' => 'MARIA',
            'estudiante_apellido_paterno' => 'NOCONFORME',
            'estudiante_sexo' => 'F',
            'estado_entrevista' => 'completada',
            'resultado_conformidad' => 'NO CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);

        // 1. La vista Admisión 2028 debe mostrar el pase 1° Primaria B → 2° Primaria B y contar solo los 2 CONFORME + Completada
        $vista = $this->actingAs($this->adminUser)->get(route('admin.admision.index', ['ano_postula' => 2028]));
        $vista->assertStatus(200);
        $vista->assertSee('Pase: 1° Primaria B → 2° Primaria B', false);
        $vista->assertSee('Matricular Masivamente (2)', false);

        // 2. Matricular individualmente sin especificar sección: debe asignarlo automáticamente a 2° B (2028)
        $indResp = $this->actingAs($this->adminUser)->post(route('admin.admision.matricular', $entInd), []);
        $indResp->assertRedirect();
        $indResp->assertSessionHas('success');
        $entIndFresh = $entInd->fresh();
        $this->assertEquals('matriculado', $entIndFresh->estado);
        $this->assertEquals($gs2B2028->id, $entIndFresh->grado_seccion_asignada_id);
        $this->assertTrue(Matricula::where('estudiante_id', $est1->id)->where('ano_lectivo_id', $ano2028->id)->where('grado_seccion_id', $gs2B2028->id)->exists());

        // 3. Matricular masivamente el restante elegible: Diego pasa a 2° B (2028); Borrador, NO CONFORME y Externo NO se matriculan
        $loteResp = $this->actingAs($this->adminUser)->post(route('admin.admision.matricular-continuidad'), [
            'ano_postula' => 2028,
        ]);
        $loteResp->assertRedirect();
        $loteResp->assertSessionHas('success');

        $entLoteFresh = $entLote->fresh();
        $this->assertEquals('matriculado', $entLoteFresh->estado);
        $this->assertEquals($gs2B2028->id, $entLoteFresh->grado_seccion_asignada_id);
        $this->assertTrue(Matricula::where('estudiante_id', $est2->id)->where('ano_lectivo_id', $ano2028->id)->where('grado_seccion_id', $gs2B2028->id)->exists());

        $this->assertEquals('nuevo_ingresante', $entBorrador->fresh()->estado);
        $this->assertEquals('nuevo_ingresante', $entNoConforme->fresh()->estado);
        $this->assertEquals('nuevo_ingresante', $entExterno->fresh()->estado);
    }

    public function test_estudiantes_quinto_secundaria_pasan_a_egresados_sin_mezclarse_con_retirados(): void
    {
        $grado5Sec = Grado::create(['nombre' => '5to Secundaria', 'nivel' => 'secundaria', 'orden' => 11]);
        $seccionA = Seccion::first();
        $gs5A2027 = GradoSeccion::create([
            'grado_id' => $grado5Sec->id,
            'seccion_id' => $seccionA->id,
            'ano_lectivo_id' => $this->anoLectivo->id, // 2027
            'activo' => true,
        ]);

        // Estudiante que culmina 5to Secundaria
        $estGraduado = Estudiante::create([
            'dni' => '70551122',
            'nombres' => 'CAMILA',
            'apellido_paterno' => 'EGRESADA',
            'fecha_nacimiento' => '2010-03-10',
            'sexo' => 'F',
            'nivel' => 'secundaria',
            'estado' => 'matriculado',
        ]);
        $matGraduado = Matricula::create([
            'estudiante_id' => $estGraduado->id,
            'grado_seccion_id' => $gs5A2027->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);

        // Estudiante que se retiró de 5to Secundaria (NO debe pasar a egresado)
        $estRetirado = Estudiante::create([
            'dni' => '70551133',
            'nombres' => 'JORGE',
            'apellido_paterno' => 'RETIRADO',
            'fecha_nacimiento' => '2010-05-12',
            'sexo' => 'M',
            'nivel' => 'secundaria',
            'estado' => 'retirado',
        ]);
        $matRetirado = Matricula::create([
            'estudiante_id' => $estRetirado->id,
            'grado_seccion_id' => $gs5A2027->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'retirado',
            'motivo_baja' => 'Traslado',
            'fecha_baja' => '2027-07-01',
        ]);

        // Registrar y activar Año Lectivo 2028 (bimestres de 2027 ya están cerrados)
        $this->actingAs($this->adminUser)->post(route('admin.anos-lectivos.store'), ['anio' => 2028]);
        $ano2028 = AnoLectivo::where('anio', 2028)->firstOrFail();

        $activarResp = $this->actingAs($this->adminUser)->post(route('admin.anos-lectivos.activar', $ano2028));
        $activarResp->assertRedirect(route('admin.anos-lectivos.index'));
        $activarResp->assertSessionHas('success');

        $this->assertEquals('egresado', $estGraduado->fresh()->estado);
        $this->assertEquals('egresado', $matGraduado->fresh()->estado);
        $this->assertTrue(MovimientoMatricula::where('matricula_id', $matGraduado->id)->where('tipo_movimiento', 'egreso')->exists());

        // El retirado conserva su estado 'retirado'
        $this->assertEquals('retirado', $estRetirado->fresh()->estado);
        $this->assertEquals('retirado', $matRetirado->fresh()->estado);

        // El filtro 'egresado' muestra solo a Camila (2027) aun con 2028 activo; 'retirado' muestra solo a Jorge
        $vistaEgresados = $this->actingAs($this->adminUser)->get(route('admin.estudiantes.index', ['estado' => 'egresado']));
        $vistaEgresados->assertStatus(200);
        $vistaEgresados->assertSee('EGRESADA');
        $vistaEgresados->assertSee('Egresado (2027)');
        $vistaEgresados->assertDontSee('RETIRADO');

        $vistaRetirados = $this->actingAs($this->adminUser)->get(route('admin.estudiantes.index', ['estado' => 'retirado']));
        $vistaRetirados->assertStatus(200);
        $vistaRetirados->assertSee('RETIRADO');
        $vistaRetirados->assertSee('TRASLADO');
        $vistaRetirados->assertDontSee('EGRESADA');
    }

    public function test_estudiante_retirado_que_regresa_por_admision_se_reactiva_al_matricularse(): void
    {
        $grado1Sec = Grado::create(['nombre' => '1° Secundaria', 'nivel' => 'secundaria', 'orden' => 7]);
        $seccionA = Seccion::first();
        $gs1SecA = GradoSeccion::create([
            'grado_id' => $grado1Sec->id,
            'seccion_id' => $seccionA->id,
            'ano_lectivo_id' => $this->anoLectivo->id, // 2027
            'activo' => true,
        ]);

        // Estudiante retirado previamente en un año anterior (ej. 2025)
        $ano2025 = AnoLectivo::create(['anio' => 2025, 'activo' => false]);
        $gsPrevio = GradoSeccion::create([
            'grado_id' => $grado1Sec->id,
            'seccion_id' => $seccionA->id,
            'ano_lectivo_id' => $ano2025->id,
            'activo' => true,
        ]);

        $est = Estudiante::create([
            'dni' => '70667788',
            'nombres' => 'ANDRES',
            'apellido_paterno' => 'REINGRESO',
            'apellido_materno' => 'PAZ',
            'fecha_nacimiento' => '2014-05-20',
            'sexo' => 'M',
            'nivel' => 'secundaria',
            'estado' => 'retirado',
        ]);
        Matricula::create([
            'estudiante_id' => $est->id,
            'grado_seccion_id' => $gsPrevio->id,
            'ano_lectivo_id' => $ano2025->id,
            'estado' => 'retirado',
            'motivo_baja' => 'Traslado',
            'fecha_baja' => '2025-06-15',
        ]);

        // Regresa en 2027 mediante entrevista en Admisión
        $entrevista = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'secundaria',
            'grado_postula' => '1° Secundaria',
            'estudiante_dni' => '70667788',
            'estudiante_nombres' => 'ANDRES',
            'estudiante_apellido_paterno' => 'REINGRESO',
            'estudiante_apellido_materno' => 'PAZ',
            'estudiante_sexo' => 'M',
            'estado_entrevista' => 'completada',
            'resultado_conformidad' => 'CONFORME',
            'estado' => 'nuevo_ingresante',
        ]);

        $resp = $this->actingAs($this->adminUser)->post(route('admin.admision.matricular', $entrevista), [
            'grado_seccion_id' => $gs1SecA->id,
        ]);
        $resp->assertRedirect();
        $resp->assertSessionHas('success');

        // Debe volver a estar activo/matriculado en BD y registrarse su reincorporación
        $this->assertEquals('matriculado', $est->fresh()->estado);
        $matNueva = Matricula::where('estudiante_id', $est->id)->where('ano_lectivo_id', $this->anoLectivo->id)->firstOrFail();
        $this->assertEquals('matriculado', $matNueva->estado);
        $this->assertTrue(MovimientoMatricula::where('matricula_id', $matNueva->id)->where('tipo_movimiento', 'reincorporacion')->exists());

        // Ya no aparece en la lista de retirados sino en matriculados
        $vistaRet = $this->actingAs($this->adminUser)->get(route('admin.estudiantes.index', ['estado' => 'retirado']));
        $vistaRet->assertStatus(200);
        $vistaRet->assertDontSee('70667788');

        $vistaMat = $this->actingAs($this->adminUser)->get(route('admin.estudiantes.index', ['estado' => 'matriculado']));
        $vistaMat->assertStatus(200);
        $vistaMat->assertSee('70667788');
    }

    public function test_formulario_entrevista_incluye_resaltado_rojo_para_campos_faltantes(): void
    {
        $resp = $this->actingAs($this->adminUser)->get(route('admin.admision.create'));
        $resp->assertStatus(200);
        $resp->assertSee('mostrarErroresFaltantes: false', false);
        $resp->assertSee('obtenerReglasObligatorias()', false);
        $resp->assertSee('esCampoFaltante(', false);
        $resp->assertSee('irAPrimerCampoFaltante()', false);
        $resp->assertSee('campo-faltante', false);
        $resp->assertSee("esCampoFaltante('conformidad')", false);
        $resp->assertSee("esCampoFaltante('estudianteDni')", false);
        $resp->assertSee(':href="obtenerUrlRetorno()"', false);
        $resp->assertDontSee(':href="`${config.backUrl}', false);
    }

    public function test_docente_entrevistador_flujo_completo_sin_errores_ni_regresion_de_estado(): void
    {
        // 1. Acceso del docente entrevistador a crear, plantilla y buscador
        $createResp = $this->actingAs($this->docenteUser1)->get(route('docente.admision.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee(route('docente.admision.index'), false);

        $searchResp = $this->actingAs($this->docenteUser1)->getJson(route('docente.admision.buscar-estudiantes', ['q' => 'aa']));
        $searchResp->assertStatus(200);

        // 2. Cierre directo sin borrador previo (entrevista_id = null pero estado_entrevista = 'completada')
        $payload = [
            'entrevista_id' => null,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '73112233',
            'estudiante_nombres' => 'ELENA',
            'estudiante_apellido_paterno' => 'QUISPE',
            'estudiante_apellido_materno' => 'SOTO',
            'estudiante_sexo' => 'F',
            'padre_nombres' => 'LUIS QUISPE',
            'apoderado_nombres' => 'LUIS QUISPE',
            'resultado_conformidad' => 'CONFORME',
            'estado_entrevista' => 'completada',
            'vive_con' => 'Papá, Mamá',
            'hermanos_en_ie' => 'No',
            'acuerdo_comunion' => 'Sí',
            'sacramento_bautizo' => 'Sí',
            'sacramento_eucaristia' => 'Sí',
            'eucaristia_importante' => 'Sí',
            'padres_casados' => 'Sí',
            'enfermedad' => 'No',
            'norma_horario' => 'Sí',
            'norma_cabello_trenzado' => 'Sí',
            'norma_uniforme' => 'Sí',
            'norma_asistencia' => 'Sí',
            'compromiso_pago' => 'Sí',
            'oblig_reuniones_aula' => 'Sí',
            'oblig_atencion_padres' => 'Sí',
            'oblig_escuela_padres' => 'Sí',
            'oblig_conservacion' => 'Sí',
            'oblig_multa_apafa' => 'Sí',
            'acuerdo_integracion_aulas' => 'Sí',
            'autoriza_comunicacion' => 'Sí',
            'autoriza_fotos_videos' => 'Sí',
            'autoriza_atencion_medica' => 'Sí',
            'autoriza_regresa_solo' => 'Sí',
        ];

        $closeDirect = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.guardar-en-linea'), $payload);
        $closeDirect->assertStatus(200)
            ->assertJson([
                'success' => true,
                'estado_entrevista' => 'completada',
            ]);
        $this->assertStringContainsString('/docente/admision', $closeDirect->json('redirect'));

        $entId = $closeDirect->json('entrevista_id');
        $ent = EntrevistaAdmision::findOrFail($entId);
        $this->assertEquals('completada', $ent->estado_entrevista);
        $this->assertEquals($this->docenteUser1->id, $ent->docente_entrevistador_id);

        // 3. Si el docente edita su entrevista completada y entra autoguardado, NO debe degradarla a en_progreso
        $this->actingAs($this->docenteUser1)->get(route('docente.admision.edit', $ent))->assertStatus(200);
        $autosavePost = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.guardar-en-linea'), array_merge($payload, [
            'entrevista_id' => $ent->id,
            'estado_entrevista' => 'en_progreso',
            'observaciones' => 'Observación agregada tras editar',
        ]));
        $autosavePost->assertStatus(200)->assertJson(['estado_entrevista' => 'completada']);
        $this->assertEquals('completada', $ent->fresh()->estado_entrevista);

        // 4. Listado docente muestra filtro Completada y opción Editar
        $indexDoc = $this->actingAs($this->docenteUser1)->get(route('docente.admision.index', ['ano_postula' => 2027, 'estado' => 'completada']));
        $indexDoc->assertStatus(200);
        $indexDoc->assertSee('QUISPE');
        $indexDoc->assertSee(route('docente.admision.edit', $ent), false);

        // 5. Otro docente no puede editar, guardar ni cerrar la ficha ajena
        $this->actingAs($this->docenteUser2)->get(route('docente.admision.edit', $ent))->assertStatus(403);
        $this->actingAs($this->docenteUser2)->postJson(route('docente.admision.guardar-en-linea'), ['entrevista_id' => $ent->id])->assertStatus(403);
        $this->actingAs($this->docenteUser2)->postJson(route('docente.admision.cerrar', $ent), $payload)->assertStatus(403);
    }

    public function test_docente_con_clave_inicial_guarda_progreso_con_padres_separados_y_campos_largos_y_refresca_csrf(): void
    {
        $this->docenteUser1->update([
            'must_change_password' => true,
        ]);

        // Endpoint de refresco CSRF disponible para el docente autenticado
        $this->actingAs($this->docenteUser1)
            ->getJson(route('csrf.token'))
            ->assertStatus(200)
            ->assertJsonStructure(['csrf_token']);

        // 1. Autoguardado / Guardar Progreso con must_change_password = true, pareja separada (solo madre, sin padre)
        $draftResp = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.guardar-en-linea'), [
            'entrevista_id' => null,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '74556677',
            'estudiante_nombres' => 'MATEO',
            'estudiante_apellido_paterno' => 'FLORES',
            'estudiante_apellido_materno' => 'DIAZ',
            'estudiante_sexo' => 'M',
            'padre_nombres' => '',
            'madre_nombres' => 'ROSA DIAZ VEGA',
            'madre_telefono' => '987654321 / 912345678 / 999888777', // > 25 chars: debe truncarse sin error SQL
            'apoderado_nombres' => '',
            'padres_casados' => 'No',
            'estado_conyugal' => 'Separados',
            'estado_entrevista' => 'en_progreso',
        ]);

        $draftResp->assertStatus(200)->assertJson([
            'success' => true,
            'estado_entrevista' => 'en_progreso',
        ]);

        $entrevistaId = $draftResp->json('entrevista_id');
        $ent = EntrevistaAdmision::findOrFail($entrevistaId);
        $this->assertSame('', (string) $ent->padre_nombres);
        $this->assertSame('ROSA DIAZ VEGA', $ent->madre_nombres);
        $this->assertLessThanOrEqual(25, mb_strlen((string) $ent->madre_telefono));

        // 2. Cierre completo dejando datos del padre en blanco por estar separados
        $closeResp = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.cerrar', $ent), [
            'entrevista_id' => $ent->id,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '74556677',
            'estudiante_nombres' => 'MATEO',
            'estudiante_apellido_paterno' => 'FLORES',
            'estudiante_apellido_materno' => 'DIAZ',
            'estudiante_sexo' => 'M',
            'padre_nombres' => '',
            'madre_nombres' => 'ROSA DIAZ VEGA',
            'madre_telefono' => '987654321 / 912345678 / 999888777',
            'apoderado_nombres' => '',
            'resultado_conformidad' => 'CONFORME',
            'estado_entrevista' => 'completada',
            'vive_con' => 'Mamá',
            'hermanos_en_ie' => 'No',
            'acuerdo_comunion' => 'Sí',
            'sacramento_bautizo' => 'Sí',
            'sacramento_eucaristia' => 'Sí',
            'eucaristia_importante' => 'Sí',
            'padres_casados' => 'No',
            'estado_conyugal' => 'Separados',
            'enfermedad' => 'No',
            'norma_horario' => 'Sí',
            'norma_corte_cabello' => 'Sí',
            'norma_uniforme' => 'Sí',
            'norma_asistencia' => 'Sí',
            'compromiso_pago' => 'Sí',
            'oblig_reuniones_aula' => 'Sí',
            'oblig_atencion_padres' => 'Sí',
            'oblig_escuela_padres' => 'Sí',
            'oblig_conservacion' => 'Sí',
            'oblig_multa_apafa' => 'Sí',
            'acuerdo_integracion_aulas' => 'Sí',
            'autoriza_comunicacion' => 'Sí',
            'autoriza_fotos_videos' => 'Sí',
            'autoriza_atencion_medica' => 'Sí',
            'autoriza_regresa_solo' => 'Sí',
        ]);

        $closeResp->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame('completada', $ent->fresh()->estado_entrevista);
    }

    public function test_directivos_activos_aparecen_para_asignar_rol_y_pueden_entrevistar_si_se_les_habilita(): void
    {
        $directivoRole = Role::create(['nombre' => 'directivo', 'descripcion' => 'Directivo']);

        $subPrimariaUser = User::create([
            'name' => 'MARINA RUIDIAZ JUAREZ',
            'email' => 'marina@santacruz.edu.pe',
            'dni' => '03367079',
            'password' => bcrypt('03367079'),
            'role_id' => $directivoRole->id,
            'must_change_password' => false,
        ]);
        $subPrimaria = Directivo::create([
            'dni' => '03367079',
            'nombres' => 'MARINA',
            'apellidos' => 'RUIDIAZ JUAREZ',
            'cargo' => Directivo::CARGO_SUBDIRECTOR_PRIMARIA,
            'user_id' => $subPrimariaUser->id,
            'activo' => true,
            'es_entrevistador' => false,
        ]);

        $directoraUser = User::create([
            'name' => 'ROSA DIRECTORA',
            'email' => 'directora@santacruz.edu.pe',
            'dni' => '04455667',
            'password' => bcrypt('04455667'),
            'role_id' => $directivoRole->id,
            'must_change_password' => false,
        ]);
        $directora = Directivo::create([
            'dni' => '04455667',
            'nombres' => 'ROSA',
            'apellidos' => 'DIRECTORA',
            'cargo' => Directivo::CARGO_DIRECTOR,
            'user_id' => $directoraUser->id,
            'activo' => true,
            'es_entrevistador' => false,
        ]);

        // 1. En el listado de admisión del admin deben aparecer los directivos registrados para asignar rol
        $indexAdmin = $this->actingAs($this->adminUser)->get(route('admin.admision.index'));
        $indexAdmin->assertStatus(200);
        $indexAdmin->assertSee('RUIDIAZ JUAREZ, MARINA');
        $indexAdmin->assertSee('Subdirector(a) de Primaria');
        $indexAdmin->assertSee('DIRECTORA, ROSA');
        $indexAdmin->assertSee('Director(a)');

        // 2. Sin rol entrevistador activo, la subdirectora NO puede crear/guardar entrevistas (403)
        $this->actingAs($subPrimariaUser)->get(route('admin.admision.index'))
            ->assertStatus(200)
            ->assertDontSee('Llenar Entrevista en Línea')
            ->assertDontSee('Asignar Rol de Entrevistador');
        $this->actingAs($subPrimariaUser)->get(route('admin.admision.create'))->assertStatus(403);
        $this->actingAs($subPrimariaUser)->postJson(route('admin.admision.directivos.toggle', $subPrimaria))->assertStatus(403);

        // 3. El admin asigna el rol de entrevistador a la Subdirectora de Primaria
        $toggleResp = $this->actingAs($this->adminUser)->postJson(route('admin.admision.directivos.toggle', $subPrimaria));
        $toggleResp->assertStatus(200)->assertJson([
            'success' => true,
            'directivo_id' => $subPrimaria->id,
            'es_entrevistador' => true,
        ]);
        $this->assertTrue((bool) $subPrimaria->fresh()->es_entrevistador);
        $this->assertTrue($subPrimariaUser->fresh()->esEntrevistador());

        // 4. Ya habilitada, ve los botones para entrevistar, crea borrador y lo cierra, sin obtener botones exclusivos de admin
        $indexDir = $this->actingAs($subPrimariaUser->fresh())->get(route('admin.admision.index'));
        $indexDir->assertStatus(200)
            ->assertSee('Llenar Entrevista en Línea')
            ->assertSee('Importar Entrevistas')
            ->assertDontSee('Asignar Rol de Entrevistador');

        $this->actingAs($subPrimariaUser->fresh())->get(route('admin.admision.create'))->assertStatus(200);

        $saveDir = $this->actingAs($subPrimariaUser->fresh())->postJson(route('admin.admision.guardar-en-linea'), [
            'entrevista_id' => null,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '75544332',
            'estudiante_nombres' => 'CAMILA',
            'estudiante_apellido_paterno' => 'TORRES',
            'estudiante_apellido_materno' => 'RUIZ',
            'estudiante_sexo' => 'F',
            'padre_nombres' => 'JORGE TORRES',
            'apoderado_nombres' => 'JORGE TORRES',
            'estado_entrevista' => 'en_progreso',
        ]);
        $saveDir->assertStatus(200)->assertJson(['success' => true]);

        $ent = EntrevistaAdmision::findOrFail($saveDir->json('entrevista_id'));
        $this->assertSame($subPrimariaUser->id, $ent->docente_entrevistador_id);

        // No puede matricular ni eliminar fichas (acciones exclusivas de admin)
        $this->actingAs($subPrimariaUser->fresh())->delete(route('admin.admision.destroy', $ent))->assertStatus(403);
    }

    public function test_admin_edita_entrevista_preserva_entrevistador_original_y_renderiza_respaldo_local_y_csrf_global(): void
    {
        // 1. Docente 1 registra un borrador de entrevista
        $saveDocente = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.guardar-en-linea'), [
            'entrevista_id' => null,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76123456',
            'estudiante_nombres' => 'SOFIA',
            'estudiante_apellido_paterno' => 'VEGA',
            'estudiante_apellido_materno' => 'CRUZ',
            'estudiante_sexo' => 'F',
            'padre_nombres' => 'CARLOS VEGA',
            'apoderado_nombres' => 'CARLOS VEGA',
            'estado_entrevista' => 'en_progreso',
        ]);
        $saveDocente->assertStatus(200);
        $entId = $saveDocente->json('entrevista_id');
        $ent = EntrevistaAdmision::findOrFail($entId);
        $this->assertSame($this->docenteUser1->id, $ent->docente_entrevistador_id);

        // 2. Admin abre el formulario de edición: ve el nombre del docente entrevistador original y los helpers de caché local y CSRF
        $editView = $this->actingAs($this->adminUser)->get(route('admin.admision.edit', $ent));
        $editView->assertStatus(200)
            ->assertSee($this->docenteUser1->name)
            ->assertSee('guardarEnCacheLocal', false)
            ->assertSee('restaurarDesdeCacheLocal', false)
            ->assertSee('sincronizarCsrfGlobal', false);

        // 3. Admin modifica observaciones / fecha y guarda progreso: NO debe cambiar docente_entrevistador_id al admin
        $adminSave = $this->actingAs($this->adminUser)->postJson(route('admin.admision.guardar-en-linea'), [
            'entrevista_id' => $ent->id,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76123456',
            'estudiante_nombres' => 'SOFIA',
            'estudiante_apellido_paterno' => 'VEGA',
            'estudiante_apellido_materno' => 'CRUZ',
            'estudiante_sexo' => 'F',
            'padre_nombres' => 'CARLOS VEGA',
            'apoderado_nombres' => 'CARLOS VEGA',
            'fecha_entrevista' => '2026-12-10',
            'observaciones' => 'Corregido por admin',
            'estado_entrevista' => 'en_progreso',
        ]);
        $adminSave->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame($this->docenteUser1->id, $ent->fresh()->docente_entrevistador_id);
        $this->assertSame('Corregido por admin', $ent->fresh()->observaciones);

        // 4. Admin cierra la entrevista completa: sigue conservando al docente entrevistador original
        $adminClose = $this->actingAs($this->adminUser)->postJson(route('admin.admision.cerrar', $ent), [
            'entrevista_id' => $ent->id,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '76123456',
            'estudiante_nombres' => 'SOFIA',
            'estudiante_apellido_paterno' => 'VEGA',
            'estudiante_apellido_materno' => 'CRUZ',
            'estudiante_sexo' => 'F',
            'padre_nombres' => 'CARLOS VEGA',
            'apoderado_nombres' => 'CARLOS VEGA',
            'fecha_entrevista' => '2026-12-10',
            'observaciones' => 'Cerrada por admin',
            'resultado_conformidad' => 'CONFORME',
            'estado_entrevista' => 'completada',
            'vive_con' => 'Papá',
            'hermanos_en_ie' => 'No',
            'acuerdo_comunion' => 'Sí',
            'sacramento_bautizo' => 'Sí',
            'sacramento_eucaristia' => 'Sí',
            'eucaristia_importante' => 'Sí',
            'padres_casados' => 'Sí',
            'enfermedad' => 'No',
            'norma_horario' => 'Sí',
            'norma_cabello_trenzado' => 'Sí',
            'norma_uniforme' => 'Sí',
            'norma_asistencia' => 'Sí',
            'compromiso_pago' => 'Sí',
            'oblig_reuniones_aula' => 'Sí',
            'oblig_atencion_padres' => 'Sí',
            'oblig_escuela_padres' => 'Sí',
            'oblig_conservacion' => 'Sí',
            'oblig_multa_apafa' => 'Sí',
            'acuerdo_integracion_aulas' => 'Sí',
            'autoriza_comunicacion' => 'Sí',
            'autoriza_fotos_videos' => 'Sí',
            'autoriza_atencion_medica' => 'Sí',
            'autoriza_regresa_solo' => 'Sí',
        ]);
        $adminClose->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame($this->docenteUser1->id, $ent->fresh()->docente_entrevistador_id);
        $this->assertSame('completada', $ent->fresh()->estado_entrevista);
    }

    public function test_filtros_entrevistas_por_fecha_y_entrevistador_con_entrevistas(): void
    {
        $docenteSinEntrevistas = User::create([
            'name' => 'PROF. SIN ENTREVISTAS',
            'email' => 'sin.entrevistas@santacruz.edu.pe',
            'dni' => '29998887',
            'password' => bcrypt('password'),
            'role_id' => $this->docenteUser1->role_id,
            'must_change_password' => false,
        ]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '77001122',
            'estudiante_nombres' => 'ANDRES',
            'estudiante_apellido_paterno' => 'RAMOS',
            'estudiante_apellido_materno' => 'SOLIS',
            'docente_entrevistador_id' => $this->docenteUser1->id,
            'fecha_entrevista' => '2026-12-08',
            'estado' => 'nuevo_ingresante',
            'estado_entrevista' => 'completada',
        ]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_dni' => '77003344',
            'estudiante_nombres' => 'VALERIA',
            'estudiante_apellido_paterno' => 'MENDOZA',
            'estudiante_apellido_materno' => 'CRUZ',
            'docente_entrevistador_id' => $this->docenteUser2->id,
            'fecha_entrevista' => '2026-12-10',
            'estado' => 'nuevo_ingresante',
            'estado_entrevista' => 'completada',
        ]);

        // 1. El filtro de entrevistadores muestra únicamente a quienes han entrevistado
        $indexSinFiltro = $this->actingAs($this->adminUser)->get(route('admin.admision.index', ['ano_postula' => 2027]));
        $indexSinFiltro->assertStatus(200)
            ->assertViewHas('entrevistadoresConEntrevistas', function ($lista) use ($docenteSinEntrevistas) {
                $ids = $lista->pluck('id')->all();
                return in_array($this->docenteUser1->id, $ids, true)
                    && in_array($this->docenteUser2->id, $ids, true)
                    && !in_array($docenteSinEntrevistas->id, $ids, true);
            });

        // 2. Filtro por docente entrevistador
        $porDocente = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'ano_postula' => 2027,
            'docente_id' => $this->docenteUser1->id,
        ]));
        $porDocente->assertStatus(200)
            ->assertSee('RAMOS')
            ->assertDontSee('MENDOZA');

        // 3. Filtro por fecha de entrevista
        $porFecha = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'ano_postula' => 2027,
            'fecha_entrevista' => '2026-12-10',
        ]));
        $porFecha->assertStatus(200)
            ->assertSee('MENDOZA')
            ->assertDontSee('RAMOS');

        // 4. Filtro combinado en admin y filtro por fecha en vista docente
        $combinado = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'ano_postula' => 2027,
            'docente_id' => $this->docenteUser2->id,
            'fecha_entrevista' => '2026-12-10',
        ]));
        $combinado->assertStatus(200)
            ->assertSee('MENDOZA')
            ->assertDontSee('RAMOS');

        $docentePorFecha = $this->actingAs($this->docenteUser1)->get(route('docente.admision.index', [
            'ano_postula' => 2027,
            'fecha_entrevista' => '2026-12-08',
        ]));
        $docentePorFecha->assertStatus(200)->assertSee('RAMOS');

        $docenteOtraFecha = $this->actingAs($this->docenteUser1)->get(route('docente.admision.index', [
            'ano_postula' => 2027,
            'fecha_entrevista' => '2026-12-10',
        ]));
        $docenteOtraFecha->assertStatus(200)->assertDontSee('RAMOS');
    }

    public function test_grado_postula_se_unifica_en_filtro_y_al_guardar_segun_catalogo(): void
    {
        // En setUp() el grado del catálogo es '1° Primaria'. Simular variantes previas guardadas en BD:
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1ro Primaria',
            'estudiante_dni' => '78111111',
            'estudiante_nombres' => 'LUCAS',
            'estudiante_apellido_paterno' => 'VARIANTEUNO',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1ero Primaria',
            'estudiante_dni' => '78222222',
            'estudiante_nombres' => 'SOFIA',
            'estudiante_apellido_paterno' => 'VARIANTEDOS',
            'docente_entrevistador_id' => $this->docenteUser1->id,
        ]);

        // Guardar en línea enviando variante "1ero Primaria" debe normalizarse automáticamente al catálogo
        $guardado = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.guardar-en-linea'), [
            'entrevista_id' => null,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1ero Primaria',
            'estudiante_dni' => '78333333',
            'estudiante_nombres' => 'MATEO',
            'estudiante_apellido_paterno' => 'GUARDADOUNO',
            'estudiante_sexo' => 'M',
            'estado_entrevista' => 'en_progreso',
        ]);
        $guardado->assertStatus(200);
        $this->assertSame('1° Primaria', EntrevistaAdmision::findOrFail($guardado->json('entrevista_id'))->grado_postula);

        // El filtro de grado en admisión debe unificar las variantes en UNA sola opción y encontrar todas al filtrar
        $index = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'ano_postula' => 2027,
            'grado_postula' => '1° Primaria',
        ]));
        $index->assertStatus(200)
            ->assertViewHas('gradosPostulaDisponibles', function ($grados) {
                return $grados->count() === 1 && $grados->first() === '1° Primaria';
            })
            ->assertSee('VARIANTEUNO')
            ->assertSee('VARIANTEDOS')
            ->assertSee('GUARDADOUNO');
    }

    public function test_lista_entrevistas_muestra_columna_orden_y_conserva_pagina_al_editar_y_regresar(): void
    {
        $entrevistasCreadas = [];
        for ($i = 1; $i <= 18; $i++) {
            $entrevistasCreadas[] = EntrevistaAdmision::create([
                'ano_lectivo_postula' => 2027,
                'nivel' => 'primaria',
                'grado_postula' => '1° Primaria',
                'estudiante_dni' => sprintf('79000%03d', $i),
                'estudiante_nombres' => "POSTULANTE{$i}",
                'estudiante_apellido_paterno' => "APELLIDO{$i}",
                'estudiante_apellido_materno' => 'ORDEN',
                'estudiante_sexo' => 'M',
                'apoderado_nombres' => 'APODERADO PRUEBA',
                'apoderado_parentesco' => 'PADRE',
                'docente_entrevistador_id' => $this->docenteUser1->id,
                'estado_entrevista' => 'en_progreso',
                'estado' => 'nuevo_ingresante',
                'respuestas_cuestionario' => [
                    'vive_con' => 'Papá',
                    'hermanos_en_ie' => 'No',
                    'acuerdo_comunion' => 'Sí',
                    'sacramento_bautizo' => 'Sí',
                    'sacramento_eucaristia' => 'No',
                    'eucaristia_importante' => 'Sí',
                    'padres_casados' => 'Sí',
                    'enfermedad' => 'No',
                    'norma_horario' => 'Sí',
                    'norma_corte_cabello' => 'Sí',
                    'norma_uniforme' => 'Sí',
                    'norma_asistencia' => 'Sí',
                    'compromiso_pago' => 'Sí',
                    'oblig_reuniones_aula' => 'Sí',
                    'oblig_atencion_padres' => 'Sí',
                    'oblig_escuela_padres' => 'Sí',
                    'oblig_eucaristia' => 'Sí',
                    'oblig_conservacion' => 'Sí',
                    'oblig_multa_apafa' => 'Sí',
                    'acuerdo_integracion_aulas' => 'Sí',
                    'autoriza_comunicacion' => 'Sí',
                    'autoriza_fotos_videos' => 'Sí',
                    'autoriza_actividades' => 'Sí',
                    'autoriza_atencion_medica' => 'Sí',
                    'autoriza_regresa_solo' => 'Sí',
                ],
            ]);
        }

        // Página 1: verificar encabezado N° antes de Postulante y conteo desde 1
        $page1 = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'ano_postula' => 2027,
            'nivel' => 'primaria',
        ]));
        $page1->assertStatus(200);
        $html1 = $page1->getContent();
        $posNum = strpos($html1, '>N°</th>');
        $posPost = strpos($html1, '>Postulante</th>');
        $this->assertNotFalse($posNum);
        $this->assertNotFalse($posPost);
        $this->assertLessThan($posPost, $posNum);

        // Página 2: 3 últimos elementos (16, 17, 18) y enlace editar con return_to hacia page=2
        $page2 = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'ano_postula' => 2027,
            'nivel' => 'primaria',
            'page' => 2,
        ]));
        $page2->assertStatus(200);
        $html2 = $page2->getContent();
        $this->assertStringContainsString('16', $html2);
        $this->assertStringContainsString('18', $html2);
        $this->assertStringContainsString('page%3D2', $html2);

        $primeraEnPag2 = $entrevistasCreadas[0];

        // Al abrir edición desde página 2 (con return_to o por sesión), el botón Volver y backUrl mantienen page=2
        $editResp = $this->actingAs($this->adminUser)->get(route('admin.admision.edit', $primeraEnPag2));
        $editResp->assertStatus(200);
        $editHtml = $editResp->getContent();
        $this->assertStringContainsString('page=2', $editHtml);
        $this->assertStringContainsString('nivel=primaria', $editHtml);

        // Al cerrar la entrevista conserva la redirección a page=2 y los filtros activos
        $cerrarResp = $this->actingAs($this->adminUser)->postJson(route('admin.admision.cerrar', $primeraEnPag2), [
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => $primeraEnPag2->estudiante_dni,
            'estudiante_nombres' => $primeraEnPag2->estudiante_nombres,
            'estudiante_apellido_paterno' => $primeraEnPag2->estudiante_apellido_paterno,
            'estudiante_sexo' => 'M',
            'apoderado_nombres' => 'APODERADO PRUEBA',
            'resultado_conformidad' => 'CONFORME',
            'estado_entrevista' => 'completada',
            'return_to' => '/admin/admision?ano_postula=2027&nivel=primaria&page=2',
            ...$primeraEnPag2->respuestas_cuestionario,
        ]);
        $cerrarResp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'redirect' => '/admin/admision?ano_postula=2027&nivel=primaria&page=2',
            ]);

        // Eliminar también redirige conservando página 2 mientras queden filas en esa página
        $segundaEnPag2 = $entrevistasCreadas[1];
        $delResp = $this->actingAs($this->adminUser)->delete(route('admin.admision.destroy', $segundaEnPag2), [
            'return_to' => '/admin/admision?ano_postula=2027&nivel=primaria&page=2',
        ]);
        $delResp->assertRedirect('/admin/admision?ano_postula=2027&nivel=primaria&page=2');
    }

    public function test_admin_cierra_entrevista_preserva_entrevistador_original_y_permite_no_regresa_solo_sin_personas_recogen(): void
    {
        $cuestionarioBase = [
            'vive_con' => 'Mamá',
            'hermanos_en_ie' => 'No',
            'acuerdo_comunion' => 'Sí',
            'sacramento_bautizo' => 'Sí',
            'sacramento_eucaristia' => 'No',
            'eucaristia_importante' => 'Sí',
            'padres_casados' => 'No',
            'estado_conyugal' => 'Separados',
            'enfermedad' => 'No',
            'norma_horario' => 'Sí',
            'norma_cabello_trenzado' => 'Sí',
            'norma_uniforme' => 'Sí',
            'norma_asistencia' => 'Sí',
            'compromiso_pago' => 'Sí',
            'oblig_reuniones_aula' => 'Sí',
            'oblig_atencion_padres' => 'Sí',
            'oblig_escuela_padres' => 'Sí',
            'oblig_eucaristia' => 'Sí',
            'oblig_conservacion' => 'Sí',
            'oblig_multa_apafa' => 'Sí',
            'acuerdo_integracion_aulas' => 'Sí',
            'autoriza_comunicacion' => 'Sí',
            'autoriza_fotos_videos' => 'Sí',
            'autoriza_actividades' => 'Sí',
            'autoriza_atencion_medica' => 'Sí',
            'autoriza_regresa_solo' => 'No',
        ];

        $entrevistaDocente = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '79555666',
            'estudiante_nombres' => 'CAMILA',
            'estudiante_apellido_paterno' => 'TORRES',
            'estudiante_apellido_materno' => 'RUIZ',
            'estudiante_sexo' => 'F',
            'madre_nombres' => 'ROSA RUIZ',
            'apoderado_nombres' => 'ROSA RUIZ',
            'apoderado_parentesco' => 'MADRE',
            'docente_entrevistador_id' => $this->docenteUser1->id,
            'estado_entrevista' => 'en_progreso',
            'estado' => 'nuevo_ingresante',
            'respuestas_cuestionario' => $cuestionarioBase,
        ]);

        // Verificar que la vista no obliga a registrar personasRecogen
        $viewResp = $this->actingAs($this->adminUser)->get(route('admin.admision.edit', $entrevistaDocente));
        $viewResp->assertStatus(200);
        $viewResp->assertDontSee("key: 'personasRecogen'", false);

        // El admin registra y cierra marcando CONFORME aun sin personas autorizadas a recoger
        $closeResp = $this->actingAs($this->adminUser)->postJson(route('admin.admision.cerrar', $entrevistaDocente), [
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '79555666',
            'estudiante_nombres' => 'CAMILA',
            'estudiante_apellido_paterno' => 'TORRES',
            'estudiante_apellido_materno' => 'RUIZ',
            'estudiante_sexo' => 'F',
            'madre_nombres' => 'ROSA RUIZ',
            'apoderado_nombres' => 'ROSA RUIZ',
            'apoderado_parentesco' => 'MADRE',
            'resultado_conformidad' => 'CONFORME',
            'estado_entrevista' => 'completada',
            'personas_recogen' => [],
            ...$cuestionarioBase,
        ]);
        $closeResp->assertStatus(200)->assertJson(['success' => true]);

        // Confirmar que se cerró con CONFORME y mantuvo al docente original como entrevistador
        $entrevistaActualizada = $entrevistaDocente->fresh();
        $this->assertEquals('completada', $entrevistaActualizada->estado_entrevista);
        $this->assertEquals('CONFORME', $entrevistaActualizada->resultado_conformidad);
        $this->assertEquals($this->docenteUser1->id, $entrevistaActualizada->docente_entrevistador_id);
        $this->assertNotEquals($this->adminUser->id, $entrevistaActualizada->docente_entrevistador_id);

        // Si el admin vuelve a guardar por guardarEnLinea después de cerrada, sigue manteniendo al docente original
        $saveResp = $this->actingAs($this->adminUser)->postJson(route('admin.admision.guardar-en-linea'), [
            'entrevista_id' => $entrevistaDocente->id,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '79555666',
            'estudiante_nombres' => 'CAMILA',
            'estudiante_apellido_paterno' => 'TORRES',
            'estudiante_apellido_materno' => 'RUIZ',
            'estudiante_sexo' => 'F',
            'apoderado_nombres' => 'ROSA RUIZ',
            'resultado_conformidad' => 'CONFORME',
            'estado_entrevista' => 'completada',
            ...$cuestionarioBase,
        ]);
        $saveResp->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals($this->docenteUser1->id, $entrevistaDocente->fresh()->docente_entrevistador_id);
    }

    public function test_estado_progenitores_verificacion_grado_no_bloqueante_y_hermanos_bidireccionales(): void
    {
        // 1. Verificar que el formulario renderiza Estado (Presente/Ausente), Razón de ausencia, Viudo(a) y verificación de grado
        $formResp = $this->actingAs($this->adminUser)->get(route('admin.admision.create'));
        $formResp->assertStatus(200)
            ->assertSee('Estado del Padre', false)
            ->assertSee('Estado de la Madre', false)
            ->assertSee('Se desconoce el paradero', false)
            ->assertSee('value="Viudo(a)"', false)
            ->assertSee('alCambiarRazonAusencia(', false)
            ->assertSee('verificacionGradoContinuidad', false);

        \App\Models\Grado::firstOrCreate(
            ['nombre' => '2° Primaria', 'nivel' => 'primaria'],
            ['orden' => 2]
        );

        // 2. Estudiante B ya existe en el sistema (1° Primaria en año activo)
        $hermanoExistente = Estudiante::create([
            'dni' => '79888111',
            'nombres' => 'MATEO',
            'apellido_paterno' => 'VALDEZ',
            'apellido_materno' => 'CRUZ',
            'fecha_nacimiento' => '2018-04-10',
            'sexo' => 'M',
            'nivel' => 'primaria',
            'estado' => 'matriculado',
        ]);
        $seccion1 = GradoSeccion::first();
        Matricula::create([
            'estudiante_id' => $hermanoExistente->id,
            'grado_seccion_id' => $seccion1->id,
            'ano_lectivo_id' => $this->anoLectivo->id,
            'estado' => 'matriculado',
        ]);

        // 3. Se entrevista a Estudiante A (nuevo ingresante) registrando estado Ausente/Fallecido -> Viudo(a) y asignando a Estudiante B como hermano
        $guardarA = $this->actingAs($this->docenteUser1)->postJson(route('docente.admision.guardar-en-linea'), [
            'entrevista_id' => null,
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '79888222',
            'estudiante_nombres' => 'LUCIA',
            'estudiante_apellido_paterno' => 'VALDEZ',
            'estudiante_apellido_materno' => 'CRUZ',
            'estudiante_sexo' => 'F',
            'madre_nombres' => 'ROSA CRUZ',
            'apoderado_nombres' => 'ROSA CRUZ',
            'apoderado_parentesco' => 'MADRE',
            'padre_estado' => 'Ausente',
            'padre_razon_ausencia' => 'Fallecido',
            'madre_estado' => 'Presente',
            'estado_conyugal' => 'Viudo(a)',
            'hermanos_en_ie' => 'Sí',
            'hermanos_datos' => [
                [
                    'id' => $hermanoExistente->id,
                    'dni' => $hermanoExistente->dni,
                    'nombre' => 'VALDEZ CRUZ, MATEO',
                    'grado' => '1° Primaria A',
                ],
            ],
            'estado_entrevista' => 'en_progreso',
        ]);
        $guardarA->assertStatus(200)->assertJson(['success' => true]);

        $entrevistaA = EntrevistaAdmision::findOrFail($guardarA->json('entrevista_id'));
        $this->assertEquals('Ausente', $entrevistaA->respuestas_cuestionario['padre_estado'] ?? null);
        $this->assertEquals('Fallecido', $entrevistaA->respuestas_cuestionario['padre_razon_ausencia'] ?? null);
        $this->assertEquals('Presente', $entrevistaA->respuestas_cuestionario['madre_estado'] ?? null);
        $this->assertEquals('Viudo(a)', $entrevistaA->respuestas_cuestionario['estado_conyugal'] ?? null);

        // 4. Al buscar a Estudiante B para entrevistarlo (buscador o DNI exacto), devuelve grado_actual_nombre, grado_siguiente y jala a Estudiante A
        $searchB = $this->actingAs($this->docenteUser1)->getJson(route('docente.admision.buscar-estudiantes', ['q' => '79888111']));
        $searchB->assertStatus(200);
        $dataB = $searchB->json();
        $this->assertNotEmpty($dataB);
        $this->assertEquals('1° Primaria', $dataB[0]['grado_actual_nombre']);
        $this->assertEquals('2° Primaria', $dataB[0]['grado_siguiente']);
        $this->assertNotEmpty($dataB[0]['hermanos_relacionados']);
        $this->assertEquals('79888222', $dataB[0]['hermanos_relacionados'][0]['dni']);
        $this->assertStringContainsString('LUCIA', $dataB[0]['hermanos_relacionados'][0]['nombre']);

        $ctxB = $this->actingAs($this->adminUser)->getJson(route('admin.admision.buscar-estudiantes', ['dni_ficha' => '79888111']));
        $ctxB->assertStatus(200)
            ->assertJsonPath('estudiante.grado_siguiente', '2° Primaria')
            ->assertJsonPath('hermanos_relacionados.0.dni', '79888222');

        // 5. Si Estudiante B ya tiene una ficha abierta sin hermanos cargados, editarla precarga automáticamente a Estudiante A en hermanosInversos
        $entrevistaB = EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '2° Primaria',
            'estudiante_id' => $hermanoExistente->id,
            'estudiante_dni' => $hermanoExistente->dni,
            'estudiante_nombres' => $hermanoExistente->nombres,
            'estudiante_apellido_paterno' => $hermanoExistente->apellido_paterno,
            'estudiante_apellido_materno' => $hermanoExistente->apellido_materno,
            'estudiante_sexo' => 'M',
            'docente_entrevistador_id' => $this->docenteUser1->id,
            'estado_entrevista' => 'en_progreso',
            'estado' => 'nuevo_ingresante',
        ]);

        $editB = $this->actingAs($this->adminUser)->get(route('admin.admision.edit', $entrevistaB));
        $editB->assertStatus(200)
            ->assertViewHas('hermanosInversos', function ($lista) {
                return count($lista) === 1 && ($lista[0]['dni'] ?? null) === '79888222';
            });
    }

    public function test_filtro_explicito_por_ano_2026_no_revierte_a_2027_y_todos_los_filtros_funcionan(): void
    {
        $this->anoLectivo->update(['activo' => false]);
        AnoLectivo::create(['anio' => 2026, 'activo' => true]);

        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2027,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '79111222',
            'estudiante_nombres' => 'DIEGO',
            'estudiante_apellido_paterno' => 'SOLO2027',
            'estudiante_apellido_materno' => 'PEREZ',
            'estudiante_sexo' => 'M',
            'docente_entrevistador_id' => $this->docenteUser1->id,
            'fecha_entrevista' => '2026-12-10',
            'resultado_conformidad' => 'CONFORME',
            'estado_entrevista' => 'completada',
            'estado' => 'nuevo_ingresante',
        ]);

        // 1. Al usar el filtro explícito con ano_postula=2026 (sin fichas en 2026), NO debe saltar a 2027
        $filtro2026 = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'filtrado' => 1,
            'ano_postula' => 2026,
        ]));
        $filtro2026->assertStatus(200)
            ->assertViewHas('anoPostula', 2026)
            ->assertViewHas('totalPostulantes', 0)
            ->assertSee('Admisión e Ingresantes 2026', false)
            ->assertDontSee('SOLO2027');

        // 2. La vista del formulario de filtros incluye hidden filtrado=1 y respeta ruta de docente o admin
        $docenteVista = $this->actingAs($this->docenteUser1)->get(route('docente.admision.index', [
            'filtrado' => 1,
            'ano_postula' => 2027,
        ]));
        $docenteVista->assertStatus(200)
            ->assertSee('name="filtrado" value="1"', false)
            ->assertSee('action="' . route('docente.admision.index') . '"', false);

        // 3. Crear una ficha 2026 y comprobar combinación completa de filtros (año, nivel, grado, conformidad, estado, entrevistador, fecha, búsqueda)
        EntrevistaAdmision::create([
            'ano_lectivo_postula' => 2026,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'estudiante_dni' => '79333444',
            'estudiante_nombres' => 'ELENA',
            'estudiante_apellido_paterno' => 'NUÑEZ',
            'estudiante_apellido_materno' => 'ROJAS',
            'estudiante_sexo' => 'F',
            'docente_entrevistador_id' => $this->docenteUser2->id,
            'fecha_entrevista' => '2026-12-11',
            'resultado_conformidad' => null,
            'estado_entrevista' => 'en_progreso',
            'estado' => 'nuevo_ingresante',
        ]);

        $combinado = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'filtrado' => 1,
            'ano_postula' => 2026,
            'nivel' => 'primaria',
            'grado_postula' => '1° Primaria',
            'resultado_conformidad' => 'PENDIENTE',
            'estado' => 'en_progreso',
            'docente_id' => $this->docenteUser2->id,
            'fecha_entrevista' => '2026-12-11',
            'search' => 'nuñez elena',
        ]));
        $combinado->assertStatus(200)
            ->assertViewHas('anoPostula', 2026)
            ->assertSee('79333444')
            ->assertDontSee('79111222');

        // 4. Filtro "todos" muestra ambos años
        $todos = $this->actingAs($this->adminUser)->get(route('admin.admision.index', [
            'filtrado' => 1,
            'ano_postula' => 'todos',
        ]));
        $todos->assertStatus(200)
            ->assertViewHas('anoPostula', null)
            ->assertSee('79333444')
            ->assertSee('79111222');
    }
}
