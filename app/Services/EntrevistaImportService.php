<?php

namespace App\Services;

use App\Models\AnoLectivo;
use App\Models\Apoderado;
use App\Models\Bimestre;
use App\Models\EntrevistaAdmision;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\GradoSeccion;
use App\Models\Matricula;
use App\Models\MovimientoMatricula;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EntrevistaImportService
{
    /**
     * Procesa y extrae la información de una ficha de entrevista en Excel.
     *
     * @param UploadedFile $file
     * @param int $docenteId
     * @param int $anoPostula
     * @return array
     * @throws \Exception
     */
    public function importarFicha(UploadedFile $file, int $docenteId, ?int $anoPostula = null): array
    {
        if (!$anoPostula) {
            $anoPostula = \App\Models\AnoLectivo::where('activo', true)->value('anio') ?? (int) date('Y');
        }

        $spreadsheet = IOFactory::load($file->getRealPath());
        $datos = $this->extraerDiccionarioDeFicha($spreadsheet);

        // Validar si es una plantilla vacía sin datos de estudiante
        $dniEstudiante = preg_replace('/\D/', '', (string)($datos['est_dni'] ?? ''));
        $nombreCompleto = trim((string)($datos['est_nombres'] ?? ''));

        if (empty($dniEstudiante) && empty($nombreCompleto)) {
            throw new \Exception("La ficha está vacía o sin completar (no contiene D.N.I. ni nombres del estudiante).");
        }

        if (strlen($dniEstudiante) < 8) {
            throw new \Exception("La ficha no contiene un D.N.I. de estudiante válido (se encontraron menos de 8 dígitos).");
        }

        if (empty($nombreCompleto)) {
            throw new \Exception("El nombre y apellidos del estudiante es obligatorio en la ficha.");
        }

        // Separar nombres y apellidos
        [$nombres, $paterno, $materno] = $this->separarNombresApellidos($nombreCompleto);

        // Normalizar fecha de nacimiento
        $fechaNacimiento = $this->parsearFecha($datos['est_fecha_nacimiento'] ?? null);

        // Normalizar fecha de entrevista
        $fechaEntrevista = $this->parsearFecha($datos['fecha_entrevista'] ?? null) ?? now()->toDateString();

        // Determinar grado y nivel
        $gradoPostula = trim((string)($datos['grado'] ?? ''));
        $esSecundaria = !empty($datos['_es_secundaria'])
            || (stripos($gradoPostula, 'secundaria') !== false)
            || array_key_exists('sacramento_confirmacion', $datos)
            || array_key_exists('oblig_actividades_ie', $datos);

        if ($esSecundaria && !str_contains(strtolower($gradoPostula), 'secundaria')) {
            $gradoPostula = !empty($gradoPostula) ? "{$gradoPostula} Secundaria" : "1° Secundaria";
        } elseif (!$esSecundaria && !str_contains(strtolower($gradoPostula), 'primaria')) {
            $gradoPostula = !empty($gradoPostula) ? "{$gradoPostula} Primaria" : "1° Primaria";
        }

        $nivel = $esSecundaria ? 'secundaria' : 'primaria';
        $gradoPostula = self::normalizarGradoPostula($gradoPostula, $nivel);

        // Conformidad
        $conformidadRaw = strtoupper(trim((string)($datos['conformidad'] ?? 'CONFORME')));
        $resultadoConformidad = (str_contains($conformidadRaw, 'NO')) ? 'NO CONFORME' : 'CONFORME';

        // Normalizar Sexo del estudiante ('M' / 'F')
        $sexo = self::normalizarSexo((string)($datos['est_sexo'] ?? $datos['estudiante_sexo'] ?? $datos['sexo'] ?? ''));

        // Recopilar respuestas completas del cuestionario (excluyendo datos básicos de personas)
        $excluidos = [
            'grado', 'est_nombres', 'est_sexo', 'estudiante_sexo', 'sexo', 'est_fecha_nacimiento', 'est_dni',
            'padre_nombres', 'padre_dni', 'padre_grado_estudios', 'padre_ocupacion', 'padre_domicilio', 'padre_telefono',
            'madre_nombres', 'madre_dni', 'madre_grado_estudios', 'madre_ocupacion', 'madre_domicilio', 'madre_telefono',
            'apoderado_nombres', 'apoderado_parentesco', 'apoderado_dni', 'apoderado_grado_estudios', 'apoderado_ocupacion', 'apoderado_domicilio', 'apoderado_telefono',
            'conformidad', 'fecha_entrevista', '_es_secundaria'
        ];
        $cuestionario = array_diff_key($datos, array_flip($excluidos));

        if ($sexo === 'M' && empty($cuestionario['norma_cabello_trenzado'])) {
            $cuestionario['norma_cabello_trenzado'] = 'No aplica';
        } elseif ($sexo === 'F' && empty($cuestionario['norma_corte_cabello'])) {
            $cuestionario['norma_corte_cabello'] = 'No aplica';
        }

        // Guardar o actualizar registro de entrevista
        // Buscamos por nombre de archivo origen o por DNI + apellidos/nombres.
        // Esto previene que dos alumnos (ej. mellizos con mismo DNI en sus fichas) se sobreescriban entre sí.
        $entrevista = EntrevistaAdmision::where('ano_lectivo_postula', $anoPostula)
            ->where(function ($q) use ($dniEstudiante, $nombres, $paterno, $file) {
                $q->where('archivo_excel_origen', $file->getClientOriginalName())
                  ->orWhere(function ($sub) use ($dniEstudiante, $nombres, $paterno) {
                      $sub->where('estudiante_dni', $dniEstudiante)
                          ->where('estudiante_apellido_paterno', mb_strtoupper($paterno))
                          ->where('estudiante_nombres', mb_strtoupper($nombres));
                  });
            })
            ->first();

        if (!$entrevista) {
            $entrevista = new EntrevistaAdmision();
            $entrevista->estudiante_dni = $dniEstudiante;
            $entrevista->ano_lectivo_postula = $anoPostula;
        }

        $entrevista->fill([
            'nivel' => $nivel,
            'grado_postula' => $gradoPostula,
            'estudiante_nombres' => mb_strtoupper($nombres),
            'estudiante_apellido_paterno' => mb_strtoupper($paterno),
            'estudiante_apellido_materno' => mb_strtoupper($materno),
            'estudiante_sexo' => $sexo,
            'estudiante_fecha_nacimiento' => $fechaNacimiento,
            'colegio_procedencia' => $datos['colegio_procedencia'] ?? ($datos['colegio_inicial'] ?? null),
                
                // Padre
                'padre_dni' => preg_replace('/\D/', '', (string)($datos['padre_dni'] ?? '')) ?: null,
                'padre_nombres' => mb_strtoupper(trim((string)($datos['padre_nombres'] ?? ''))),
                'padre_telefono' => trim((string)($datos['padre_telefono'] ?? '')),
                'padre_ocupacion' => mb_strtoupper(trim((string)($datos['padre_ocupacion'] ?? ''))),
                'padre_grado_estudios' => self::normalizarGradoEstudios($datos['padre_grado_estudios'] ?? ''),
                'padre_domicilio' => trim((string)($datos['padre_domicilio'] ?? '')),

                // Madre
                'madre_dni' => preg_replace('/\D/', '', (string)($datos['madre_dni'] ?? '')) ?: null,
                'madre_nombres' => mb_strtoupper(trim((string)($datos['madre_nombres'] ?? ''))),
                'madre_telefono' => trim((string)($datos['madre_telefono'] ?? ($datos['madreTelefono'] ?? ''))),
                'madre_ocupacion' => mb_strtoupper(trim((string)($datos['madre_ocupacion'] ?? ($datos['madreOcupacion'] ?? '')))),
                'madre_grado_estudios' => self::normalizarGradoEstudios($datos['madre_grado_estudios'] ?? ($datos['madreGradoEstudios'] ?? '')),
                'madre_domicilio' => trim((string)($datos['madre_domicilio'] ?? ($datos['madreDomicilio'] ?? ''))),

                // Apoderado
                'apoderado_dni' => preg_replace('/\D/', '', (string)($datos['apoderado_dni'] ?? '')) ?: null,
                'apoderado_nombres' => mb_strtoupper(trim((string)($datos['apoderado_nombres'] ?? ''))),
                'apoderado_telefono' => trim((string)($datos['apoderado_telefono'] ?? '')),
                'apoderado_ocupacion' => mb_strtoupper(trim((string)($datos['apoderado_ocupacion'] ?? ''))),
                'apoderado_grado_estudios' => self::normalizarGradoEstudios($datos['apoderado_grado_estudios'] ?? ''),
                'apoderado_domicilio' => trim((string)($datos['apoderado_domicilio'] ?? '')),
                'apoderado_parentesco' => $this->resolverParentescoApoderado($datos),

                'respuestas_cuestionario' => $cuestionario,
                'docente_entrevistador_id' => $entrevista->docente_entrevistador_id ?: $docenteId,
                'fecha_entrevista' => $fechaEntrevista,
                'resultado_conformidad' => $resultadoConformidad,
                'estado' => 'nuevo_ingresante',
                'estado_entrevista' => 'completada',
                'archivo_excel_origen' => $file->getClientOriginalName(),
        ]);
        $entrevista->save();

        return [
            'id' => $entrevista->id,
            'dni' => $dniEstudiante,
            'estudiante' => $entrevista->nombre_completo_estudiante,
            'grado_postula' => $gradoPostula,
            'conformidad' => $resultadoConformidad,
        ];
    }

    /**
     * Mapeo oficial de fila de la hoja Ficha a código de campo para PRIMARIA.
     */
    public static array $mapaFilasFichaPrimaria = [
        7 => 'grado',
        9 => 'est_nombres',
        10 => 'est_sexo',
        11 => 'est_fecha_nacimiento',
        12 => 'est_dni',
        13 => 'padre_nombres',
        14 => 'padre_dni',
        15 => 'padre_grado_estudios',
        16 => 'padre_ocupacion',
        17 => 'padre_domicilio',
        18 => 'padre_telefono',
        19 => 'madre_nombres',
        20 => 'madre_dni',
        21 => 'madre_grado_estudios',
        22 => 'madre_ocupacion',
        23 => 'madre_domicilio',
        24 => 'madre_telefono',
        25 => 'apoderado_nombres',
        26 => 'apoderado_parentesco',
        27 => 'apoderado_dni',
        28 => 'apoderado_grado_estudios',
        29 => 'apoderado_ocupacion',
        30 => 'apoderado_domicilio',
        31 => 'apoderado_telefono',
        33 => 'num_hermanos',
        34 => 'vive_con',
        35 => 'hermanos_en_ie',
        36 => 'hermanos_en_ie_cantidad',
        37 => 'hermanos_en_ie_nombres',
        38 => 'acuerdo_comunion',
        40 => 'parroquia',
        41 => 'comunidad_zonal',
        42 => 'sacramento_bautizo',
        43 => 'sacramento_eucaristia',
        44 => 'eucaristia_importante',
        45 => 'eucaristia_por_que',
        46 => 'eucaristia_dia',
        48 => 'padres_casados',
        49 => 'estado_conyugal',
        50 => 'enfermedad',
        51 => 'conoce_diagnostico',
        52 => 'diagnostico_cual',
        54 => 'patria_potestad',
        55 => 'persona_dispuesta',
        58 => 'oblig_reuniones_aula',
        59 => 'oblig_atencion_padres',
        60 => 'oblig_escuela_padres',
        61 => 'oblig_eucaristia',
        62 => 'oblig_conservacion',
        63 => 'oblig_multa_apafa',
        65 => 'norma_horario',
        66 => 'norma_corte_cabello',
        67 => 'norma_cabello_trenzado',
        68 => 'norma_uniforme',
        69 => 'norma_asistencia',
        71 => 'compromiso_pago',
        73 => 'autoriza_comunicacion',
        74 => 'autoriza_fotos_videos',
        75 => 'autoriza_actividades',
        76 => 'autoriza_atencion_medica',
        77 => 'autoriza_regresa_solo',
        78 => 'recoge_nombre',
        79 => 'recoge_dni',
        80 => 'acuerdo_integracion_aulas',
        82 => 'conformidad',
        83 => 'fecha_entrevista',
    ];

    /**
     * Mapeo oficial de fila de la hoja Ficha a código de campo para SECUNDARIA.
     */
    public static array $mapaFilasFichaSecundaria = [
        7 => 'grado',
        9 => 'est_nombres',
        10 => 'est_sexo',
        11 => 'est_fecha_nacimiento',
        12 => 'est_dni',
        13 => 'padre_nombres',
        14 => 'padre_dni',
        15 => 'padre_grado_estudios',
        16 => 'padre_ocupacion',
        17 => 'padre_domicilio',
        18 => 'padre_telefono',
        19 => 'madre_nombres',
        20 => 'madre_dni',
        21 => 'madre_grado_estudios',
        22 => 'madre_ocupacion',
        23 => 'madre_domicilio',
        24 => 'madre_telefono',
        25 => 'apoderado_nombres',
        26 => 'apoderado_parentesco',
        27 => 'apoderado_dni',
        28 => 'apoderado_grado_estudios',
        29 => 'apoderado_ocupacion',
        30 => 'apoderado_domicilio',
        31 => 'apoderado_telefono',
        33 => 'num_hermanos',
        34 => 'vive_con',
        35 => 'hermanos_en_ie',
        36 => 'hermanos_en_ie_cantidad',
        37 => 'hermanos_en_ie_nombres',
        38 => 'acuerdo_comunion',
        40 => 'parroquia',
        41 => 'comunidad_zonal',
        42 => 'sacramento_bautizo',
        43 => 'sacramento_eucaristia',
        44 => 'sacramento_confirmacion',
        45 => 'eucaristia_importante',
        46 => 'eucaristia_por_que',
        47 => 'eucaristia_dia',
        49 => 'padres_casados',
        50 => 'estado_conyugal',
        51 => 'enfermedad',
        52 => 'conoce_diagnostico',
        53 => 'diagnostico_cual',
        55 => 'patria_potestad',
        56 => 'persona_dispuesta',
        59 => 'oblig_reuniones_aula',
        60 => 'oblig_atencion_padres',
        61 => 'oblig_escuela_padres',
        62 => 'oblig_conservacion',
        63 => 'oblig_actividades_ie',
        64 => 'oblig_multa_apafa',
        66 => 'norma_horario',
        67 => 'norma_corte_cabello',
        68 => 'norma_cabello_trenzado',
        69 => 'norma_uniforme',
        70 => 'norma_asistencia',
        72 => 'compromiso_pago',
        74 => 'autoriza_comunicacion',
        75 => 'autoriza_fotos_videos',
        76 => 'autoriza_actividades',
        77 => 'autoriza_atencion_medica',
        78 => 'autoriza_regresa_solo',
        79 => 'recoge_nombre',
        80 => 'recoge_dni',
        81 => 'acuerdo_integracion_aulas',
        83 => 'conformidad',
        84 => 'fecha_entrevista',
    ];

    protected function resolverParentescoApoderado(array $datos): string
    {
        $parentescoRaw = trim((string) ($datos['apoderado_parentesco'] ?? ''));
        if ($parentescoRaw !== '' && mb_strtolower($parentescoRaw, 'UTF-8') !== 'no aplica') {
            return mb_strtoupper($parentescoRaw, 'UTF-8');
        }

        if (!empty($datos['apoderado_nombres'])) {
            $patria = trim((string) ($datos['patria_potestad'] ?? ''));
            return $patria !== '' ? mb_strtoupper($patria, 'UTF-8') : 'APODERADO';
        }

        return '';
    }

    /**
     * Extrae el diccionario [codigo => respuesta] del libro de Excel.
     * Prioriza la lectura directa de la hoja «Exportación» (donde Fila 1 = Códigos de campos y Fila 2 = Respuestas).
     * Soporta fallback por número de fila de la hoja «Ficha» (tanto Primaria como Secundaria),
     * y columna F de archivos de trabajo.
     */
    protected function extraerDiccionarioDeFicha(Spreadsheet $spreadsheet): array
    {
        $diccionario = [];

        // Estrategia 1 (Prioritaria): Hoja "Exportación", "Exportacion", "Exportar_Ficha" o similar
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetName = mb_strtolower(trim($sheet->getTitle()), 'UTF-8');
            if (str_contains($sheetName, 'export') || str_contains($sheetName, 'respuest')) {
                $maxCol = $sheet->getHighestColumn();
                $row1 = $sheet->rangeToArray("A1:{$maxCol}1")[0] ?? [];
                $row2 = $sheet->rangeToArray("A2:{$maxCol}2")[0] ?? [];

                if (!empty($row1)) {
                    foreach ($row1 as $idx => $code) {
                        $code = trim((string) $code);
                        if (!empty($code)) {
                            $val = $row2[$idx] ?? '';
                            if (is_string($val) && str_starts_with($val, '=')) {
                                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
                                try {
                                    $calculated = $sheet->getCell("{$colLetter}2")->getCalculatedValue();
                                    if ($calculated !== null && $calculated !== '' && !str_starts_with((string)$calculated, '=')) {
                                        $val = $calculated;
                                    } else {
                                        $val = $sheet->getCell("{$colLetter}2")->getOldCalculatedValue() ?? $val;
                                    }
                                } catch (\Throwable) {
                                    $val = $sheet->getCell("{$colLetter}2")->getOldCalculatedValue() ?? $val;
                                }
                            }
                            $diccionario[$code] = is_string($val) ? trim($val) : $val;
                        }
                    }

                    // Si encontramos los encabezados en la hoja de exportación
                    if (array_key_exists('est_dni', $diccionario) || array_key_exists('est_nombres', $diccionario)) {
                        $dni = preg_replace('/\D/', '', (string)($diccionario['est_dni'] ?? ''));
                        $nombres = trim((string)($diccionario['est_nombres'] ?? ''));
                        
                        // Si es una plantilla sin llenar, alertar explícitamente
                        if (empty($dni) && empty($nombres)) {
                            throw new \Exception("La plantilla de entrevista no contiene datos del estudiante (campos est_nombres y est_dni vacíos).");
                        }

                        // Verificar si la hoja Ficha indica secundaria y respaldar est_sexo si Exportación no lo recalculó
                        $sheetFicha = $spreadsheet->getSheetByName('Ficha');
                        if ($sheetFicha) {
                            $textoEncabezado = (string)$sheetFicha->getCell('A1')->getValue() . ' ' . (string)$sheetFicha->getCell('B7')->getValue();
                            if (stripos($textoEncabezado, 'secundaria') !== false) {
                                $diccionario['_es_secundaria'] = true;
                            }
                            if (empty($diccionario['est_sexo']) && stripos((string)$sheetFicha->getCell('B10')->getValue(), 'sexo') !== false) {
                                $diccionario['est_sexo'] = trim((string)$sheetFicha->getCell('C10')->getValue());
                            }
                            if (empty($diccionario['apoderado_parentesco']) && stripos((string)$sheetFicha->getCell('B26')->getValue(), 'parentesco') !== false) {
                                $diccionario['apoderado_parentesco'] = trim((string)$sheetFicha->getCell('C26')->getValue());
                            }
                        }

                        return $diccionario;
                    }
                }
            }
        }

        // Estrategia 2: Lectura directa de la hoja «Ficha» por número de fila según nivel
        $sheetFicha = $spreadsheet->getSheetByName('Ficha') ?? $spreadsheet->getActiveSheet();
        if ($sheetFicha) {
            // Detectar si la ficha corresponde a secundaria
            $textoEncabezado = (string)$sheetFicha->getCell('A1')->getValue() . ' ' . (string)$sheetFicha->getCell('B7')->getValue();
            $esSecundaria = (stripos($textoEncabezado, 'secundaria') !== false);

            $mapaBase = $esSecundaria ? self::$mapaFilasFichaSecundaria : self::$mapaFilasFichaPrimaria;
            $tieneFilaSexo = stripos((string)$sheetFicha->getCell('B10')->getValue(), 'sexo') !== false;
            $filaParentescoCheck = $tieneFilaSexo ? 26 : 25;
            $tieneFilaParentesco = stripos((string)$sheetFicha->getCell("B{$filaParentescoCheck}")->getValue(), 'parentesco') !== false;

            $mapaFilas = [];
            foreach ($mapaBase as $fila => $codigo) {
                if (!$tieneFilaSexo && $fila === 10) {
                    continue;
                }
                if (!$tieneFilaParentesco && $fila === 26) {
                    continue;
                }
                $filaReal = $fila;
                if (!$tieneFilaParentesco && $fila > 26) {
                    $filaReal--;
                }
                if (!$tieneFilaSexo && $fila > 10) {
                    $filaReal--;
                }
                $mapaFilas[$filaReal] = $codigo;
            }

            foreach ($mapaFilas as $fila => $codigo) {
                $val = $sheetFicha->getCell("C{$fila}")->getValue();
                if (is_string($val) && str_starts_with($val, '=')) {
                    $val = $sheetFicha->getCell("C{$fila}")->getOldCalculatedValue() ?? '';
                }
                $diccionario[$codigo] = is_string($val) ? trim($val) : $val;
            }

            if (!empty($diccionario['est_dni']) || !empty($diccionario['est_nombres'])) {
                return $diccionario;
            }
        }

        // Estrategia 3: Columna F si el archivo proviene de una versión con códigos en columna F
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        for ($r = 1; $r <= $highestRow; $r++) {
            $codigo = trim((string) $sheet->getCell("F{$r}")->getValue());
            $respuesta = $sheet->getCell("C{$r}")->getValue();

            if (is_string($respuesta) && str_starts_with($respuesta, '=')) {
                $respuesta = $sheet->getCell("C{$r}")->getOldCalculatedValue() ?? '';
            }

            if (!empty($codigo) && $codigo !== 'Código' && !str_starts_with($codigo, 'ENCABEZADO')) {
                $diccionario[$codigo] = is_string($respuesta) ? trim($respuesta) : $respuesta;
            }
        }

        if (empty($diccionario['est_dni']) && empty($diccionario['est_nombres'])) {
            throw new \Exception("El archivo Excel no contiene una ficha de entrevista válida o los datos obligatorios del estudiante están vacíos.");
        }

        return $diccionario;
    }

    /**
     * Normaliza valores de sexo/género ingresados desde Excel o formulario ('M' / 'F').
     */
    public static function normalizarSexo(?string $raw): ?string
    {
        $clean = mb_strtoupper(trim((string) $raw), 'UTF-8');
        if ($clean === '') {
            return null;
        }
        if (in_array($clean, ['M', 'MASCULINO', 'HOMBRE', 'VARON', 'VARÓN'], true) || str_starts_with($clean, 'MASC')) {
            return 'M';
        }
        if (in_array($clean, ['F', 'FEMENINO', 'MUJER'], true) || str_starts_with($clean, 'FEM')) {
            return 'F';
        }
        return null;
    }

    /**
     * Separa un string de nombre completo en [nombres, apellido_paterno, apellido_materno].
     */
    public function separarNombresApellidos(string $completo): array
    {
        $completo = trim($completo);

        // Si viene con formato "Apellidos, Nombres"
        if (str_contains($completo, ',')) {
            $partes = explode(',', $completo, 2);
            $apellidos = trim($partes[0]);
            $nombres = trim($partes[1]);
            $apWords = explode(' ', preg_replace('/\s+/', ' ', $apellidos));
            $paterno = $apWords[0] ?? '';
            $materno = isset($apWords[1]) ? implode(' ', array_slice($apWords, 1)) : '';
            return [$nombres, $paterno, $materno];
        }

        // Formato natural "Nombres ApellidoPaterno ApellidoMaterno"
        $words = explode(' ', preg_replace('/\s+/', ' ', $completo));
        $count = count($words);

        if ($count === 1) {
            return [$words[0], '', ''];
        }
        if ($count === 2) {
            return [$words[0], $words[1], ''];
        }
        if ($count === 3) {
            return [$words[0], $words[1], $words[2]];
        }

        // 4 o más palabras: los dos últimos son paterno y materno
        $materno = array_pop($words);
        $paterno = array_pop($words);
        $nombres = implode(' ', $words);

        return [$nombres, $paterno, $materno];
    }

    /**
     * Normaliza las opciones de grado de estudios de los padres y apoderados
     * a las 10 opciones oficiales estándar del sistema educativo.
     */
    public static function normalizarGradoEstudios(?string $raw): string
    {
        if (empty($raw)) return '';
        $clean = mb_strtolower(trim($raw), 'UTF-8');

        if (str_contains($clean, 'sin estudio') || str_contains($clean, 'ningun') || str_contains($clean, 'analfabet')) {
            return 'Sin estudios';
        }
        if (str_contains($clean, 'posgrado') || str_contains($clean, 'postgrado') || str_contains($clean, 'maestri') || str_contains($clean, 'doctor')) {
            return 'Posgrado';
        }
        if (str_contains($clean, 'primaria') && (str_contains($clean, 'inc') || str_contains($clean, 'incom'))) {
            return 'Primaria incompleta';
        }
        if (str_contains($clean, 'primaria')) {
            return 'Primaria completa';
        }
        if (str_contains($clean, 'secundaria') && (str_contains($clean, 'inc') || str_contains($clean, 'incom'))) {
            return 'Secundaria incompleta';
        }
        if (str_contains($clean, 'secundaria')) {
            return 'Secundaria completa';
        }
        if (str_contains($clean, 'tecnic') && (str_contains($clean, 'inc') || str_contains($clean, 'incom'))) {
            return 'Técnico incompleto';
        }
        if (str_contains($clean, 'tecnic')) {
            return 'Técnico completo';
        }
        if ((str_contains($clean, 'universita') || str_contains($clean, 'superior')) && (str_contains($clean, 'inc') || str_contains($clean, 'incom'))) {
            return 'Superior universitario incompleto';
        }
        if (str_contains($clean, 'universita') || str_contains($clean, 'superior')) {
            return 'Superior universitario completo';
        }

        return trim($raw);
    }

    /**
     * Parsea fechas en distintos formatos comunes de Excel.
     */
    protected function parsearFecha($valor): ?string
    {
        if (empty($valor)) {
            return null;
        }

        // Si viene como número serial de fecha de Excel
        if (is_numeric($valor) && $valor > 1000) {
            try {
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($valor))->toDateString();
            } catch (\Exception) {}
        }

        $str = trim((string) $valor);
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'Y/m/d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $str)->toDateString();
            } catch (\Exception) {}
        }

        return null;
    }

    /**
     * Evalúa si la matrícula desde Admisión está habilitada según el cierre de bimestres del año activo.
     * La restricción de los 4 bimestres cerrados aplica solo para postulaciones/continuidad de años futuros (> año activo).
     */
    public function estadoBloqueoMatricula(?EntrevistaAdmision $entrevista = null): array
    {
        $anoActivo = AnoLectivo::where('activo', true)->first();
        $bimestresTotal = $anoActivo ? Bimestre::where('ano_lectivo_id', $anoActivo->id)->count() : 0;
        $bimestresCerrados = $anoActivo ? Bimestre::where('ano_lectivo_id', $anoActivo->id)->where('estado', 'cerrado')->count() : 0;
        $bimestresTodosCerrados = ($anoActivo && $bimestresTotal >= 4 && $bimestresCerrados >= 4);

        $requiereBimestresCerrados = true;
        if ($entrevista && $anoActivo) {
            $anoPostula = (int) ($entrevista->ano_lectivo_postula ?: $anoActivo->anio);
            $requiereBimestresCerrados = $anoPostula > (int) $anoActivo->anio;
        }

        $puedeMatricular = $anoActivo !== null && (!$requiereBimestresCerrados || $bimestresTodosCerrados);

        return [
            'anoActivo' => $anoActivo,
            'bimestresTotal' => $bimestresTotal,
            'bimestresCerrados' => $bimestresCerrados,
            'bimestresTodosCerrados' => $bimestresTodosCerrados,
            'requiereBimestresCerrados' => $requiereBimestresCerrados,
            'puedeMatricular' => $puedeMatricular,
        ];
    }

    /**
     * Asigna sección y formaliza la matrícula de un postulante en una sola transacción segura.
     *
     * @param EntrevistaAdmision $entrevista
     * @param int $gradoSeccionId
     * @param int $anoLectivoId
     * @return array
     * @throws \Exception
     */
    public function matricularPostulante(EntrevistaAdmision $entrevista, int $gradoSeccionId, int $anoLectivoId): array
    {
        if ($entrevista->estado === 'matriculado') {
            throw new \Exception("Este estudiante ya ha sido matriculado previamente.");
        }

        $estadoMatricula = $this->estadoBloqueoMatricula($entrevista);
        if (!$estadoMatricula['puedeMatricular']) {
            $anoActivo = $estadoMatricula['anoActivo'];
            $bimestresCerrados = $estadoMatricula['bimestresCerrados'];
            $anoStr = $anoActivo ? $anoActivo->anio : 'actual';
            throw new \Exception("La opción de matricular está bloqueada para el año de continuidad {$entrevista->ano_lectivo_postula}. Para habilitar la matrícula, deben estar cerrados los 4 bimestres del año lectivo {$anoStr} en el sistema (Actualmente: {$bimestresCerrados}/4 cerrados).");
        }

        $gradoSeccion = GradoSeccion::with('grado', 'seccion')->findOrFail($gradoSeccionId);

        return DB::transaction(function () use ($entrevista, $gradoSeccion, $anoLectivoId) {
            $dni = $entrevista->estudiante_dni;

            // 1. Crear o recuperar usuario del estudiante
            $roleEstudianteId = Role::where('nombre', 'estudiante')->value('id');
            $user = User::firstOrCreate(
                ['dni' => $dni],
                [
                    'name' => "{$entrevista->estudiante_nombres} {$entrevista->estudiante_apellido_paterno}",
                    'email' => $dni . '@santacruz.edu.pe',
                    'password' => Hash::make($dni),
                    'role_id' => $roleEstudianteId,
                    'must_change_password' => true,
                ]
            );

            // 2. Crear o actualizar el registro en Estudiante (si estaba retirado, vuelve a estar activo/matriculado)
            $estudianteExistente = Estudiante::where('dni', $dni)->first();
            $estPrevioRetirado = ($estudianteExistente && $estudianteExistente->estado === 'retirado');

            $estudiante = Estudiante::updateOrCreate(
                ['dni' => $dni],
                [
                    'user_id' => $user->id,
                    'apellido_paterno' => $entrevista->estudiante_apellido_paterno ?: 'APELLIDO',
                    'apellido_materno' => $entrevista->estudiante_apellido_materno ?: '',
                    'nombres' => $entrevista->estudiante_nombres,
                    'fecha_nacimiento' => $entrevista->estudiante_fecha_nacimiento ?: now()->subYears(6)->toDateString(),
                    'sexo' => $entrevista->estudiante_sexo ?: 'M',
                    'nivel' => $gradoSeccion->grado->nivel,
                    'estado' => 'matriculado',
                    'colegio_inicial' => $entrevista->colegio_procedencia,
                ]
            );

            // 3. Crear Apoderados (Padre, Madre y Apoderado si aplica)
            if (!empty($entrevista->padre_dni) || !empty($entrevista->padre_nombres)) {
                Apoderado::updateOrCreate(
                    [
                        'estudiante_dni' => $dni,
                        'parentesco' => 'PADRE'
                    ],
                    [
                        'dni' => $entrevista->padre_dni,
                        'nombres' => $entrevista->padre_nombres,
                        'telefono' => $entrevista->padre_telefono,
                        'direccion' => $entrevista->padre_domicilio,
                        'es_apoderado' => false,
                    ]
                );
            }

            if (!empty($entrevista->madre_dni) || !empty($entrevista->madre_nombres)) {
                Apoderado::updateOrCreate(
                    [
                        'estudiante_dni' => $dni,
                        'parentesco' => 'MADRE'
                    ],
                    [
                        'dni' => $entrevista->madre_dni,
                        'nombres' => $entrevista->madre_nombres,
                        'telefono' => $entrevista->madre_telefono,
                        'direccion' => $entrevista->madre_domicilio,
                        'es_apoderado' => false,
                    ]
                );
            }

            // Registrar Apoderado titular
            $apoDni = $entrevista->apoderado_dni ?: ($entrevista->padre_dni ?: $entrevista->madre_dni);
            $apoNombres = $entrevista->apoderado_nombres ?: ($entrevista->padre_nombres ?: $entrevista->madre_nombres);

            if (!empty($apoDni) && !empty($apoNombres)) {
                Apoderado::updateOrCreate(
                    [
                        'estudiante_dni' => $dni,
                        'dni' => $apoDni,
                    ],
                    [
                        'nombres' => $apoNombres,
                        'telefono' => $entrevista->apoderado_telefono ?: ($entrevista->padre_telefono ?: $entrevista->madre_telefono),
                        'direccion' => $entrevista->apoderado_domicilio ?: ($entrevista->padre_domicilio ?: $entrevista->madre_domicilio),
                        'parentesco' => $entrevista->apoderado_parentesco ?: 'APODERADO',
                        'es_apoderado' => true,
                    ]
                );
            }

            // 4. Crear o reactivar la Matrícula oficial en la sección
            $matriculaExistente = Matricula::where('estudiante_id', $estudiante->id)
                ->where('ano_lectivo_id', $anoLectivoId)
                ->first();
            $matPreviaRetirada = ($matriculaExistente && $matriculaExistente->estado === 'retirado');

            $matricula = Matricula::updateOrCreate(
                [
                    'estudiante_id' => $estudiante->id,
                    'ano_lectivo_id' => $anoLectivoId,
                ],
                [
                    'grado_seccion_id' => $gradoSeccion->id,
                    'estado' => 'matriculado',
                    'tipo_matricula' => 'Regular',
                    'fecha_baja' => null,
                    'motivo_baja' => null,
                    'observaciones_baja' => null,
                ]
            );

            if ($estPrevioRetirado || $matPreviaRetirada) {
                MovimientoMatricula::create([
                    'matricula_id' => $matricula->id,
                    'tipo_movimiento' => 'reincorporacion',
                    'fecha_movimiento' => now()->toDateString(),
                    'motivo' => 'Reincorporación vía Admisión',
                    'observaciones' => "Reingreso tras entrevista para {$gradoSeccion->grado->nombre} {$gradoSeccion->seccion->nombre}.",
                    'user_id' => auth()->id(),
                ]);
            }

            // 5. Actualizar el estado de la ficha de entrevista
            $entrevista->update([
                'estado' => 'matriculado',
                'estudiante_id' => $estudiante->id,
                'matricula_id' => $matricula->id,
                'grado_seccion_asignada_id' => $gradoSeccion->id,
            ]);

            return [
                'estudiante_id' => $estudiante->id,
                'matricula_id' => $matricula->id,
                'seccion' => "{$gradoSeccion->grado->nombre} {$gradoSeccion->seccion->nombre}",
            ];
        });
    }

    /**
     * Normaliza un nombre de grado (ej. "1° Primaria", "1ro Primaria", "1ero Primaria", "Primero Primaria")
     * a "<numero>|<nivel>".
     */
    public static function normalizarGradoKey(?string $nombre, ?string $nivelFallback = null): ?string
    {
        $nombre = trim((string) $nombre);
        if ($nombre === '') {
            return null;
        }

        $lower = mb_strtolower($nombre, 'UTF-8');
        $numero = null;
        if (preg_match('/(\d+)/', $lower, $matches)) {
            $numero = (int) $matches[1];
        } else {
            $ordinales = [
                'primero' => 1, 'primer' => 1, 'primera' => 1,
                'segundo' => 2, 'segunda' => 2,
                'tercero' => 3, 'tercer' => 3, 'tercera' => 3,
                'cuarto' => 4, 'cuarta' => 4,
                'quinto' => 5, 'quinta' => 5,
                'sexto' => 6, 'sexta' => 6,
            ];
            foreach ($ordinales as $palabra => $num) {
                if (str_contains($lower, $palabra)) {
                    $numero = $num;
                    break;
                }
            }
        }

        if ($numero === null) {
            return null;
        }

        if (str_contains($lower, 'secundaria')) {
            $nivel = 'secundaria';
        } elseif (str_contains($lower, 'primaria')) {
            $nivel = 'primaria';
        } else {
            $nivel = strtolower(trim((string) $nivelFallback));
        }

        return $nivel !== '' ? "{$numero}|{$nivel}" : null;
    }

    /**
     * Resuelve un texto de grado postulado al nombre canónico registrado en la tabla grados
     * (por ejemplo, unifica "1° Primaria", "1ero Primaria" y "1ro Primaria" en "1ro Primaria").
     */
    public static function normalizarGradoPostula(?string $raw, ?string $nivelFallback = null): string
    {
        $limpio = trim((string) $raw);
        $nivelNorm = strtolower(trim((string) $nivelFallback));
        $key = self::normalizarGradoKey($limpio, $nivelNorm ?: null);

        if ($key !== null) {
            $catalogo = Grado::select('nombre', 'nivel')->orderBy('orden')->get();
            foreach ($catalogo as $g) {
                if (self::normalizarGradoKey($g->nombre, $g->nivel) === $key) {
                    return $g->nombre;
                }
            }

            [$num, $niv] = explode('|', $key);
            return "{$num}° " . ucfirst($niv);
        }

        return $limpio !== '' ? $limpio : ($nivelNorm === 'secundaria' ? '1° Secundaria' : '1° Primaria');
    }

    /**
     * Resuelve en lote el pase automático de grado conservando la misma sección
     * para entrevistas de continuidad (ej. 1° Primaria B -> 2° Primaria B).
     *
     * @return array<int, array<string, mixed>> Indexado por ID de entrevista.
     */
    public function resolverContinuidadEntrevistas(iterable $entrevistas): array
    {
        $coleccion = collect($entrevistas);
        if ($coleccion->isEmpty()) {
            return [];
        }

        $estIds = $coleccion->pluck('estudiante_id')->filter()->unique()->values();
        $dnis = $coleccion->pluck('estudiante_dni')->map(fn ($d) => trim((string) $d))->filter()->unique()->values();
        $anosPostula = $coleccion->pluck('ano_lectivo_postula')->filter()->map(fn ($a) => (int) $a)->unique()->values();

        $estudiantes = Estudiante::select(['id', 'dni'])
            ->with([
                'matriculas' => fn ($q) => $q->select(['id', 'estudiante_id', 'grado_seccion_id', 'ano_lectivo_id', 'estado'])
                    ->orderByDesc('id')
                    ->with([
                        'gradoSeccion:id,grado_id,seccion_id',
                        'gradoSeccion.grado:id,nombre,nivel,orden',
                        'gradoSeccion.seccion:id,nombre',
                        'anoLectivo:id,anio',
                    ]),
            ])
            ->where(function ($q) use ($estIds, $dnis) {
                if ($estIds->isNotEmpty()) {
                    $q->whereIn('id', $estIds);
                }
                if ($dnis->isNotEmpty()) {
                    $estIds->isNotEmpty() ? $q->orWhereIn('dni', $dnis) : $q->whereIn('dni', $dnis);
                }
            })
            ->get();

        if ($estudiantes->isEmpty()) {
            return [];
        }

        $estudiantesPorId = $estudiantes->keyBy('id');
        $estudiantesPorDni = $estudiantes->keyBy(fn ($e) => trim((string) $e->dni));

        $grados = Grado::orderBy('orden')->get();
        $gradosPorKey = [];
        foreach ($grados as $g) {
            if ($key = $this->normalizarGradoKey($g->nombre, $g->nivel)) {
                $gradosPorKey[$key] = $g;
            }
        }

        $anosPorAnio = AnoLectivo::whereIn('anio', $anosPostula)->get()->keyBy('anio');
        $anoIds = $anosPorAnio->pluck('id');
        $seccionesIndex = GradoSeccion::whereIn('ano_lectivo_id', $anoIds)
            ->where('activo', true)
            ->get()
            ->keyBy(fn ($gs) => "{$gs->ano_lectivo_id}|{$gs->grado_id}|{$gs->seccion_id}");

        $resultado = [];
        foreach ($coleccion as $entrevista) {
            $estudiante = ($entrevista->estudiante_id ? ($estudiantesPorId[$entrevista->estudiante_id] ?? null) : null)
                ?? $estudiantesPorDni[trim((string) $entrevista->estudiante_dni)] ?? null;

            if (!$estudiante) {
                continue;
            }

            $anoTargetNum = (int) $entrevista->ano_lectivo_postula;
            $ultimaMatricula = $estudiante->matriculas->first(function ($m) use ($anoTargetNum) {
                return $m->gradoSeccion
                    && $m->anoLectivo
                    && (int) $m->anoLectivo->anio < $anoTargetNum
                    && !in_array($m->estado, ['retirado', 'egresado'], true);
            });

            if (!$ultimaMatricula) {
                continue;
            }

            $gradoAnterior = $ultimaMatricula->gradoSeccion->grado;
            $seccionAnterior = $ultimaMatricula->gradoSeccion->seccion;
            if (!$gradoAnterior || !$seccionAnterior) {
                continue;
            }

            $gradoKey = $this->normalizarGradoKey($entrevista->grado_postula, $entrevista->nivel);
            $gradoDestino = $gradoKey ? ($gradosPorKey[$gradoKey] ?? null) : null;
            if (!$gradoDestino) {
                $gradoDestino = $grados->first(fn ($g) => $g->orden > $gradoAnterior->orden) ?? $gradoAnterior;
            }

            $anoDestino = $anosPorAnio[$anoTargetNum] ?? null;
            $gsDestino = ($anoDestino && $gradoDestino)
                ? ($seccionesIndex["{$anoDestino->id}|{$gradoDestino->id}|{$seccionAnterior->id}"] ?? null)
                : null;

            $gradoDestinoNombre = $gradoDestino?->nombre ?? $entrevista->grado_postula;

            $resultado[$entrevista->id] = [
                'origen_grado' => $gradoAnterior->nombre,
                'origen_seccion' => $seccionAnterior->nombre,
                'origen_ano' => (int) $ultimaMatricula->anoLectivo->anio,
                'destino_grado' => $gradoDestinoNombre,
                'destino_seccion' => $seccionAnterior->nombre,
                'destino_ano' => $anoTargetNum,
                'grado_seccion_id' => $gsDestino?->id,
                'ano_lectivo_id' => $anoDestino?->id,
                'falta_estructura' => $gsDestino === null,
                'etiqueta' => "{$gradoAnterior->nombre} {$seccionAnterior->nombre} → {$gradoDestinoNombre} {$seccionAnterior->nombre}",
            ];
        }

        return $resultado;
    }

    /**
     * Resuelve el pase de sección automática para una sola entrevista de continuidad.
     */
    public function resolverSeccionContinuidad(EntrevistaAdmision $entrevista): ?array
    {
        return $this->resolverContinuidadEntrevistas([$entrevista])[$entrevista->id] ?? null;
    }

    /**
     * Obtiene las entrevistas de un año elegibles para matrícula masiva:
     * estado pendiente ('nuevo_ingresante'), estado actual 'completada' y conformidad 'CONFORME'.
     */
    public function entrevistasElegiblesContinuidad(int $anoPostula, array $columns = ['*'])
    {
        return EntrevistaAdmision::select($columns)
            ->where('ano_lectivo_postula', $anoPostula)
            ->where('estado', 'nuevo_ingresante')
            ->where('estado_entrevista', 'completada')
            ->where('resultado_conformidad', 'CONFORME')
            ->orderBy('id')
            ->get();
    }

    /**
     * Matricula en lote a todos los postulantes CONFORME y con entrevista Completada
     * con continuidad resuelta para el año indicado, avanzándolos de grado en su misma sección (ej. 1° B -> 2° B).
     *
     * @throws \Exception
     */
    public function matricularContinuidadMasivo(int $anoPostula): array
    {
        $referencia = new EntrevistaAdmision(['ano_lectivo_postula' => $anoPostula]);
        $estadoMatricula = $this->estadoBloqueoMatricula($referencia);
        if (!$estadoMatricula['puedeMatricular']) {
            $anoStr = $estadoMatricula['anoActivo'] ? $estadoMatricula['anoActivo']->anio : 'actual';
            throw new \Exception("La opción de matricular está bloqueada para el año de continuidad {$anoPostula}. Para habilitar la matrícula, deben estar cerrados los 4 bimestres del año lectivo {$anoStr} en el sistema (Actualmente: {$estadoMatricula['bimestresCerrados']}/4 cerrados).");
        }

        $entrevistas = $this->entrevistasElegiblesContinuidad($anoPostula);

        $continuidadMap = $this->resolverContinuidadEntrevistas($entrevistas);
        $matriculados = 0;
        $omitidos = 0;

        foreach ($entrevistas as $entrevista) {
            $info = $continuidadMap[$entrevista->id] ?? null;
            if (!$info || empty($info['grado_seccion_id']) || empty($info['ano_lectivo_id'])) {
                $omitidos++;
                continue;
            }

            $this->matricularPostulante($entrevista, (int) $info['grado_seccion_id'], (int) $info['ano_lectivo_id']);
            $matriculados++;
        }

        // Al promover al siguiente año lectivo, los alumnos de 5to Secundaria del año activo actual pasan a Egresados
        $egresados = 0;
        if ($estadoMatricula['anoActivo'] && $anoPostula > (int) $estadoMatricula['anoActivo']->anio) {
            $egresados = app(EstudianteService::class)->egresarQuintoSecundaria($estadoMatricula['anoActivo']);
        }

        return [
            'matriculados' => $matriculados,
            'omitidos' => $omitidos,
            'egresados' => $egresados,
        ];
    }

    /**
     * Búsqueda en vivo de estudiantes existentes (para reinscripción o hermanos en la IE).
     */
    public function buscarEstudiantes(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }

        $estudiantes = Estudiante::with([
            'familiares',
            'matriculas' => fn ($q) => $q->orderByDesc('id')->with('gradoSeccion.grado', 'gradoSeccion.seccion', 'anoLectivo'),
        ])
        ->where(function ($q) use ($query) {
            \App\Support\SearchHelper::applyTokenSearch($q, $query, [
                'dni',
                'codigo_estudiante',
                'nombres',
                'apellido_paterno',
                'apellido_materno',
            ]);
        })
        ->orderBy('apellido_paterno')
        ->orderBy('apellido_materno')
        ->orderBy('nombres')
        ->limit(20)
        ->get();

        $anoActivo = AnoLectivo::where('activo', true)->first();
        $anioActivo = $anoActivo ? (int) $anoActivo->anio : (int) date('Y');

        return $estudiantes->map(function (Estudiante $estudiante) use ($anioActivo) {
            $ultimaMatricula = $estudiante->matriculas->first();
            $ultimoGrado = $ultimaMatricula?->gradoSeccion?->grado;
            $siguienteGrado = null;
            if ($ultimoGrado) {
                $siguienteGrado = \App\Models\Grado::where('orden', '>', $ultimoGrado->orden)
                    ->orderBy('orden')
                    ->first();
            }

            // Determinar año lectivo sugerido para el siguiente grado (Continuidad)
            $anioMatricula = $ultimaMatricula?->anoLectivo?->anio;
            $esContinuidad = false;
            if ($ultimaMatricula) {
                if ($anioMatricula && (int) $anioMatricula >= $anioActivo) {
                    $anoSiguiente = (int) $anioMatricula + 1;
                    $esContinuidad = true;
                } elseif ($anioMatricula && (int) $anioMatricula < $anioActivo) {
                    $anoSiguiente = (int) $anioActivo;
                    $esContinuidad = false;
                } else {
                    $anoSiguiente = (int) $anioActivo + 1;
                    $esContinuidad = true;
                }
            } else {
                $anoSiguiente = (int) $anioActivo;
                $esContinuidad = false;
            }

            // Familiares
            $padre = $estudiante->familiares->first(fn ($f) => in_array(strtoupper($f->parentesco ?? ''), ['PADRE', 'PAPA', 'PAPÁ']));
            $madre = $estudiante->familiares->first(fn ($f) => in_array(strtoupper($f->parentesco ?? ''), ['MADRE', 'MAMA', 'MAMÁ']));
            $apoderado = $estudiante->familiares->first(fn ($f) => $f->es_apoderado) ?? $estudiante->familiares->first();

            return [
                'id' => $estudiante->id,
                'dni' => $estudiante->dni,
                'nombres' => $estudiante->nombres,
                'apellido_paterno' => $estudiante->apellido_paterno,
                'apellido_materno' => $estudiante->apellido_materno,
                'nombre_completo' => trim("{$estudiante->apellido_paterno} {$estudiante->apellido_materno}, {$estudiante->nombres}"),
                'sexo' => $estudiante->sexo,
                'fecha_nacimiento' => $estudiante->fecha_nacimiento?->format('Y-m-d'),
                'nivel_actual' => $ultimoGrado?->nivel ?? $estudiante->nivel,
                'grado_actual_nombre' => $ultimoGrado?->nombre,
                'grado_actual' => $ultimoGrado ? "{$ultimoGrado->nombre} {$ultimaMatricula->gradoSeccion->seccion?->nombre}" : null,
                'grado_siguiente' => $siguienteGrado?->nombre ?? ($ultimoGrado?->nombre ?? '1° Primaria'),
                'nivel_siguiente' => $siguienteGrado?->nivel ?? ($estudiante->nivel ?? 'primaria'),
                'ano_siguiente' => $anoSiguiente,
                'es_continuidad' => $esContinuidad,
                'ultimo_ano' => $anioMatricula,
                'colegio_procedencia' => 'I.E.P. Santísima Cruz',
                'hermanos_relacionados' => $this->buscarHermanosInversos($estudiante->dni, $estudiante->id),
                'padre' => $padre ? [
                    'dni' => $padre->dni,
                    'nombres' => $padre->nombre_completo,
                    'telefono' => $padre->telefono,
                    'domicilio' => $padre->direccion,
                    'ocupacion' => '',
                    'grado_estudios' => '',
                ] : null,
                'madre' => $madre ? [
                    'dni' => $madre->dni,
                    'nombres' => $madre->nombre_completo,
                    'telefono' => $madre->telefono,
                    'domicilio' => $madre->direccion,
                    'ocupacion' => '',
                    'grado_estudios' => '',
                ] : null,
                'apoderado' => $apoderado ? [
                    'dni' => $apoderado->dni,
                    'nombres' => $apoderado->nombre_completo,
                    'telefono' => $apoderado->telefono,
                    'domicilio' => $apoderado->direccion,
                    'parentesco' => $apoderado->parentesco,
                    'ocupacion' => '',
                    'grado_estudios' => '',
                ] : null,
            ];
        })->toArray();
    }

    /**
     * Busca entrevistas previas donde el estudiante fue registrado como hermano(a) en Pregunta 20,
     * para jalar automáticamente al hermano entrevistado al iniciar o abrir su propia ficha.
     */
    public function buscarHermanosInversos(?string $dniEstudiante, ?int $estudianteId = null, ?int $excluirEntrevistaId = null): array
    {
        $dniLimpiado = preg_replace('/\D/', '', (string) ($dniEstudiante ?? ''));
        if ($dniLimpiado === '' && !$estudianteId) {
            return [];
        }

        $entrevistas = EntrevistaAdmision::with([
                'estudiante.matriculas' => fn ($q) => $q->orderByDesc('id')->with('gradoSeccion.grado', 'gradoSeccion.seccion'),
            ])
            ->whereNotNull('hermanos_datos')
            ->when($excluirEntrevistaId, fn ($q) => $q->where('id', '!=', $excluirEntrevistaId))
            ->orderByDesc('updated_at')
            ->get();

        $resultado = [];
        $vistos = [];

        foreach ($entrevistas as $ent) {
            if (!is_array($ent->hermanos_datos) || empty($ent->hermanos_datos)) {
                continue;
            }

            $dniEnt = preg_replace('/\D/', '', (string) ($ent->estudiante_dni ?? ''));
            if ($dniLimpiado !== '' && $dniEnt === $dniLimpiado) {
                continue;
            }
            if ($estudianteId && $ent->estudiante_id && (int) $ent->estudiante_id === $estudianteId) {
                continue;
            }

            $coincideHermano = false;
            foreach ($ent->hermanos_datos as $h) {
                $hDni = preg_replace('/\D/', '', (string) ($h['dni'] ?? ''));
                $hId = !empty($h['id']) ? (int) $h['id'] : null;
                if (($dniLimpiado !== '' && $hDni === $dniLimpiado) || ($estudianteId && $hId === $estudianteId)) {
                    $coincideHermano = true;
                    break;
                }
            }

            if (!$coincideHermano) {
                continue;
            }

            $nombre = mb_strtoupper(trim(
                trim(($ent->estudiante_apellido_paterno ?? '') . ' ' . ($ent->estudiante_apellido_materno ?? ''))
                . ', '
                . ($ent->estudiante_nombres ?? '')
            ), 'UTF-8');
            $nombre = trim($nombre, ', ');
            if ($nombre === '') {
                continue;
            }

            $claveUnica = ($dniEnt !== '' && !str_starts_with((string) $ent->estudiante_dni, 'BORRADOR'))
                ? 'dni:' . $dniEnt
                : 'nom:' . $nombre;

            if (isset($vistos[$claveUnica])) {
                continue;
            }
            $vistos[$claveUnica] = true;

            $matriculaEst = $ent->estudiante?->matriculas?->first();
            $gradoTexto = $matriculaEst?->gradoSeccion?->grado
                ? trim($matriculaEst->gradoSeccion->grado->nombre . ' ' . ($matriculaEst->gradoSeccion->seccion?->nombre ?? ''))
                : ($ent->grado_postula ? "Postula: {$ent->grado_postula} ({$ent->ano_lectivo_postula})" : '');

            $resultado[] = [
                'id' => $ent->estudiante_id,
                'dni' => str_starts_with((string) ($ent->estudiante_dni ?? ''), 'BORRADOR') ? '' : ($ent->estudiante_dni ?? ''),
                'nombre' => $nombre,
                'grado' => $gradoTexto,
                'entrevista_id' => $ent->id,
            ];
        }

        return $resultado;
    }

    /**
     * Devuelve información del estudiante y hermanos vinculados por DNI exacto para verificación y autocompletado.
     */
    public function obtenerContextoFichaPorDni(string $dni, ?int $excluirEntrevistaId = null): array
    {
        $dniLimpiado = preg_replace('/\D/', '', $dni);
        if (strlen($dniLimpiado) < 8) {
            return ['estudiante' => null, 'hermanos_relacionados' => []];
        }

        $coincidencia = collect($this->buscarEstudiantes($dniLimpiado))
            ->first(fn ($e) => preg_replace('/\D/', '', (string) ($e['dni'] ?? '')) === $dniLimpiado);

        $hermanos = $coincidencia['hermanos_relacionados']
            ?? $this->buscarHermanosInversos($dniLimpiado, $coincidencia['id'] ?? null, $excluirEntrevistaId);

        return [
            'estudiante' => $coincidencia,
            'hermanos_relacionados' => $hermanos,
        ];
    }

    /**
     * Guarda el progreso o actualiza una ficha de entrevista completada en línea.
     */
    public function guardarEntrevistaEnLinea(array $datos, int $docenteId, ?int $entrevistaId = null, string $estadoEntrevista = 'en_progreso'): EntrevistaAdmision
    {
        $dniEstudiante = preg_replace('/\D/', '', $datos['estudiante_dni'] ?? ($datos['est_dni'] ?? ''));
        $anoPostula = (int) ($datos['ano_lectivo_postula'] ?? ($datos['ano_postula'] ?? 2026));
        $nivel = strtolower(trim($datos['nivel'] ?? 'primaria')) === 'secundaria' ? 'secundaria' : 'primaria';
        $gradoRaw = trim($datos['grado_postula'] ?? ($datos['grado'] ?? ($nivel === 'secundaria' ? '1ro Secundaria' : '1ro Primaria')));
        $gradoPostula = self::normalizarGradoPostula($gradoRaw, $nivel);

        // Género y regla condicional
        $sexo = in_array(strtoupper(trim($datos['estudiante_sexo'] ?? '')), ['M', 'F']) ? strtoupper(trim($datos['estudiante_sexo'])) : null;

        // Separar nombres si no vienen separados
        $nombres = trim($datos['estudiante_nombres'] ?? '');
        $paterno = trim($datos['estudiante_apellido_paterno'] ?? '');
        $materno = trim($datos['estudiante_apellido_materno'] ?? '');
        if (empty($paterno) && empty($materno) && !empty($nombres)) {
            [$n, $p, $m] = $this->separarNombresApellidos($nombres);
            $nombres = $n;
            $paterno = $p;
            $materno = $m;
        }

        // Hermanos en la IE
        $hermanosDatos = is_array($datos['hermanos_datos'] ?? null) ? $datos['hermanos_datos'] : [];
        $tieneHermanosIE = ($datos['hermanos_en_ie'] ?? 'No') === 'Sí' || !empty($hermanosDatos);
        $cantHermanosIE = count($hermanosDatos);
        $nombresHermanosIE = !empty($hermanosDatos)
            ? implode(' ; ', array_map(fn ($h) => ($h['nombre'] ?? '') . (!empty($h['grado']) ? " ({$h['grado']})" : ''), $hermanosDatos))
            : ($datos['hermanos_en_ie_nombres'] ?? '');

        // Convivencia familiar (Pregunta 19): puede ser array de checks
        $viveCon = $datos['vive_con'] ?? '';
        if (is_array($viveCon)) {
            $viveCon = implode(', ', array_filter($viveCon));
        }

        // Días de eucaristía (Pregunta 27.3): puede ser array de checks
        $eucaristiaDia = $datos['eucaristia_dia'] ?? '';
        if (is_array($eucaristiaDia)) {
            $eucaristiaDia = implode(', ', array_filter($eucaristiaDia));
        }

        // Personas autorizadas a recoger al estudiante (cuando autoriza_regresa_solo === 'No')
        $personasRecogen = is_array($datos['personas_recogen'] ?? null) ? $datos['personas_recogen'] : [];
        $recogeNombre = trim($datos['recoge_nombre'] ?? '');
        $recogeDni = trim($datos['recoge_dni'] ?? '');

        if (!empty($personasRecogen)) {
            $recogeNombre = implode(' ; ', array_filter(array_map(function ($p) {
                $nom = trim($p['nombre'] ?? '');
                $par = trim($p['parentesco'] ?? '');
                return $nom ? ($nom . ($par ? " ({$par})" : '')) : '';
            }, $personasRecogen)));

            $recogeDni = implode(' ; ', array_filter(array_map(function ($p) {
                return trim($p['dni'] ?? '');
            }, $personasRecogen)));
        }

        // Regla condicional de corte de cabello vs trenzas por género
        $corteCabello = $datos['norma_corte_cabello'] ?? '';
        $cabelloTrenzado = $datos['norma_cabello_trenzado'] ?? '';
        if ($sexo === 'M') {
            $cabelloTrenzado = 'No aplica';
        } elseif ($sexo === 'F') {
            $corteCabello = 'No aplica';
        }

        // Armar array de respuestas del cuestionario sin forzar valores por defecto
        $cuestionario = [
            'padre_estado' => $datos['padre_estado'] ?? '',
            'padre_razon_ausencia' => ($datos['padre_estado'] ?? '') === 'Ausente' ? ($datos['padre_razon_ausencia'] ?? '') : '',
            'madre_estado' => $datos['madre_estado'] ?? '',
            'madre_razon_ausencia' => ($datos['madre_estado'] ?? '') === 'Ausente' ? ($datos['madre_razon_ausencia'] ?? '') : '',
            'num_hermanos' => isset($datos['num_hermanos']) && $datos['num_hermanos'] !== '' ? (int) $datos['num_hermanos'] : '',
            'vive_con' => $viveCon,
            'hermanos_en_ie' => $datos['hermanos_en_ie'] ?? ($tieneHermanosIE ? 'Sí' : ''),
            'hermanos_en_ie_cantidad' => $cantHermanosIE,
            'hermanos_en_ie_nombres' => $nombresHermanosIE,
            'acuerdo_comunion' => $datos['acuerdo_comunion'] ?? '',
            'parroquia' => $datos['parroquia'] ?? '',
            'comunidad_zonal' => $datos['comunidad_zonal'] ?? '',
            'sacramento_bautizo' => $datos['sacramento_bautizo'] ?? '',
            'sacramento_eucaristia' => $datos['sacramento_eucaristia'] ?? '',
            'sacramento_confirmacion' => $datos['sacramento_confirmacion'] ?? ($nivel === 'secundaria' ? '' : 'No aplica'),
            'eucaristia_importante' => $datos['eucaristia_importante'] ?? '',
            'eucaristia_por_que' => $datos['eucaristia_por_que'] ?? '',
            'eucaristia_dia' => $eucaristiaDia,
            'padres_casados' => $datos['padres_casados'] ?? '',
            'estado_conyugal' => $datos['estado_conyugal'] ?? '',
            'enfermedad' => $datos['enfermedad'] ?? '',
            'conoce_diagnostico' => $datos['conoce_diagnostico'] ?? '',
            'diagnostico_cual' => $datos['diagnostico_cual'] ?? '',
            'patria_potestad' => $datos['patria_potestad'] ?? '',
            'persona_dispuesta' => $datos['persona_dispuesta'] ?? '',
            'oblig_reuniones_aula' => $datos['oblig_reuniones_aula'] ?? '',
            'oblig_atencion_padres' => $datos['oblig_atencion_padres'] ?? '',
            'oblig_escuela_padres' => $datos['oblig_escuela_padres'] ?? '',
            'oblig_eucaristia' => $datos['oblig_eucaristia'] ?? ($nivel === 'primaria' ? '' : 'No aplica'),
            'oblig_conservacion' => $datos['oblig_conservacion'] ?? '',
            'oblig_actividades_ie' => $datos['oblig_actividades_ie'] ?? ($nivel === 'secundaria' ? '' : 'No aplica'),
            'oblig_multa_apafa' => $datos['oblig_multa_apafa'] ?? '',
            'norma_horario' => $datos['norma_horario'] ?? '',
            'norma_corte_cabello' => $corteCabello,
            'norma_cabello_trenzado' => $cabelloTrenzado,
            'norma_uniforme' => $datos['norma_uniforme'] ?? '',
            'norma_asistencia' => $datos['norma_asistencia'] ?? '',
            'compromiso_pago' => $datos['compromiso_pago'] ?? '',
            'autoriza_comunicacion' => $datos['autoriza_comunicacion'] ?? '',
            'autoriza_fotos_videos' => $datos['autoriza_fotos_videos'] ?? '',
            'autoriza_actividades' => $datos['autoriza_actividades'] ?? '',
            'autoriza_atencion_medica' => $datos['autoriza_atencion_medica'] ?? '',
            'autoriza_regresa_solo' => $datos['autoriza_regresa_solo'] ?? '',
            'personas_recogen' => $personasRecogen,
            'recoge_nombre' => $recogeNombre,
            'recoge_dni' => $recogeDni,
            'acuerdo_integracion_aulas' => $datos['acuerdo_integracion_aulas'] ?? '',
        ];

        $resultadoConformidad = !empty($datos['resultado_conformidad']) ? strtoupper(trim($datos['resultado_conformidad'])) : null;

        // Validación estricta al cerrar la entrevista
        if ($estadoEntrevista === 'completada') {
            if (empty($resultadoConformidad)) {
                throw new \Exception("Debe seleccionar el Resultado de Conformidad (CONFORME o NO CONFORME) para cerrar la entrevista.");
            }

            if ($resultadoConformidad === 'CONFORME') {
                $faltantes = [];
                if (empty($dniEstudiante) || strlen($dniEstudiante) < 8) $faltantes[] = 'DNI del Estudiante (8 dígitos)';
                if (empty($nombres)) $faltantes[] = 'Nombres del Estudiante';
                if (empty($paterno)) $faltantes[] = 'Apellido Paterno';
                if (empty($sexo)) $faltantes[] = 'Género/Sexo del Estudiante';
                if (empty($cuestionario['vive_con'])) $faltantes[] = 'Pregunta 19: Con quién vive el estudiante';
                if (empty($cuestionario['hermanos_en_ie'])) $faltantes[] = 'Pregunta 20: Hermanos en la IE';
                if (empty($cuestionario['acuerdo_comunion'])) $faltantes[] = 'Pregunta 23: Axiología Institucional';
                if (empty($cuestionario['sacramento_bautizo'])) $faltantes[] = 'Pregunta 26.1: Bautizo';
                if (empty($cuestionario['sacramento_eucaristia'])) $faltantes[] = 'Pregunta 26.2: Primera Comunión';
                if ($nivel === 'secundaria' && empty($cuestionario['sacramento_confirmacion'])) $faltantes[] = 'Pregunta 26.3: Confirmación';
                if (empty($cuestionario['eucaristia_importante'])) $faltantes[] = 'Pregunta 27.1: Importancia de la Eucaristía';
                if (empty($cuestionario['padres_casados'])) $faltantes[] = 'Pregunta 28: ¿Padres casados?';
                if (empty($cuestionario['enfermedad'])) $faltantes[] = 'Pregunta 29: Enfermedad';
                if (empty($cuestionario['norma_horario'])) $faltantes[] = 'Norma: Horario de entrada';
                if ($sexo === 'M' && (empty($cuestionario['norma_corte_cabello']) || $cuestionario['norma_corte_cabello'] === 'No aplica')) {
                    $faltantes[] = 'Norma: Corte de cabello escolar';
                }
                if ($sexo === 'F' && (empty($cuestionario['norma_cabello_trenzado']) || $cuestionario['norma_cabello_trenzado'] === 'No aplica')) {
                    $faltantes[] = 'Norma: Cabello trenzado';
                }
                if (empty($cuestionario['norma_uniforme'])) $faltantes[] = 'Norma: Uso de uniforme';
                if (empty($cuestionario['norma_asistencia'])) $faltantes[] = 'Norma: Asistencia y puntualidad';
                if (empty($cuestionario['compromiso_pago'])) $faltantes[] = 'Compromiso económico de pensiones';
                if (empty($cuestionario['oblig_reuniones_aula'])) $faltantes[] = 'Obligación: Reuniones de aula';
                if (empty($cuestionario['oblig_atencion_padres'])) $faltantes[] = 'Obligación: Atención a Padres';
                if (empty($cuestionario['oblig_escuela_padres'])) $faltantes[] = 'Obligación: Escuela para Padres';
                if (empty($cuestionario['oblig_conservacion'])) $faltantes[] = 'Obligación: Conservación de ambientes';
                if (empty($cuestionario['oblig_multa_apafa'])) $faltantes[] = 'Obligación: Multa APAFA';
                if (empty($cuestionario['acuerdo_integracion_aulas'])) $faltantes[] = 'Obligación: Integración de aulas';
                if (empty($cuestionario['autoriza_comunicacion'])) $faltantes[] = 'Autorización: Comunicaciones WhatsApp';
                if (empty($cuestionario['autoriza_fotos_videos'])) $faltantes[] = 'Autorización: Fotos y videos';
                if (empty($cuestionario['autoriza_atencion_medica'])) $faltantes[] = 'Autorización: Atención médica';
                if (empty($cuestionario['autoriza_regresa_solo'])) {
                    $faltantes[] = 'Autorización: Retiro del estudiante (¿Regresa solo?)';
                }

                if (!empty($faltantes)) {
                    throw new \Exception("No se puede dar CONFORMIDAD si aún hay campos obligatorios sin marcar: " . implode(', ', array_slice($faltantes, 0, 4)) . (count($faltantes) > 4 ? ' y otros más.' : '.'));
                }
            }
        }

        $payload = [
            'ano_lectivo_postula' => $anoPostula,
            'nivel' => $nivel,
            'grado_postula' => $this->limitarTexto($gradoPostula, 50),
            'estudiante_dni' => $this->limitarTexto($dniEstudiante, 15) ?: ($entrevistaId ? null : 'BORRADOR-' . bin2hex(random_bytes(3))),
            'estudiante_nombres' => $this->limitarTexto(mb_strtoupper($nombres), 100),
            'estudiante_apellido_paterno' => $this->limitarTexto(mb_strtoupper($paterno), 100),
            'estudiante_apellido_materno' => $this->limitarTexto(mb_strtoupper($materno), 100),
            'estudiante_sexo' => $sexo,
            'estudiante_fecha_nacimiento' => $this->parsearFecha($datos['estudiante_fecha_nacimiento'] ?? null),
            'colegio_procedencia' => $this->limitarTextoOpcional($datos['colegio_procedencia'] ?? null, 150),

            // Padre
            'padre_dni' => $this->limitarTextoOpcional(preg_replace('/\D/', '', $datos['padre_dni'] ?? '') ?: null, 15),
            'padre_nombres' => $this->limitarTexto(mb_strtoupper(trim($datos['padre_nombres'] ?? '')), 150),
            'padre_telefono' => $this->limitarTexto(trim($datos['padre_telefono'] ?? ''), 25),
            'padre_ocupacion' => $this->limitarTexto(mb_strtoupper(trim($datos['padre_ocupacion'] ?? '')), 100),
            'padre_grado_estudios' => $this->limitarTexto(self::normalizarGradoEstudios($datos['padre_grado_estudios'] ?? ($datos['padreGradoEstudios'] ?? '')), 100),
            'padre_domicilio' => trim($datos['padre_domicilio'] ?? ''),

            // Madre
            'madre_dni' => $this->limitarTextoOpcional(preg_replace('/\D/', '', $datos['madre_dni'] ?? '') ?: null, 15),
            'madre_nombres' => $this->limitarTexto(mb_strtoupper(trim($datos['madre_nombres'] ?? '')), 150),
            'madre_telefono' => $this->limitarTexto(trim($datos['madre_telefono'] ?? ($datos['madreTelefono'] ?? '')), 25),
            'madre_ocupacion' => $this->limitarTexto(mb_strtoupper(trim($datos['madre_ocupacion'] ?? ($datos['madreOcupacion'] ?? ''))), 100),
            'madre_grado_estudios' => $this->limitarTexto(self::normalizarGradoEstudios($datos['madre_grado_estudios'] ?? ($datos['madreGradoEstudios'] ?? '')), 100),
            'madre_domicilio' => trim($datos['madre_domicilio'] ?? ($datos['madreDomicilio'] ?? '')),

            // Apoderado
            'apoderado_dni' => $this->limitarTextoOpcional(preg_replace('/\D/', '', $datos['apoderado_dni'] ?? '') ?: null, 15),
            'apoderado_nombres' => $this->limitarTexto(mb_strtoupper(trim($datos['apoderado_nombres'] ?? '')), 150),
            'apoderado_telefono' => $this->limitarTexto(trim($datos['apoderado_telefono'] ?? ''), 25),
            'apoderado_ocupacion' => $this->limitarTexto(mb_strtoupper(trim($datos['apoderado_ocupacion'] ?? '')), 100),
            'apoderado_grado_estudios' => $this->limitarTexto(self::normalizarGradoEstudios($datos['apoderado_grado_estudios'] ?? ($datos['apoderadoGradoEstudios'] ?? '')), 100),
            'apoderado_domicilio' => trim($datos['apoderado_domicilio'] ?? ''),
            'apoderado_parentesco' => $this->limitarTexto(mb_strtoupper(trim($datos['apoderado_parentesco'] ?? 'APODERADO')), 50),

            'respuestas_cuestionario' => $cuestionario,
            'hermanos_datos' => $hermanosDatos,
            'docente_entrevistador_id' => $docenteId,
            'fecha_entrevista' => $this->parsearFecha($datos['fecha_entrevista'] ?? null) ?? now()->toDateString(),
            'resultado_conformidad' => !empty($datos['resultado_conformidad']) ? strtoupper(trim($datos['resultado_conformidad'])) : null,
            'estado_entrevista' => $estadoEntrevista,
            'observaciones' => $datos['observaciones'] ?? null,
        ];

        if ($entrevistaId) {
            $entrevista = EntrevistaAdmision::findOrFail($entrevistaId);
            if (empty($dniEstudiante)) {
                unset($payload['estudiante_dni']);
            }
            if (!empty($entrevista->docente_entrevistador_id)) {
                unset($payload['docente_entrevistador_id']);
            }
            $entrevista->update($payload);
            return $entrevista;
        }

        if (strlen($dniEstudiante) >= 8) {
            // Reutilizar únicamente un borrador abierto del mismo entrevistador en ese año;
            // nunca sobrescribir una ficha ya completada, matriculada o de otro año lectivo.
            $borradorExistente = EntrevistaAdmision::where('estudiante_dni', $dniEstudiante)
                ->where('ano_lectivo_postula', $anoPostula)
                ->where('estado_entrevista', 'en_progreso')
                ->where('estado', '!=', 'matriculado')
                ->where('docente_entrevistador_id', $docenteId)
                ->first();

            if ($borradorExistente) {
                if (!empty($borradorExistente->docente_entrevistador_id)) {
                    unset($payload['docente_entrevistador_id']);
                }
                $borradorExistente->update($payload);
                return $borradorExistente;
            }
        }

        return EntrevistaAdmision::create($payload);
    }

    /**
     * Genera o entrega el archivo Excel oficial (Formato 1) listo para ser descargado y llenado.
     * Entrega directamente la plantilla fiel con validaciones de listas desplegables,
     * fórmulas de estado, hojas de exportación y estilos optimizados.
     *
     * @param string $nivel 'primaria' o 'secundaria'
     * @return StreamedResponse
     */
    public function descargarPlantilla(string $nivel = 'primaria'): StreamedResponse
    {
        $nivelNorm = strtolower(trim($nivel)) === 'secundaria' ? 'secundaria' : 'primaria';
        $nombreNivel = ucfirst($nivelNorm);
        $fileName = "Ficha_Entrevista_Admision_2027_{$nombreNivel}.xlsx";

        // Buscar plantilla maestra en resources/templates o storage/app/templates
        $templatePath = resource_path("templates/plantilla_entrevista_{$nivelNorm}_2027.xlsx");
        if (!file_exists($templatePath)) {
            $templatePath = storage_path("app/templates/plantilla_entrevista_{$nivelNorm}_2027.xlsx");
        }

        if (file_exists($templatePath)) {
            return response()->streamDownload(function () use ($templatePath) {
                $stream = fopen($templatePath, 'rb');
                fpassthru($stream);
                fclose($stream);
            }, $fileName, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
            ]);
        }

        $spreadsheet = new Spreadsheet();

        // HOJA 1: FICHA DE ENTREVISTA
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ficha');

        // Configurar ancho de columnas
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(50);
        $sheet->getColumnDimension('C')->setWidth(35);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(40);
        $sheet->getColumnDimension('F')->setWidth(25);

        // Título Institucional
        $sheet->setCellValue('A1', 'ENTREVISTA A PADRES DE FAMILIA – PROCESO DE MATRÍCULA 2027 – ' . strtoupper($nivel));
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('1E40AF');

        $sheet->setCellValue('A2', 'Llene la columna «Respuesta» (celeste). Una ficha por entrevista.');
        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('4B5563');

        // Encabezados de tabla
        $headers = ['N°', 'Pregunta / campo', 'Respuesta', 'Estado', 'Indicación / ejemplo', 'Código'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F'];
        foreach ($headers as $i => $h) {
            $sheet->setCellValue($cols[$i] . '4', $h);
        }
        $sheet->getStyle('A4:F4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Campos del Formato 1
        $montoCompromiso = $nivelNorm === 'secundaria' ? 'S/ 50.00' : 'S/ 40.00';
        $campos = [
            ['—', 'Proceso de matrícula 2027 – Grado al que postula', $nivelNorm === 'secundaria' ? '1° Secundaria' : '1° Primaria', 'Completo', 'Elegir grado', 'grado'],
            ['1', 'Nombre y apellidos del estudiante', '', 'Falta', 'Ej.: Lucía Fernanda Pérez Rojas', 'est_nombres'],
            ['1.1', 'Sexo del estudiante', '', 'Falta', 'Masculino / Femenino', 'est_sexo'],
            ['2', 'Fecha de nacimiento', '', 'Falta', 'dd/mm/aaaa. Ej.: 14/03/2018', 'est_fecha_nacimiento'],
            ['2.1', 'D.N.I. del estudiante', '', 'Falta', '8 dígitos. Ej.: 71234567', 'est_dni'],
            ['3', 'Nombres y apellidos del Padre', '', 'Falta', 'Ej.: Juan Carlos Pérez Díaz', 'padre_nombres'],
            ['4', 'DNI del Padre', '', 'Falta', '8 dígitos. Ej.: 71234567', 'padre_dni'],
            ['4.1', 'Grado de estudios del Padre', '', 'Falta', 'Elegir de la lista', 'padre_grado_estudios'],
            ['5', 'Ocupación del Padre', '', 'Falta', 'Ej.: Agricultor', 'padre_ocupacion'],
            ['6', 'Domicilio del Padre', '', 'Falta', 'Ej.: Av. Grau 123, Chulucanas', 'padre_domicilio'],
            ['7', 'Teléfono del Padre', '', 'Falta', 'Solo números, 6 a 9 dígitos. Ej.: 987654321', 'padre_telefono'],
            ['8', 'Nombres y apellidos de la Madre', '', 'Falta', 'Ej.: María Elena Rojas Vega', 'madre_nombres'],
            ['9', 'DNI de la Madre', '', 'Falta', '8 dígitos. Ej.: 71234567', 'madre_dni'],
            ['9.1', 'Grado de estudio de la Madre', '', 'Falta', 'Elegir de la lista', 'madre_grado_estudios'],
            ['10', 'Ocupación de la Madre', '', 'Falta', 'Ej.: Comerciante', 'madre_ocupacion'],
            ['11', 'Domicilio de la Madre', '', 'Falta', 'Ej.: Av. Grau 123, Chulucanas', 'madre_domicilio'],
            ['12', 'Teléfono de la Madre', '', 'Falta', 'Solo números, 6 a 9 dígitos. Ej.: 987654321', 'madre_telefono'],
            ['13', 'Nombre y apellidos del Apoderado (si corresponde)', '', '', 'Ej.: Rosa Díaz Vega', 'apoderado_nombres'],
            ['13.1', 'Parentesco del Apoderado con el estudiante (si corresponde)', '', '', 'Padre, Madre, Tía, Abuela, etc.', 'apoderado_parentesco'],
            ['14', 'DNI del Apoderado', '', '', '8 dígitos. Ej.: 71234567', 'apoderado_dni'],
            ['14.1', 'Grado de estudio del Apoderado', '', '', 'Elegir de la lista', 'apoderado_grado_estudios'],
            ['15', 'Ocupación del Apoderado', '', '', 'Ej.: Docente', 'apoderado_ocupacion'],
            ['16', 'Domicilio del Apoderado', '', '', 'Ej.: Jr. Lima 456, Chulucanas', 'apoderado_domicilio'],
            ['17', 'Teléfono del Apoderado', '', '', 'Solo números, 6 a 9 dígitos. Ej.: 987654321', 'apoderado_telefono'],
            ['18', 'Número de hermanos del estudiante', '', 'Falta', 'Número entero (0 si no tiene)', 'num_hermanos'],
            ['19', 'Personas con quienes vive el estudiante', '', 'Falta', 'Papá y mamá, Solo mamá, etc.', 'vive_con'],
            ['20', '¿Tiene hermanos que estudian actualmente en la IE?', '', 'Falta', 'Sí / No', 'hermanos_en_ie'],
            ['21', '¿Cuántos en la IE?', '', '', 'Solo si N° 20 = Sí', 'hermanos_en_ie_cantidad'],
            ['22', 'Nombre de los hermanos en la IE', '', '', 'Separar con punto y coma (;)', 'hermanos_en_ie_nombres'],
            ['23', 'Axiología de COMUNIÓN y FRATERNIDAD. ¿Acepta?', '', 'Falta', 'Sí / No', 'acuerdo_comunion'],
            ['24', 'Parroquia', '', 'Falta', 'Ej.: Parroquia San Juan Bautista', 'parroquia'],
            ['25', 'Comunidad zonal a la que pertenece', '', 'Falta', 'Ej.: Comunidad Santa Rosa', 'comunidad_zonal'],
            ['26.1', 'Sacramento – Bautizo', '', 'Falta', 'Sí / No', 'sacramento_bautizo'],
            ['26.2', 'Sacramento – Eucaristía', '', 'Falta', 'Sí / No', 'sacramento_eucaristia'],
            ['27.1', '¿Considera importante la Eucaristía?', '', 'Falta', 'Sí / No', 'eucaristia_importante'],
            ['27.2', '¿Por qué?', '', 'Falta', 'Ej.: Fortalece la fe familiar', 'eucaristia_por_que'],
            ['27.3', '¿Qué día participa?', '', 'Falta', 'Domingo, Sábado, etc.', 'eucaristia_dia'],
            ['28', 'Papá y Mamá ¿Casados?', '', 'Falta', 'Sí / No', 'padres_casados'],
            ['28.1', 'Estado conyugal', '', '', 'Civil, Eclesiástico, Conviviente', 'estado_conyugal'],
            ['29', '¿Padece alguna enfermedad?', '', 'Falta', 'Sí / No', 'enfermedad'],
            ['30', '¿Conoce el diagnóstico?', '', '', 'Sí / No', 'conoce_diagnostico'],
            ['31', '¿Cuál es el diagnóstico?', '', '', 'Solo si padece enfermedad', 'diagnostico_cual'],
            ['32', '¿Quién tiene la patria potestad? (Separados)', '', '', 'Ambos, Madre, Padre, etc.', 'patria_potestad'],
            ['33', 'Progenitor sin potestad dispuesto a participar', '', '', 'Sí / No', 'persona_dispuesta'],
            ['34.1', 'Obligación: Reuniones de aula', '', 'Falta', 'Sí / No', 'oblig_reuniones_aula'],
            ['34.2', 'Obligación: Atención a Padres', '', 'Falta', 'Sí / No', 'oblig_atencion_padres'],
            ['34.3', 'Obligación: Escuela para Padres y Eucaristías', '', 'Falta', 'Sí / No', 'oblig_escuela_padres'],
            ['34.4', 'Obligación: Conservación de mobiliario', '', 'Falta', 'Sí / No', 'oblig_conservacion'],
            ['34.5', 'Obligación: Multa APAFA por incumplimiento', '', 'Falta', 'Sí / No', 'oblig_multa_apafa'],
            ['35.1', 'Norma: Puntualidad (7:05 am / 2:15 pm)', '', 'Falta', 'Sí / No', 'norma_horario'],
            ['35.2', 'Norma: Corte de cabello escolar', '', 'Falta', 'Sí / No', 'norma_corte_cabello'],
            ['35.3', 'Norma: Cabello trenzado sin maquillaje', '', 'Falta', 'Sí / No', 'norma_cabello_trenzado'],
            ['35.4', 'Norma: Uso de uniforme completo', '', 'Falta', 'Sí / No', 'norma_uniforme'],
            ['36', "Compromiso económico (Pensión {$montoCompromiso} mensual)", '', 'Falta', 'Sí / No', 'compromiso_pago'],
            ['37.1', 'Autorizo comunicación por WhatsApp y llamadas', '', 'Falta', 'Sí / No', 'autoriza_comunicacion'],
            ['37.2', 'Autorizo uso de fotos y videos pedagógicos', '', 'Falta', 'Sí / No', 'autoriza_fotos_videos'],
            ['37.3', 'Autorizo participación en paseos y desfiles', '', 'Falta', 'Sí / No', 'autoriza_actividades'],
            ['37.4', 'Autorizo atención médica en emergencia', '', 'Falta', 'Sí / No', 'autoriza_atencion_medica'],
            ['37.5', 'Autorizo que el estudiante regrese solo a casa', '', 'Falta', 'Sí / No', 'autoriza_regresa_solo'],
            ['37.6', 'Persona autorizada a recoger (si no regresa solo)', '', '', 'Nombre completo', 'recoge_nombre'],
            ['37.7', 'DNI de la persona autorizada a recoger', '', '', '8 dígitos', 'recoge_dni'],
            ['38', 'Estrategia de INTEGRACIÓN DE AULAS. ¿Acepta?', '', 'Falta', 'Sí / No', 'acuerdo_integracion_aulas'],
            ['39', 'Conformidad con el proceso de admisión', 'CONFORME', 'Completo', 'CONFORME / NO CONFORME', 'conformidad'],
            ['—', 'Fecha de entrevista', now()->format('d/m/Y'), 'Completo', 'dd/mm/aaaa', 'fecha_entrevista'],
        ];

        $row = 5;
        foreach ($campos as $item) {
            $sheet->setCellValue('A' . $row, $item[0]);
            $sheet->setCellValue('B' . $row, $item[1]);
            $sheet->setCellValue('C' . $row, $item[2]);
            $sheet->setCellValue('D' . $row, $item[3]);
            $sheet->setCellValue('E' . $row, $item[4]);
            $sheet->setCellValue('F' . $row, $item[5]);

            // Fondo celeste suave para columna Respuesta
            $sheet->getStyle('C' . $row)->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E0F2FE']],
            ]);

            $row++;
        }

        // Bordes finos para la tabla
        $sheet->getStyle('A4:F' . ($row - 1))->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']]],
        ]);

        // HOJA 2: EXPORTAR (Consolidado horizontal automático)
        $sheetExport = $spreadsheet->createSheet();
        $sheetExport->setTitle('Exportar_Ficha');

        $colLetter = 'A';
        foreach ($campos as $idx => $item) {
            $filaFicha = 5 + $idx;
            $sheetExport->setCellValue($colLetter . '1', $item[5]); // Código de campo
            $sheetExport->setCellValue($colLetter . '2', "=Ficha!C{$filaFicha}"); // Fórmula vinculada
            $colLetter++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'Ficha_Entrevista_Admision_2027_' . ucfirst($nivel) . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Limita la longitud de un texto al ancho máximo de columna para evitar errores de truncamiento en PostgreSQL.
     */
    private function limitarTexto(?string $valor, int $max): string
    {
        $texto = trim((string) ($valor ?? ''));
        return mb_substr($texto, 0, $max, 'UTF-8');
    }

    /**
     * Limita la longitud de un texto nullable al ancho máximo de columna.
     */
    private function limitarTextoOpcional(?string $valor, int $max): ?string
    {
        if ($valor === null) {
            return null;
        }
        $texto = trim($valor);
        return $texto === '' ? null : mb_substr($texto, 0, $max, 'UTF-8');
    }
}

