<x-app-layout>
    <style>
        .campo-faltante {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.35) !important;
            background-color: #fef2f2 !important;
        }
        .campo-faltante-dark {
            border-color: #fb7185 !important;
            box-shadow: 0 0 0 2px rgba(244, 63, 94, 0.45) !important;
            background-color: rgba(136, 19, 55, 0.45) !important;
        }
        .solo-lectura-fieldset :is(input, select, textarea) {
            color: #111827 !important;
            opacity: 1 !important;
            cursor: default !important;
        }
        .solo-lectura-fieldset button {
            cursor: default !important;
        }
        .solo-lectura-dark :is(input, select, textarea) {
            color: #ffffff !important;
            opacity: 1 !important;
        }
    </style>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ $routeBack }}" onclick="event.preventDefault(); window.location.href = (typeof window.obtenerEntrevistaReturnUrl === 'function' ? window.obtenerEntrevistaReturnUrl() : {{ json_encode($routeBack, JSON_UNESCAPED_UNICODE) }});" class="p-2 bg-white rounded-lg border border-gray-300 text-gray-700 hover:text-black hover:bg-gray-100 transition shadow-sm" title="Volver al listado">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                </a>
                <div>
                    <h2 class="font-black text-xl text-black leading-tight flex flex-wrap items-center gap-2">
                        <span>Ficha de Entrevista a Padres de Familia</span>
                        <span class="text-xs px-3 py-1 rounded-full font-black tracking-wider uppercase border {{ $entrevista->esBorrador() ? 'bg-amber-100 text-black border-amber-400' : ($entrevista->estaCompletada() ? 'bg-emerald-100 text-black border-emerald-400' : 'bg-gray-100 text-black border-gray-400') }}">
                            {{ $entrevista->id ? ($entrevista->esBorrador() ? 'En Progreso (Borrador)' : 'Completada') : 'Nueva Ficha en Línea' }}
                        </span>
                        @if(!empty($readOnly))
                            <span class="text-xs px-3 py-1 rounded-full font-black tracking-wider uppercase border bg-sky-100 text-sky-900 border-sky-400">
                                Modo Solo Lectura
                            </span>
                        @endif
                    </h2>
                    <p class="text-xs text-gray-700 mt-0.5">
                        Proceso de Admisión y Continuidad (Paso de Grado) · Entrevistador: <strong class="text-black font-black">{{ ($entrevista->id && $entrevista->docenteEntrevistador) ? $entrevista->docenteEntrevistador->name : Auth::user()->name }}</strong>
                    </p>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" 
         x-data="entrevistaForm({
            entrevistaId: {{ $entrevista->id ? $entrevista->id : 'null' }},
            anoLectivo: {{ (int) ($entrevista->ano_lectivo_postula ?? $anoActual) }},
            anoActual: {{ (int) $anoActual }},
            serverUpdatedAt: {{ $entrevista->updated_at ? ($entrevista->updated_at->timestamp * 1000) : 0 }},
            nivel: {{ json_encode(strtolower($entrevista->nivel ?? $nivel), JSON_UNESCAPED_UNICODE) }},
            gradoPostula: {{ json_encode($entrevista->grado_postula ?? ($nivel === 'secundaria' ? ($gradosSecundaria->first()?->nombre ?? '1ro Secundaria') : ($gradosPrimaria->first()?->nombre ?? '1ro Primaria')), JSON_UNESCAPED_UNICODE) }},
            estudianteDni: {{ json_encode($entrevista->estudiante_dni && !str_starts_with($entrevista->estudiante_dni, 'BORRADOR') ? $entrevista->estudiante_dni : '', JSON_UNESCAPED_UNICODE) }},
            estudianteNombres: {{ json_encode($entrevista->estudiante_nombres ?? '', JSON_UNESCAPED_UNICODE) }},
            estudianteApellidoPaterno: {{ json_encode($entrevista->estudiante_apellido_paterno ?? '', JSON_UNESCAPED_UNICODE) }},
            estudianteApellidoMaterno: {{ json_encode($entrevista->estudiante_apellido_materno ?? '', JSON_UNESCAPED_UNICODE) }},
            estudianteSexo: {{ json_encode($entrevista->estudiante_sexo ? strtoupper($entrevista->estudiante_sexo) : '', JSON_UNESCAPED_UNICODE) }},
            estudianteFechaNacimiento: {{ json_encode($entrevista->estudiante_fecha_nacimiento?->format('Y-m-d') ?? '', JSON_UNESCAPED_UNICODE) }},
            colegioProcedencia: {{ json_encode($entrevista->colegio_procedencia ?? '', JSON_UNESCAPED_UNICODE) }},
            
            // Padres
            padreDni: {{ json_encode($entrevista->padre_dni ?? '', JSON_UNESCAPED_UNICODE) }},
            padreNombres: {{ json_encode($entrevista->padre_nombres ?? '', JSON_UNESCAPED_UNICODE) }},
            padreTelefono: {{ json_encode($entrevista->padre_telefono ?? '', JSON_UNESCAPED_UNICODE) }},
            padreOcupacion: {{ json_encode($entrevista->padre_ocupacion ?? '', JSON_UNESCAPED_UNICODE) }},
            padreGradoEstudios: {{ json_encode($entrevista->padre_grado_estudios ?? '', JSON_UNESCAPED_UNICODE) }},
            padreDomicilio: {{ json_encode($entrevista->padre_domicilio ?? '', JSON_UNESCAPED_UNICODE) }},

            madreDni: {{ json_encode($entrevista->madre_dni ?? '', JSON_UNESCAPED_UNICODE) }},
            madreNombres: {{ json_encode($entrevista->madre_nombres ?? '', JSON_UNESCAPED_UNICODE) }},
            madreTelefono: {{ json_encode($entrevista->madre_telefono ?? '', JSON_UNESCAPED_UNICODE) }},
            madreOcupacion: {{ json_encode($entrevista->madre_ocupacion ?? '', JSON_UNESCAPED_UNICODE) }},
            madreGradoEstudios: {{ json_encode($entrevista->madre_grado_estudios ?? '', JSON_UNESCAPED_UNICODE) }},
            madreDomicilio: {{ json_encode($entrevista->madre_domicilio ?? '', JSON_UNESCAPED_UNICODE) }},

            apoderadoDni: {{ json_encode($entrevista->apoderado_dni ?? '', JSON_UNESCAPED_UNICODE) }},
            apoderadoNombres: {{ json_encode($entrevista->apoderado_nombres ?? '', JSON_UNESCAPED_UNICODE) }},
            apoderadoTelefono: {{ json_encode($entrevista->apoderado_telefono ?? '', JSON_UNESCAPED_UNICODE) }},
            apoderadoOcupacion: {{ json_encode($entrevista->apoderado_ocupacion ?? '', JSON_UNESCAPED_UNICODE) }},
            apoderadoGradoEstudios: {{ json_encode($entrevista->apoderado_grado_estudios ?? '', JSON_UNESCAPED_UNICODE) }},
            apoderadoDomicilio: {{ json_encode($entrevista->apoderado_domicilio ?? '', JSON_UNESCAPED_UNICODE) }},
            apoderadoParentesco: {{ json_encode($entrevista->apoderado_parentesco ?? '', JSON_UNESCAPED_UNICODE) }},

            // Respuestas cuestionario
            respuestas: {{ json_encode($entrevista->respuestas_cuestionario ?? [], JSON_UNESCAPED_UNICODE) }},
            hermanosDatos: {{ json_encode($entrevista->hermanos_datos ?? [], JSON_UNESCAPED_UNICODE) }},
            conformidad: {{ json_encode($entrevista->resultado_conformidad ?? '', JSON_UNESCAPED_UNICODE) }},
            fechaEntrevista: {{ json_encode($entrevista->fecha_entrevista?->format('Y-m-d') ?? now()->toDateString(), JSON_UNESCAPED_UNICODE) }},
            observaciones: {{ json_encode($entrevista->observaciones ?? '', JSON_UNESCAPED_UNICODE) }},

            // Rutas AJAX
            userId: {{ (int) Auth::id() }},
            anoActual: {{ (int) $anoActual }},
            defaultGradoPrimaria: {{ json_encode($gradosPrimaria->first()?->nombre ?? '1ro Primaria', JSON_UNESCAPED_UNICODE) }},
            defaultGradoSecundaria: {{ json_encode($gradosSecundaria->first()?->nombre ?? '1ro Secundaria', JSON_UNESCAPED_UNICODE) }},
            hermanosInversos: {{ json_encode($hermanosInversos ?? [], JSON_UNESCAPED_UNICODE) }},
            readOnly: {{ !empty($readOnly) ? 'true' : 'false' }},
            storeUrl: {{ json_encode($routeStore, JSON_UNESCAPED_UNICODE) }},
            cerrarUrlTemplate: {{ json_encode($routeCerrar, JSON_UNESCAPED_UNICODE) }},
            editUrlTemplate: {{ json_encode($routeEdit ?? '', JSON_UNESCAPED_UNICODE) }},
            buscarEstudiantesUrl: {{ json_encode($routeBuscarEstudiantes, JSON_UNESCAPED_UNICODE) }},
            backUrl: {{ json_encode($routeBack, JSON_UNESCAPED_UNICODE) }},
            backUrlBase: {{ json_encode($routeBackBase ?? $routeBack, JSON_UNESCAPED_UNICODE) }},
            initialAnoLectivo: {{ (int) ($entrevista->ano_lectivo_postula ?? $anoActual) }},
            csrfToken: {{ json_encode(csrf_token(), JSON_UNESCAPED_UNICODE) }},
            csrfRefreshUrl: {{ json_encode(route('csrf.token'), JSON_UNESCAPED_UNICODE) }}
         })" x-init="initForm()">

        <!-- BARRA FLOTANTE DE ESTADO Y ACCIONES RÁPIDAS -->
        <div class="sticky top-4 z-40 mb-6 bg-white/95 backdrop-blur-md rounded-2xl p-4 shadow-lg border border-gray-300 flex flex-wrap items-center justify-between gap-3 transition-all">
            @if(!empty($readOnly))
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-sky-100 text-sky-900 border border-sky-300">
                        <svg class="w-4 h-4 text-sky-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <span>Modo Solo Lectura — Visualización sin permisos de edición</span>
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <a href="{{ $routeBack }}"
                       class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-400 text-black rounded-xl text-xs font-black shadow-sm transition flex items-center gap-1.5"
                       title="Volver al listado de consulta">
                        <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                        <span>Volver</span>
                    </a>

                    <button type="button" onclick="window.print()"
                            class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-black shadow-sm transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        <span>Imprimir / PDF</span>
                    </button>
                </div>
            @else
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2">
                    <template x-if="isSaving">
                        <span class="inline-flex items-center gap-1.5 text-xs text-amber-700 font-bold">
                            <svg class="animate-spin h-4 w-4 text-amber-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            Guardando automáticamente...
                        </span>
                    </template>
                    <template x-if="!isSaving && (isOffline || hasUnsyncedLocalDraft || autosaveError)">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold"
                              :class="(isOffline || hasUnsyncedLocalDraft) ? 'text-amber-800' : 'text-red-700'"
                              :title="autosaveError || 'Cambios respaldados localmente en este navegador'">
                            <svg class="w-4 h-4 shrink-0" :class="(isOffline || hasUnsyncedLocalDraft) ? 'text-amber-600' : 'text-red-600'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span x-text="isOffline ? 'Sin señal · Respaldo local seguro (se subirá al volver el internet)' : (autosaveError ? `${autosaveError} · Respaldo local activo` : 'Respaldo local activo · Sincronizando...')"></span>
                        </span>
                    </template>
                    <template x-if="!isSaving && !isOffline && !hasUnsyncedLocalDraft && !autosaveError && lastSaved">
                        <span class="inline-flex items-center gap-1.5 text-xs text-emerald-800 font-bold">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            <span x-text="`Guardado a las ${lastSaved}`"></span>
                        </span>
                    </template>
                    <template x-if="!isSaving && !isOffline && !hasUnsyncedLocalDraft && !autosaveError && !lastSaved">
                        <span class="text-xs font-semibold"
                              :class="(entrevistaId || tieneDatosEstudiante()) ? 'text-gray-600' : 'text-amber-700'"
                              x-text="(entrevistaId || tieneDatosEstudiante()) ? 'Autoguardado y respaldo local activados' : 'Autoguardado en espera: seleccione o ingrese los datos del estudiante'"></span>
                    </template>
                </div>

                <div class="h-4 w-px bg-gray-300 hidden sm:block"></div>

                <!-- CONTADOR DE CAMPOS PENDIENTES -->
                <div>
                    <template x-if="camposPendientesCount > 0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-amber-100 text-black border border-amber-300">
                            <svg class="w-3.5 h-3.5 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Quedan <strong class="text-black underline font-black" x-text="camposPendientesCount"></strong> campos obligatorios pendientes</span>
                        </span>
                    </template>
                    <template x-if="camposPendientesCount === 0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-100 text-black border border-emerald-300">
                            <svg class="w-3.5 h-3.5 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            <span>Todos los campos obligatorios completos</span>
                        </span>
                    </template>
                </div>
            </div>

            <!-- BOTONES DE GUARDADO -->
            <div class="flex items-center gap-2">
                <a href="{{ $routeBack }}"
                   :href="obtenerUrlRetorno()"
                   class="px-3.5 py-2 bg-gray-100 hover:bg-gray-200 border border-gray-400 text-black rounded-xl text-xs font-black shadow-sm transition flex items-center gap-1.5"
                   title="Volver a la vista de admisión">
                    <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>Volver</span>
                </a>

                <button type="button" @click="guardarProgresoManual()" :disabled="isSaving"
                        class="px-4 py-2 bg-white border border-gray-400 text-black hover:bg-gray-100 rounded-xl text-xs font-black shadow-sm transition flex items-center gap-1.5 disabled:opacity-50">
                    <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                    </svg>
                    <span>Guardar Progreso</span>
                </button>

                <button type="button" @click="registrarYCerrar()" :disabled="isSaving || isClosing"
                        :class="camposPendientesCount === 0 ? 'bg-black text-white hover:bg-gray-800 shadow-md border border-black' : 'bg-gray-200 text-gray-500 border border-gray-300 cursor-not-allowed'"
                        class="px-4 py-2 rounded-xl text-xs font-black shadow transition flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span x-text="isClosing ? 'Registrando...' : 'Registrar y Cerrar'"></span>
                </button>
            </div>
            @endif
        </div>

        <form @submit.prevent="registrarYCerrar()" class="space-y-6">
        @if(!empty($readOnly)) <fieldset disabled class="contents solo-lectura-fieldset"> @endif

            <!-- 1. ENCABEZADO Y BUSCADOR DE ESTUDIANTE EXISTENTE (REINSCRIPCIÓN / PASO DE GRADO) -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-gray-200">
                    <div>
                        <h3 class="text-base font-black text-black flex items-center gap-2">
                            <span>Nivel y Grado de Postulación o Continuidad</span>
                        </h3>
                        <p class="text-xs text-gray-600 mt-0.5">Seleccione el nivel y grado para el cual se realiza la entrevista.</p>
                    </div>

                    <!-- SELECTOR DE NIVEL Y AÑO -->
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="flex items-center bg-gray-100 p-1 rounded-xl border border-gray-300">
                            <button type="button" @click="usuarioSeleccionoGrado = true; cambiarNivel('primaria')"
                                    :class="nivel === 'primaria' ? 'bg-black text-white font-black shadow-sm' : 'text-gray-700 hover:text-black font-bold'"
                                    class="px-4 py-1.5 rounded-lg text-xs transition">
                                Primaria
                            </button>
                            <button type="button" @click="usuarioSeleccionoGrado = true; cambiarNivel('secundaria')"
                                    :class="nivel === 'secundaria' ? 'bg-black text-white font-black shadow-sm' : 'text-gray-700 hover:text-black font-bold'"
                                    class="px-4 py-1.5 rounded-lg text-xs transition">
                                Secundaria
                            </button>
                        </div>

                        <div>
                            <select x-model="gradoPostula" @change="usuarioSeleccionoGrado = true; triggerAutosave()"
                                    :class="{ 'campo-faltante': esCampoFaltante('gradoPostula') }"
                                    :data-faltante="esCampoFaltante('gradoPostula') ? '1' : null"
                                    class="text-xs font-black rounded-xl border-gray-400 text-black focus:border-black focus:ring-black py-1.5">
                                <template x-if="nivel === 'primaria'">
                                    <optgroup label="Primaria">
                                        @foreach($gradosPrimaria as $gp)
                                            <option value="{{ $gp->nombre }}">{{ $gp->nombre }}</option>
                                        @endforeach
                                    </optgroup>
                                </template>
                                <template x-if="nivel === 'secundaria'">
                                    <optgroup label="Secundaria">
                                        @foreach($gradosSecundaria as $gs)
                                            <option value="{{ $gs->nombre }}">{{ $gs->nombre }}</option>
                                        @endforeach
                                    </optgroup>
                                </template>
                            </select>
                        </div>

                        <div class="flex items-center gap-1.5 bg-white px-3 py-1.5 rounded-xl border border-gray-400 text-xs text-black">
                            <span class="font-black text-black">Año:</span>
                            <input type="number" x-model.number="anoLectivo" @change="usuarioSeleccionoAno = true; triggerAutosave()" class="w-16 text-xs p-0 border-0 font-black text-black focus:ring-0">
                        </div>

                        <!-- ACCESOS RÁPIDOS DE AÑO LECTIVO (ACTUAL / CONTINUIDAD) -->
                        <div class="flex items-center gap-1 bg-gray-100 p-1 rounded-xl border border-gray-300">
                            <button type="button" @click="anoLectivo = {{ (int) $anoActual }}; usuarioSeleccionoAno = true; triggerAutosave()"
                                    :class="anoLectivo === {{ (int) $anoActual }} ? 'bg-black text-white font-black shadow-sm' : 'text-gray-700 hover:text-black font-bold'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition"
                                    title="Para ingreso durante el año en curso">
                                {{ $anoActual }} (Actual)
                            </button>
                            <button type="button" @click="anoLectivo = {{ (int) ($anoActual + 1) }}; usuarioSeleccionoAno = true; triggerAutosave()"
                                    :class="anoLectivo === {{ (int) ($anoActual + 1) }} ? 'bg-black text-white font-black shadow-sm' : 'text-gray-700 hover:text-black font-bold'"
                                    class="px-2.5 py-1 rounded-lg text-xs transition"
                                    title="Para continuidad y paso de grado al próximo año escolar">
                                {{ $anoActual + 1 }} (Continuidad)
                            </button>
                        </div>
                    </div>
                </div>

                @if(empty($readOnly))
                <!-- BUSCADOR EN VIVO DE ESTUDIANTE EXISTENTE (PARA ARRASTRAR DATOS) -->
                <div class="mt-4 pt-2 bg-gray-50 p-4 rounded-xl border border-gray-300">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mb-2">
                        <label class="text-xs font-black text-black flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <span>¿EL ESTUDIANTE YA ESTUDIA O ESTUDIÓ EN LA INSTITUCIÓN? (PASO DE GRADO O TRASLADO INTERNO)</span>
                        </label>
                        <span class="text-[11px] text-gray-600 font-semibold">Escriba DNI o Apellidos para autocompletar</span>
                    </div>

                    <div class="relative" @click.away="searchEstudianteResults = []">
                        <input type="text" x-model="searchEstudianteQuery" @input.debounce.300ms="buscarEstudianteExistente()"
                               placeholder="Buscar por nombres y apellidos, apellidos y nombres o DNI..."
                               class="w-full text-xs rounded-xl border-gray-400 focus:border-black focus:ring-black bg-white py-2.5 px-3 shadow-sm font-semibold text-black">
                        
                        <!-- LISTA DE RESULTADOS DE BÚSQUEDA -->
                        <div x-show="searchEstudianteResults.length > 0" x-cloak
                             class="absolute left-0 right-0 top-full mt-1 bg-white rounded-xl shadow-xl border-2 border-gray-400 max-h-60 overflow-y-auto z-50 divide-y divide-gray-200">
                            <template x-for="est in searchEstudianteResults" :key="est.id">
                                <button type="button" @click="cargarDatosEstudianteExistente(est)"
                                        class="w-full text-left p-3 hover:bg-gray-100 transition flex items-center justify-between group">
                                    <div>
                                        <div class="font-black text-xs text-black group-hover:underline" x-text="est.nombre_completo"></div>
                                        <div class="text-[11px] text-gray-600 flex flex-wrap items-center gap-2 mt-0.5">
                                            <span>DNI: <strong class="text-black font-black" x-text="est.dni"></strong></span>
                                            <span class="text-gray-400">·</span>
                                            <span>Grado actual: <strong class="text-black" x-text="est.grado_actual || 'Sin matrícula'"></strong></span>
                                            <template x-if="est.grado_siguiente">
                                                <span class="inline-flex items-center gap-1 text-emerald-900 font-black bg-emerald-100 px-2 py-0.5 rounded border border-emerald-300 text-[10px]">
                                                    <span>Pasa a:</span>
                                                    <span x-text="est.grado_siguiente"></span>
                                                    <span x-text="'(' + (est.ano_siguiente || '{{ (int) ($anoActual + 1) }}') + ')'"></span>
                                                </span>
                                            </template>
                                            <span class="text-gray-400">·</span>
                                            <span class="px-2 py-0.5 rounded font-black text-[10px] border"
                                                  :class="est.sexo === 'M' ? 'bg-blue-50 text-blue-900 border-blue-300' : 'bg-pink-50 text-pink-900 border-pink-300'"
                                                  x-text="est.sexo === 'M' ? 'Masculino' : (est.sexo === 'F' ? 'Femenino' : 'Sexo s/d')"></span>
                                        </div>
                                    </div>
                                    <span class="px-3 py-1 bg-black text-white rounded-lg text-xs font-black group-hover:bg-gray-800 transition">
                                        Cargar Datos →
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- VERIFICACIÓN DE GRADO Y CONTINUIDAD (NO BLOQUEANTE) -->
                    <template x-if="verificacionGradoContinuidad">
                        <div class="mt-3 p-3 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs font-bold"
                             :class="verificacionGradoContinuidad.coincide ? 'bg-emerald-50 border-emerald-300 text-emerald-950' : 'bg-amber-50 border-amber-400 text-amber-950'">
                            <div class="flex items-center gap-2">
                                <template x-if="verificacionGradoContinuidad.coincide">
                                    <svg class="w-4 h-4 text-emerald-700 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </template>
                                <template x-if="!verificacionGradoContinuidad.coincide">
                                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                </template>
                                <span x-text="verificacionGradoContinuidad.mensaje"></span>
                            </div>
                            <template x-if="!verificacionGradoContinuidad.coincide && verificacionGradoContinuidad.gradoSugerido">
                                <button type="button" @click="aplicarGradoSugerido()"
                                        class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-[11px] font-black transition shrink-0 self-start sm:self-auto">
                                    Cambiar a <span x-text="verificacionGradoContinuidad.gradoSugerido"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    <!-- BANNER DE CONFIRMACIÓN DE ESTUDIANTE CARGADO -->
                    <template x-if="estudianteCargadoMensaje">
                        <div class="mt-3 p-3 bg-emerald-50 border border-emerald-300 rounded-xl flex items-center justify-between text-xs text-emerald-950 font-bold">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-emerald-700 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                                <span x-text="estudianteCargadoMensaje"></span>
                            </div>
                            <button type="button" @click="estudianteCargadoMensaje = ''" class="text-emerald-800 hover:text-black font-black text-xs ml-2">
                                ✕
                            </button>
                        </div>
                    </template>
                </div>
                @endif
            </div>

            <!-- 2. IDENTIFICACIÓN DEL ESTUDIANTE -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <h3 class="text-sm font-black text-black uppercase tracking-wider mb-4 flex items-center gap-2 border-b-2 border-gray-200 pb-2">
                    <span class="w-6 h-6 rounded-lg bg-black text-white flex items-center justify-center text-xs font-black">1</span>
                    <span>Datos de Identificación del Estudiante</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <!-- DNI -->
                    <div>
                        <label class="block text-xs font-black text-black uppercase mb-1">
                            D.N.I. del Estudiante <span class="text-rose-600 font-black">*</span>
                        </label>
                        <input type="text" x-model="estudianteDni" @input="alCambiarDniEstudiante(); triggerAutosave()" maxlength="8"
                               placeholder="Ej.: 71234567"
                               :class="{ 'campo-faltante': esCampoFaltante('estudianteDni') }"
                               :data-faltante="esCampoFaltante('estudianteDni') ? '1' : null"
                               class="w-full text-xs rounded-xl border-gray-400 focus:border-black focus:ring-black font-mono font-black text-black tracking-wider">
                        <span x-show="estudianteDni.length > 0 && estudianteDni.length < 8" class="text-[10px] text-amber-700 font-bold mt-0.5 block">
                            Debe tener 8 dígitos
                        </span>
                    </div>

                    <!-- GÉNERO / SEXO (CONDICIONAL DE NORMAS) -->
                    <div>
                        <label class="block text-xs font-black text-black uppercase mb-1">
                            Género / Sexo <span class="text-rose-600 font-black">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2 rounded-xl transition"
                             :class="{ 'campo-faltante p-1 border': esCampoFaltante('estudianteSexo') }"
                             :data-faltante="esCampoFaltante('estudianteSexo') ? '1' : null">
                            <button type="button" @click="setSexo('M')"
                                    :class="estudianteSexo === 'M' ? 'bg-black text-white font-black shadow-md border-black' : 'bg-gray-100 text-black border-gray-300 font-bold hover:bg-gray-200'"
                                    class="py-2 px-2 rounded-xl text-xs border-2 transition flex items-center justify-center gap-1.5">
                                <span>Masculino (M)</span>
                            </button>
                            <button type="button" @click="setSexo('F')"
                                    :class="estudianteSexo === 'F' ? 'bg-black text-white font-black shadow-md border-black' : 'bg-gray-100 text-black border-gray-300 font-bold hover:bg-gray-200'"
                                    class="py-2 px-2 rounded-xl text-xs border-2 transition flex items-center justify-center gap-1.5">
                                <span>Femenino (F)</span>
                            </button>
                        </div>
                    </div>

                    <!-- Nombres -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-black text-black uppercase mb-1">
                            Nombres del Estudiante <span class="text-rose-600 font-black">*</span>
                        </label>
                        <input type="text" x-model="estudianteNombres" @input="triggerAutosave()"
                               placeholder="Ej.: Lucía Fernanda"
                               :class="{ 'campo-faltante': esCampoFaltante('estudianteNombres') }"
                               :data-faltante="esCampoFaltante('estudianteNombres') ? '1' : null"
                               class="w-full text-xs rounded-xl border-gray-400 focus:border-black focus:ring-black uppercase font-bold text-black">
                    </div>

                    <!-- Apellido Paterno -->
                    <div>
                        <label class="block text-xs font-black text-black uppercase mb-1">
                            Apellido Paterno <span class="text-rose-600 font-black">*</span>
                        </label>
                        <input type="text" x-model="estudianteApellidoPaterno" @input="triggerAutosave()"
                               placeholder="Ej.: Pérez"
                               :class="{ 'campo-faltante': esCampoFaltante('estudianteApellidoPaterno') }"
                               :data-faltante="esCampoFaltante('estudianteApellidoPaterno') ? '1' : null"
                               class="w-full text-xs rounded-xl border-gray-400 focus:border-black focus:ring-black uppercase font-bold text-black">
                    </div>

                    <!-- Apellido Materno -->
                    <div>
                        <label class="block text-xs font-black text-black uppercase mb-1">
                            Apellido Materno
                        </label>
                        <input type="text" x-model="estudianteApellidoMaterno" @input="triggerAutosave()"
                               placeholder="Ej.: Rojas"
                               class="w-full text-xs rounded-xl border-gray-400 focus:border-black focus:ring-black uppercase font-bold text-black">
                    </div>

                    <!-- Fecha de Nacimiento -->
                    <div>
                        <label class="block text-xs font-black text-black uppercase mb-1">
                            Fecha de Nacimiento
                        </label>
                        <input type="date" x-model="estudianteFechaNacimiento" @change="triggerAutosave()"
                               class="w-full text-xs rounded-xl border-gray-400 focus:border-black focus:ring-black font-semibold text-black">
                    </div>

                    <!-- Colegio de Procedencia -->
                    <div>
                        <label class="block text-xs font-black text-black uppercase mb-1">
                            Colegio de Procedencia
                        </label>
                        <input type="text" x-model="colegioProcedencia" @input="triggerAutosave()"
                               placeholder="Ej.: I.E.P. Santísima Cruz"
                               class="w-full text-xs rounded-xl border-gray-400 focus:border-black focus:ring-black font-semibold text-black">
                    </div>
                </div>
            </div>

            <!-- 3. DATOS DE LOS PADRES Y APODERADO -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <h3 class="text-sm font-black text-black uppercase tracking-wider mb-4 flex flex-wrap items-center justify-between gap-2 border-b-2 border-gray-200 pb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-black text-white flex items-center justify-center text-xs font-black">2</span>
                        <span>Datos de los Padres de Familia y Apoderado</span>
                    </div>
                    <span class="text-[11px] font-bold"
                          :class="esParejaSeparada() ? 'px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300' : 'text-black'"
                          x-text="esParejaSeparada() ? 'Pareja separada: papá o mamá es opcional (puede quedar en blanco)' : 'Complete al menos uno de los progenitores o apoderado'"></span>
                </h3>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- PADRE -->
                    <div class="p-4 rounded-xl border-2 space-y-3 transition-all"
                         :class="apoderadoRol === 'PADRE' ? 'bg-white border-black ring-2 ring-black/10' : 'bg-gray-50 border-gray-300'">
                        <div class="font-black text-xs text-black uppercase flex flex-wrap items-center justify-between gap-1.5 border-b border-gray-300 pb-1.5">
                            <span>
                                Datos del Padre
                                <span x-show="esParejaSeparada()" class="text-[10px] font-bold text-gray-600 normal-case">(Opcional)</span>
                            </span>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer px-2 py-0.5 rounded-md border text-[10px] font-black transition-all select-none"
                                   :class="apoderadoRol === 'PADRE' ? 'bg-black text-white border-black' : 'bg-white text-black border-gray-400 hover:bg-gray-100'">
                                <input type="checkbox"
                                       :checked="apoderadoRol === 'PADRE'"
                                       @change="toggleApoderado('PADRE', $event.target.checked)"
                                       class="rounded border-gray-400 text-black focus:ring-black w-3.5 h-3.5">
                                <span>Es el apoderado</span>
                            </label>
                        </div>
                        <div class="grid grid-cols-1 gap-2 bg-white p-2.5 rounded-lg border border-gray-300">
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Estado del Padre</label>
                                <select x-model="respuestas.padre_estado" @change="alCambiarEstadoProgenitor('padre'); triggerAutosave()"
                                        class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-bold text-black">
                                    <option value="">-- Seleccionar --</option>
                                    <option value="Presente">Presente</option>
                                    <option value="Ausente">Ausente</option>
                                </select>
                            </div>
                            <div x-show="respuestas.padre_estado === 'Ausente'" x-cloak>
                                <label class="block text-[11px] font-black text-black mb-0.5">Razón de ausencia</label>
                                <select x-model="respuestas.padre_razon_ausencia" @change="alCambiarRazonAusencia('padre'); triggerAutosave()"
                                        class="w-full text-xs rounded-lg border-amber-400 bg-amber-50/40 focus:ring-black focus:border-black font-bold text-black">
                                    <option value="">-- Seleccionar razón --</option>
                                    <option value="Fallecido">Fallecido</option>
                                    <option value="Separados">Separados</option>
                                    <option value="Se desconoce el paradero">Se desconoce el paradero</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">DNI del Padre</label>
                            <input type="text" x-model="padreDni" @input="triggerAutosave()" maxlength="8" placeholder="8 dígitos"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Nombres y Apellidos</label>
                            <input type="text" x-model="padreNombres" @input="triggerAutosave()" placeholder="Ej.: Juan Pérez Díaz"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black uppercase font-bold text-black">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Teléfono</label>
                                <input type="text" x-model="padreTelefono" @input="triggerAutosave()" placeholder="Ej.: 987654321"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Ocupación</label>
                                <input type="text" x-model="padreOcupacion" @input="triggerAutosave()" placeholder="Ej.: Agricultor"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black uppercase text-black font-semibold">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Grado de Estudios</label>
                            <select x-model="padreGradoEstudios" @change="triggerAutosave()" class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                                <option value="">-- Seleccionar --</option>
                                <option value="Sin estudios">Sin estudios</option>
                                <option value="Primaria incompleta">Primaria incompleta</option>
                                <option value="Primaria completa">Primaria completa</option>
                                <option value="Secundaria incompleta">Secundaria incompleta</option>
                                <option value="Secundaria completa">Secundaria completa</option>
                                <option value="Técnico incompleto">Técnico incompleto</option>
                                <option value="Técnico completo">Técnico completo</option>
                                <option value="Superior universitario incompleto">Superior universitario incompleto</option>
                                <option value="Superior universitario completo">Superior universitario completo</option>
                                <option value="Posgrado">Posgrado</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Domicilio</label>
                            <input type="text" x-model="padreDomicilio" @input="triggerAutosave()" placeholder="Ej.: Av. Grau 123"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                        </div>
                    </div>

                    <!-- MADRE -->
                    <div class="p-4 rounded-xl border-2 space-y-3 transition-all"
                         :class="apoderadoRol === 'MADRE' ? 'bg-white border-black ring-2 ring-black/10' : 'bg-gray-50 border-gray-300'">
                        <div class="font-black text-xs text-black uppercase flex flex-wrap items-center justify-between gap-1.5 border-b border-gray-300 pb-1.5">
                            <span>
                                Datos de la Madre
                                <span x-show="esParejaSeparada()" class="text-[10px] font-bold text-gray-600 normal-case">(Opcional)</span>
                            </span>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="madreDomicilio = padreDomicilio; triggerAutosave()" 
                                        class="text-[10px] text-black font-black underline">
                                    Mismo domicilio que padre
                                </button>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer px-2 py-0.5 rounded-md border text-[10px] font-black transition-all select-none"
                                       :class="apoderadoRol === 'MADRE' ? 'bg-black text-white border-black' : 'bg-white text-black border-gray-400 hover:bg-gray-100'">
                                    <input type="checkbox"
                                           :checked="apoderadoRol === 'MADRE'"
                                           @change="toggleApoderado('MADRE', $event.target.checked)"
                                           class="rounded border-gray-400 text-black focus:ring-black w-3.5 h-3.5">
                                    <span>Es la apoderada</span>
                                </label>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-2 bg-white p-2.5 rounded-lg border border-gray-300">
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Estado de la Madre</label>
                                <select x-model="respuestas.madre_estado" @change="alCambiarEstadoProgenitor('madre'); triggerAutosave()"
                                        class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-bold text-black">
                                    <option value="">-- Seleccionar --</option>
                                    <option value="Presente">Presente</option>
                                    <option value="Ausente">Ausente</option>
                                </select>
                            </div>
                            <div x-show="respuestas.madre_estado === 'Ausente'" x-cloak>
                                <label class="block text-[11px] font-black text-black mb-0.5">Razón de ausencia</label>
                                <select x-model="respuestas.madre_razon_ausencia" @change="alCambiarRazonAusencia('madre'); triggerAutosave()"
                                        class="w-full text-xs rounded-lg border-amber-400 bg-amber-50/40 focus:ring-black focus:border-black font-bold text-black">
                                    <option value="">-- Seleccionar razón --</option>
                                    <option value="Fallecido">Fallecido(a)</option>
                                    <option value="Separados">Separados</option>
                                    <option value="Se desconoce el paradero">Se desconoce el paradero</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">DNI de la Madre</label>
                            <input type="text" x-model="madreDni" @input="triggerAutosave()" maxlength="8" placeholder="8 dígitos"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Nombres y Apellidos</label>
                            <input type="text" x-model="madreNombres" @input="triggerAutosave()" placeholder="Ej.: María Rojas Vega"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black uppercase font-bold text-black">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Teléfono</label>
                                <input type="text" x-model="madreTelefono" @input="triggerAutosave()" placeholder="Ej.: 987654321"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Ocupación</label>
                                <input type="text" x-model="madreOcupacion" @input="triggerAutosave()" placeholder="Ej.: Comerciante"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black uppercase text-black font-semibold">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Grado de Estudios</label>
                            <select x-model="madreGradoEstudios" @change="triggerAutosave()" class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                                <option value="">-- Seleccionar --</option>
                                <option value="Sin estudios">Sin estudios</option>
                                <option value="Primaria incompleta">Primaria incompleta</option>
                                <option value="Primaria completa">Primaria completa</option>
                                <option value="Secundaria incompleta">Secundaria incompleta</option>
                                <option value="Secundaria completa">Secundaria completa</option>
                                <option value="Técnico incompleto">Técnico incompleto</option>
                                <option value="Técnico completo">Técnico completo</option>
                                <option value="Superior universitario incompleto">Superior universitario incompleto</option>
                                <option value="Superior universitario completo">Superior universitario completo</option>
                                <option value="Posgrado">Posgrado</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Domicilio</label>
                            <input type="text" x-model="madreDomicilio" @input="triggerAutosave()" placeholder="Ej.: Av. Grau 123"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                        </div>
                    </div>

                    <!-- APODERADO -->
                    <div class="p-4 rounded-xl border-2 space-y-3 transition-all"
                         :class="[apoderadoRol !== '' ? 'bg-gray-100 border-black' : 'bg-gray-50 border-gray-300', esCampoFaltante('apoderadoNombres') ? 'campo-faltante' : '']"
                         :data-faltante="esCampoFaltante('apoderadoNombres') ? '1' : null">
                        <div class="font-black text-xs text-black uppercase flex flex-wrap items-center justify-between gap-1.5 border-b border-gray-300 pb-1.5">
                            <span>Datos del Apoderado</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-black"
                                  :class="apoderadoRol !== '' ? 'bg-black text-white' : 'bg-white text-gray-700 border border-gray-400'"
                                  x-text="apoderadoRol === 'PADRE' ? 'Autocompletado: Padre' : (apoderadoRol === 'MADRE' ? 'Autocompletado: Madre' : 'Otra persona (Manual)')">
                            </span>
                        </div>
                        <p class="text-[10px] font-semibold text-gray-700 leading-tight" x-show="apoderadoRol !== ''">
                            Los datos se llenan y actualizan automáticamente desde <strong x-text="apoderadoRol === 'PADRE' ? 'el Padre' : 'la Madre'"></strong>. Desmarque el check si el apoderado es otra persona.
                        </p>
                        <p class="text-[10px] font-semibold text-gray-600 leading-tight" x-show="apoderadoRol === ''">
                            Si el apoderado es papá o mamá, marque el check dentro de sus datos; si es otra persona, llene este bloque manualmente.
                        </p>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Parentesco</label>
                                <input type="text" x-model="apoderadoParentesco" @input="triggerAutosave()" :readonly="apoderadoRol !== ''" placeholder="Ej.: Tía, Abuela"
                                       :class="apoderadoRol !== '' ? 'bg-gray-200/70 cursor-not-allowed' : 'bg-white'"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black uppercase text-black font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">DNI Apoderado</label>
                                <input type="text" x-model="apoderadoDni" @input="triggerAutosave()" :readonly="apoderadoRol !== ''" maxlength="8" placeholder="8 dígitos"
                                       :class="apoderadoRol !== '' ? 'bg-gray-200/70 cursor-not-allowed' : 'bg-white'"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-mono">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Nombres y Apellidos</label>
                            <input type="text" x-model="apoderadoNombres" @input="triggerAutosave()" :readonly="apoderadoRol !== ''" placeholder="Ej.: Rosa Díaz Vega"
                                   :class="[apoderadoRol !== '' ? 'bg-gray-200/70 cursor-not-allowed' : 'bg-white', esCampoFaltante('apoderadoNombres') ? 'campo-faltante' : '']"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black uppercase font-bold text-black">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Teléfono</label>
                                <input type="text" x-model="apoderadoTelefono" @input="triggerAutosave()" :readonly="apoderadoRol !== ''" placeholder="Ej.: 987654321"
                                       :class="apoderadoRol !== '' ? 'bg-gray-200/70 cursor-not-allowed' : 'bg-white'"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-black text-black mb-0.5">Ocupación</label>
                                <input type="text" x-model="apoderadoOcupacion" @input="triggerAutosave()" :readonly="apoderadoRol !== ''" placeholder="Ej.: Docente"
                                       :class="apoderadoRol !== '' ? 'bg-gray-200/70 cursor-not-allowed' : 'bg-white'"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black uppercase text-black font-semibold">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Grado de Estudios</label>
                            <select x-model="apoderadoGradoEstudios" @change="triggerAutosave()" :disabled="apoderadoRol !== ''"
                                    :class="apoderadoRol !== '' ? 'bg-gray-200/70 cursor-not-allowed' : 'bg-white'"
                                    class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                                <option value="">-- Seleccionar --</option>
                                <option value="Sin estudios">Sin estudios</option>
                                <option value="Primaria incompleta">Primaria incompleta</option>
                                <option value="Primaria completa">Primaria completa</option>
                                <option value="Secundaria incompleta">Secundaria incompleta</option>
                                <option value="Secundaria completa">Secundaria completa</option>
                                <option value="Técnico incompleto">Técnico incompleto</option>
                                <option value="Técnico completo">Técnico completo</option>
                                <option value="Superior universitario incompleto">Superior universitario incompleto</option>
                                <option value="Superior universitario completo">Superior universitario completo</option>
                                <option value="Posgrado">Posgrado</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-black mb-0.5">Domicilio</label>
                            <input type="text" x-model="apoderadoDomicilio" @input="triggerAutosave()" :readonly="apoderadoRol !== ''" placeholder="Ej.: Jr. Lima 456"
                                   :class="apoderadoRol !== '' ? 'bg-gray-200/70 cursor-not-allowed' : 'bg-white'"
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black text-black font-semibold">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. SITUACIÓN FAMILIAR Y CONVIVENCIA (PREGUNTAS 18, 19, 20) -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <h3 class="text-sm font-black text-black uppercase tracking-wider mb-4 flex items-center gap-2 border-b-2 border-gray-200 pb-2">
                    <span class="w-6 h-6 rounded-lg bg-black text-white flex items-center justify-center text-xs font-black">3</span>
                    <span>Situación Familiar y Convivencia</span>
                </h3>

                <div class="space-y-5">
                    <!-- PREGUNTA 18: NÚMERO DE HERMANOS -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center">
                        <div class="md:col-span-3">
                            <label class="block text-xs font-black text-black">
                                18. Número total de hermanos del estudiante
                            </label>
                            <p class="text-[11px] text-gray-600 font-semibold">Colocar 0 si es hijo único.</p>
                        </div>
                        <div>
                            <input type="number" min="0" x-model.number="respuestas.num_hermanos" @input="triggerAutosave()"
                                   class="w-full text-xs font-black text-black rounded-xl border-gray-400 focus:ring-black focus:border-black">
                        </div>
                    </div>

                    <!-- PREGUNTA 19: ¿CON QUIÉN VIVE EL ESTUDIANTE? (CHECKS MULTI-SELECCIÓN) -->
                    <div class="p-4 rounded-xl bg-gray-50 border-2 border-gray-400 transition"
                         :class="{ 'campo-faltante': esCampoFaltante('vive_con') }"
                         :data-faltante="esCampoFaltante('vive_con') ? '1' : null">
                        <label class="block text-sm font-black text-black mb-1">
                            19. PERSONAS CON QUIENES VIVE EL ESTUDIANTE <span class="text-rose-600 font-black">*</span>
                        </label>
                        <p class="text-[11px] text-black font-bold mb-3">Marque todas las opciones que correspondan para armar la lista de convivencia:</p>

                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2.5">
                            <template x-for="item in opcionesConvivencia" :key="item.id">
                                <label class="flex items-center gap-2 p-3 rounded-xl border-2 transition cursor-pointer text-xs"
                                       :class="viveConSelected.includes(item.id) ? 'bg-black text-white border-black font-black shadow-sm' : 'bg-white border-gray-300 text-black font-black hover:bg-gray-100'">
                                    <input type="checkbox" :value="item.id" x-model="viveConSelected" @change="actualizarViveCon()"
                                           class="rounded border-gray-400 text-black focus:ring-black">
                                    <span x-text="item.label"></span>
                                </label>
                            </template>
                        </div>

                        <!-- Opción Otro especificar -->
                        <div class="mt-3" x-show="viveConSelected.includes('Otro')">
                            <label class="block text-[11px] font-black text-black mb-0.5">Especifique otros familiares o personas con quienes vive:</label>
                            <input type="text" x-model="viveConOtro" @input="actualizarViveCon()"
                                   placeholder="Ej.: Tía materna, prima hermana, bisabuela..."
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black bg-white font-bold text-black">
                        </div>
                    </div>

                    <!-- PREGUNTA 20 & TABLA DE HERMANOS EN LA IE (ARMADO DE FAMILIAS) -->
                    <div class="p-4 rounded-xl bg-gray-50 border-2 border-gray-400 space-y-3 transition"
                         :class="{ 'campo-faltante': esCampoFaltante('hermanos_en_ie') || esCampoFaltante('hermanosDatos') }"
                         :data-faltante="(esCampoFaltante('hermanos_en_ie') || esCampoFaltante('hermanosDatos')) ? '1' : null">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <label class="block text-sm font-black text-black">
                                    20. ¿TIENE HERMANOS QUE ESTUDIAN ACTUALMENTE EN LA INSTITUCIÓN EDUCATIVA?
                                </label>
                                <p class="text-[11px] text-black font-bold">Permite asociar y unificar los registros familiares en el sistema.</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="setTieneHermanos('Sí')"
                                        :class="respuestas.hermanos_en_ie === 'Sí' ? 'bg-black text-white font-black border-black' : 'bg-white text-black border border-gray-400 font-bold'"
                                        class="px-5 py-2 rounded-xl text-xs border-2 transition">
                                    Sí
                                </button>
                                <button type="button" @click="setTieneHermanos('No')"
                                        :class="respuestas.hermanos_en_ie === 'No' ? 'bg-black text-white font-black border-black' : 'bg-white text-black border border-gray-400 font-bold'"
                                        class="px-5 py-2 rounded-xl text-xs border-2 transition">
                                    No
                                </button>
                            </div>
                        </div>

                        <!-- PANEL DINÁMICO DE HERMANOS -->
                        <div x-show="respuestas.hermanos_en_ie === 'Sí'" x-cloak class="mt-3 pt-3 border-t-2 border-gray-300 space-y-3">
                            <div x-show="!readOnly" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                                <div class="relative flex-1" @click.away="searchHermanoResults = []">
                                    <input type="text" x-model="searchHermanoQuery" @input.debounce.300ms="buscarHermano()"
                                           placeholder="Buscar hermano(a) por nombres y apellidos, apellidos y nombres o DNI..."
                                           class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black bg-white py-2 px-3 font-semibold text-black">

                                    <div x-show="searchHermanoResults.length > 0" x-cloak
                                         class="absolute left-0 right-0 top-full mt-1 bg-white rounded-lg shadow-lg border-2 border-gray-400 max-h-48 overflow-y-auto z-50 divide-y divide-gray-200">
                                        <template x-for="h in searchHermanoResults" :key="h.id">
                                            <button type="button" @click="anadirHermanoDesdeBusqueda(h)"
                                                    class="w-full text-left p-2.5 hover:bg-gray-100 text-xs flex items-center justify-between">
                                                <div>
                                                    <span class="font-black text-black" x-text="h.nombre_completo"></span>
                                                    <span class="text-gray-700 font-bold text-[11px]" x-text="` (DNI: ${h.dni} · ${h.grado_actual || 'Sin aula'})`"></span>
                                                </div>
                                                <span class="text-[11px] text-black font-black underline">+ Añadir</span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                <button type="button" @click="abrirModalManualHermano()"
                                        class="px-4 py-2 bg-black text-white rounded-lg text-xs font-black hover:bg-gray-800 transition flex items-center justify-center gap-1.5 shadow-sm">
                                    <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                    </svg>
                                    <span>+ Añadir Manualmente</span>
                                </button>
                            </div>

                            <!-- TABLA DE HERMANOS REGISTRADOS -->
                            <div class="overflow-x-auto bg-white rounded-xl border-2 border-gray-300 shadow-sm">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-gray-200 text-black uppercase font-black text-[10px] border-b border-gray-300">
                                        <tr>
                                            <th class="p-2.5">DNI</th>
                                            <th class="p-2.5">Nombres y Apellidos</th>
                                            <th class="p-2.5">Grado / Nivel</th>
                                            <th x-show="!readOnly" class="p-2.5 text-center w-12">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <template x-for="(hermano, index) in hermanosDatos" :key="index">
                                            <tr class="hover:bg-gray-50">
                                                <td class="p-2.5 font-mono font-black text-black" x-text="hermano.dni || 'S/D'"></td>
                                                <td class="p-2.5 font-bold uppercase text-black" x-text="hermano.nombre"></td>
                                                <td class="p-2.5 text-black font-semibold" x-text="hermano.grado || '—'"></td>
                                                <td x-show="!readOnly" class="p-2.5 text-center">
                                                    <button type="button" @click="eliminarHermano(index)" class="text-rose-600 hover:text-rose-900 font-black p-1" title="Quitar hermano">
                                                        <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </button>
                                                </td>
                                            </tr>
                                        </template>
                                        <template x-if="hermanosDatos.length === 0">
                                            <tr>
                                                <td colspan="4" class="p-3 text-center text-gray-500 font-semibold italic">
                                                    No se han añadido hermanos en la IE aún. Use el buscador de arriba.
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- PREGUNTA 23: AXIOLOGÍA INSTITUCIONAL -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 bg-gray-50 rounded-xl border border-gray-300 transition"
                         :class="{ 'campo-faltante': esCampoFaltante('acuerdo_comunion') }"
                         :data-faltante="esCampoFaltante('acuerdo_comunion') ? '1' : null">
                        <div class="text-xs text-black font-bold">
                            <strong class="font-black">23. Axiología de la IE:</strong> La axiología de la institución educativa es promover la <strong class="underline">COMUNIÓN y PARTICIPACIÓN</strong> a la luz del evangelio y de la espiritualidad Agustiniana. ¿Acepta?
                        </div>
                        <select x-model="respuestas.acuerdo_comunion" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('acuerdo_comunion') }"
                                class="text-xs rounded-lg border-gray-400 font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 5. VIDA DE FE Y SACRAMENTOS (PREGUNTA 27.3 MULTI-CHECK) -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <h3 class="text-sm font-black text-black uppercase tracking-wider mb-4 flex items-center gap-2 border-b-2 border-gray-200 pb-2">
                    <span class="w-6 h-6 rounded-lg bg-black text-white flex items-center justify-center text-xs font-black">4</span>
                    <span>Vida de Fe del Estudiante y la Familia</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-black text-black mb-1">24. Parroquia a la que asiste</label>
                        <input type="text" x-model="respuestas.parroquia" @input="triggerAutosave()" placeholder="Ej.: Parroquia San Juan Bautista"
                               class="w-full text-xs rounded-xl border-gray-400 focus:ring-black focus:border-black font-semibold text-black">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-black mb-1">25. Comunidad zonal a la que pertenece</label>
                        <input type="text" x-model="respuestas.comunidad_zonal" @input="triggerAutosave()" placeholder="Ej.: Comunidad Santa Rosa"
                               class="w-full text-xs rounded-xl border-gray-400 focus:ring-black focus:border-black font-semibold text-black">
                    </div>
                    <div>
                        <label class="block text-xs font-black text-black mb-1">26.1 Bautizo celebrado</label>
                        <select x-model="respuestas.sacramento_bautizo" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('sacramento_bautizo') }"
                                :data-faltante="esCampoFaltante('sacramento_bautizo') ? '1' : null"
                                class="w-full text-xs rounded-xl border-gray-400 focus:ring-black font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-black mb-1">26.2 Eucaristía / Primera Comunión</label>
                        <select x-model="respuestas.sacramento_eucaristia" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('sacramento_eucaristia') }"
                                :data-faltante="esCampoFaltante('sacramento_eucaristia') ? '1' : null"
                                class="w-full text-xs rounded-xl border-gray-400 focus:ring-black font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- SACRAMENTO CONFIRMACIÓN (SOLO SECUNDARIA) -->
                    <div x-show="nivel === 'secundaria'">
                        <label class="block text-xs font-black text-black mb-1">26.3 Sacramento de Confirmación</label>
                        <select x-model="respuestas.sacramento_confirmacion" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('sacramento_confirmacion') }"
                                :data-faltante="esCampoFaltante('sacramento_confirmacion') ? '1' : null"
                                class="w-full text-xs rounded-xl border-gray-400 focus:ring-black font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-black mb-1">27.1 ¿Considera importante la Eucaristía?</label>
                        <select x-model="respuestas.eucaristia_importante" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('eucaristia_importante') }"
                                :data-faltante="esCampoFaltante('eucaristia_importante') ? '1' : null"
                                class="w-full text-xs rounded-xl border-gray-400 focus:ring-black font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-black text-black mb-1">27.2 ¿Por qué?</label>
                        <input type="text" x-model="respuestas.eucaristia_por_que" @input="triggerAutosave()" placeholder="Ej.: Fortalece la fe y la unión familiar..."
                               class="w-full text-xs rounded-xl border-gray-400 focus:ring-black focus:border-black font-semibold text-black">
                    </div>

                    <!-- PREGUNTA 27.3: DÍAS DE EUCARISTÍA (MULTI-CHECK) -->
                    <div class="md:col-span-3 p-4 rounded-xl bg-gray-50 border-2 border-gray-400">
                        <label class="block text-sm font-black text-black mb-1">
                            27.3 ¿QUÉ DÍA(S) PARTICIPA EN LA EUCARISTÍA? (SELECCIÓN MÚLTIPLE)
                        </label>
                        <p class="text-[11px] text-black font-bold mb-3">Marque todos los días en que la familia acude habitualmente:</p>
                        
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <template x-for="dia in opcionesEucaristiaDias" :key="dia">
                                <label class="flex items-center gap-2 p-3 rounded-xl border-2 transition cursor-pointer text-xs"
                                       :class="eucaristiaDiasSelected.includes(dia) ? 'bg-black text-white border-black font-black shadow-sm' : 'bg-white border-gray-300 text-black font-black hover:bg-gray-100'">
                                    <input type="checkbox" :value="dia" x-model="eucaristiaDiasSelected" @change="actualizarEucaristiaDia()"
                                           class="rounded border-gray-400 text-black focus:ring-black">
                                    <span x-text="dia"></span>
                                </label>
                            </template>
                        </div>

                        <div class="mt-2.5" x-show="eucaristiaDiasSelected.includes('Otro')">
                            <input type="text" x-model="eucaristiaDiaOtro" @input="actualizarEucaristiaDia()"
                                   placeholder="Especifique otros días o celebraciones..."
                                   class="w-full text-xs rounded-lg border-gray-400 focus:ring-black bg-white font-bold text-black">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. SITUACIÓN CONYUGAL Y SALUD -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <h3 class="text-sm font-black text-black uppercase tracking-wider mb-4 flex items-center gap-2 border-b-2 border-gray-200 pb-2">
                    <span class="w-6 h-6 rounded-lg bg-black text-white flex items-center justify-center text-xs font-black">5</span>
                    <span>Situación Conyugal y Salud del Estudiante</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-black text-black mb-1">28. ¿Padres Casados?</label>
                        <select x-model="respuestas.padres_casados" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('padres_casados') }"
                                :data-faltante="esCampoFaltante('padres_casados') ? '1' : null"
                                class="w-full text-xs rounded-xl border-gray-400 font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-black mb-1">28.1 Estado Conyugal</label>
                        <select x-model="respuestas.estado_conyugal" @change="triggerAutosave()" class="w-full text-xs rounded-xl border-gray-400 font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Religioso">Religioso</option>
                            <option value="Eclesiástico">Eclesiástico</option>
                            <option value="Civil">Civil</option>
                            <option value="Civil y Religioso">Civil y Religioso</option>
                            <option value="Conviviente">Conviviente</option>
                            <option value="Separados">Separados</option>
                            <option value="Divorciados">Divorciados</option>
                            <option value="Madre soltera">Madre soltera</option>
                            <option value="Padre soltero">Padre soltero</option>
                            <option value="Viudo(a)">Viudo(a)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-black mb-1">29. ¿Padece alguna enfermedad?</label>
                        <select x-model="respuestas.enfermedad" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('enfermedad') }"
                                :data-faltante="esCampoFaltante('enfermedad') ? '1' : null"
                                class="w-full text-xs rounded-xl border-gray-400 font-black text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="No">No</option>
                            <option value="Sí">Sí</option>
                        </select>
                    </div>

                    <div x-show="respuestas.enfermedad === 'Sí'" class="md:col-span-3 grid grid-cols-1 sm:grid-cols-2 gap-4 p-3 bg-gray-50 rounded-xl border-2 border-gray-400">
                        <div>
                            <label class="block text-xs font-black text-black mb-1">30. ¿Conoce el diagnóstico?</label>
                            <select x-model="respuestas.conoce_diagnostico" @change="triggerAutosave()" class="w-full text-xs rounded-xl border-gray-400 font-black text-black">
                                <option value="">-- Seleccionar --</option>
                                <option value="Sí">Sí</option>
                                <option value="No">No</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-black text-black mb-1">31. ¿Cuál es la condición / diagnóstico?</label>
                            <input type="text" x-model="respuestas.diagnostico_cual" @input="triggerAutosave()" placeholder="Detallar diagnóstico..."
                                   class="w-full text-xs rounded-xl border-gray-400 font-semibold text-black">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-black mb-1">32. Patria Potestad (en padres separados)</label>
                        <input type="text" x-model="respuestas.patria_potestad" @input="triggerAutosave()" placeholder="Ej.: Ambos padres / Solo mamá"
                               class="w-full text-xs rounded-xl border-gray-400 font-semibold text-black">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-black text-black mb-1">33. Persona sin patria potestad dispuesta a apoyar</label>
                        <input type="text" x-model="respuestas.persona_dispuesta" @input="triggerAutosave()" placeholder="Ej.: Sí, apoya económicamente y en visitas"
                               class="w-full text-xs rounded-xl border-gray-400 font-semibold text-black">
                    </div>
                </div>
            </div>

            <!-- 7. CUMPLIMIENTO DE NORMAS (CONDICIONADO POR SEXO: CORTE CABELLO VS TRENZAS) -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <h3 class="text-sm font-black text-black uppercase tracking-wider mb-4 flex items-center justify-between border-b-2 border-gray-200 pb-2">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-lg bg-black text-white flex items-center justify-center text-xs font-black">6</span>
                        <span>Cumplimiento de Normas Institucionales</span>
                    </div>
                    <span class="text-xs px-3 py-1 rounded-full font-black border-2 border-black"
                          :class="estudianteSexo === 'M' ? 'bg-blue-100 text-black' : (estudianteSexo === 'F' ? 'bg-pink-100 text-black' : 'bg-gray-100 text-black')"
                          x-text="estudianteSexo === 'M' ? 'NORMAS APLICABLES: ESTUDIANTE MASCULINO' : (estudianteSexo === 'F' ? 'NORMAS APLICABLES: ESTUDIANTE FEMENINA' : 'ATENCIÓN: SELECCIONE EL SEXO DEL ESTUDIANTE')">
                    </span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- HORARIO DE ENTRADA -->
                    <div class="p-3 rounded-xl border-2 border-gray-300 flex items-center justify-between transition"
                         :class="{ 'campo-faltante': esCampoFaltante('norma_horario') }"
                         :data-faltante="esCampoFaltante('norma_horario') ? '1' : null">
                        <span class="text-xs text-black">
                            <strong class="font-black text-black">Horario de entrada:</strong>
                            <span x-show="nivel === 'primaria'">La entrada a la IE es 7:05 am (puerta cierra 7:15 am) y por la tarde Ed. Física/Inglés 2:15 pm a 5:30 pm. (R.M. N.° 613-2026-MINEDU)</span>
                            <span x-show="nivel === 'secundaria'" x-cloak>La entrada de los estudiantes a la IE es a las 6:45 am, la puerta se cerrará a las 6:50 am. (R.M. N.° 613-2026-MINEDU)</span>
                        </span>
                        <select x-model="respuestas.norma_horario" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('norma_horario') }"
                                class="text-xs rounded-lg border-gray-400 font-black text-black ml-2">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- CORTE DE CABELLO ESCOLAR (HABILITADO SOLO PARA MASCULINO) -->
                    <div class="p-3 rounded-xl border-2 transition"
                         :class="[estudianteSexo === 'M' ? 'border-black bg-white' : 'border-gray-200 bg-gray-100 opacity-60', esCampoFaltante('norma_corte_cabello') ? 'campo-faltante' : '']"
                         :data-faltante="esCampoFaltante('norma_corte_cabello') ? '1' : null">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-xs font-black text-black">
                                    Corte de cabello escolar sin modas ni cortes en las cejas
                                </span>
                                <template x-if="estudianteSexo === 'F'">
                                    <span class="block text-[11px] text-gray-700 font-bold mt-0.5">
                                        No aplica (Estudiante femenina)
                                    </span>
                                </template>
                            </div>
                            <select x-model="respuestas.norma_corte_cabello" @change="triggerAutosave()"
                                    :disabled="estudianteSexo === 'F'"
                                    :class="{ 'campo-faltante': esCampoFaltante('norma_corte_cabello') }"
                                    class="text-xs rounded-lg border-gray-400 font-black text-black ml-2">
                                <option value="">-- Seleccionar --</option>
                                <option value="Sí">Sí</option>
                                <option value="No">No</option>
                                <option value="No aplica">No aplica</option>
                            </select>
                        </div>
                    </div>

                    <!-- CABELLO TRENZADO (HABILITADO SOLO PARA FEMENINO) -->
                    <div class="p-3 rounded-xl border-2 transition"
                         :class="[estudianteSexo === 'F' ? 'border-black bg-white' : 'border-gray-200 bg-gray-100 opacity-60', esCampoFaltante('norma_cabello_trenzado') ? 'campo-faltante' : '']"
                         :data-faltante="esCampoFaltante('norma_cabello_trenzado') ? '1' : null">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="text-xs font-black text-black">
                                    Cabello trenzado, sin maquillaje ni accesorios ni maquillaje
                                </span>
                                <template x-if="estudianteSexo === 'M'">
                                    <span class="block text-[11px] text-gray-700 font-bold mt-0.5">
                                        No aplica (Estudiante masculino)
                                    </span>
                                </template>
                            </div>
                            <select x-model="respuestas.norma_cabello_trenzado" @change="triggerAutosave()"
                                    :disabled="estudianteSexo === 'M'"
                                    :class="{ 'campo-faltante': esCampoFaltante('norma_cabello_trenzado') }"
                                    class="text-xs rounded-lg border-gray-400 font-black text-black ml-2">
                                <option value="">-- Seleccionar --</option>
                                <option value="Sí">Sí</option>
                                <option value="No">No</option>
                                <option value="No aplica">No aplica</option>
                            </select>
                        </div>
                    </div>

                    <!-- UNIFORME COMPLETO -->
                    <div class="p-3 rounded-xl border-2 border-gray-300 flex items-center justify-between transition"
                         :class="{ 'campo-faltante': esCampoFaltante('norma_uniforme') }"
                         :data-faltante="esCampoFaltante('norma_uniforme') ? '1' : null">
                        <span class="text-xs text-black">
                            <strong class="font-black text-black">Uso de uniforme completo</strong> según indicación en el RI.
                        </span>
                        <select x-model="respuestas.norma_uniforme" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('norma_uniforme') }"
                                class="text-xs rounded-lg border-gray-400 font-black text-black ml-2">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- ASISTENCIA Y PUNTUALIDAD -->
                    <div class="p-3 rounded-xl border-2 border-gray-300 flex items-center justify-between transition"
                         :class="{ 'campo-faltante': esCampoFaltante('norma_asistencia') }"
                         :data-faltante="esCampoFaltante('norma_asistencia') ? '1' : null">
                        <span class="text-xs text-black">
                            <strong class="font-black text-black">Asistencia y puntualidad</strong> diaria según horario establecido.
                        </span>
                        <select x-model="respuestas.norma_asistencia" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('norma_asistencia') }"
                                class="text-xs rounded-lg border-gray-400 font-black text-black ml-2">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <!-- COMPROMISO ECONÓMICO (R.M. 483-89: S/ 40.00 PRIMARIA / S/ 50.00 SECUNDARIA) -->
                    <div class="md:col-span-2 p-4 rounded-xl border-2 border-amber-300 bg-amber-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition"
                         :class="{ 'campo-faltante': esCampoFaltante('compromiso_pago') }"
                         :data-faltante="esCampoFaltante('compromiso_pago') ? '1' : null">
                        <div class="text-xs text-black leading-relaxed">
                            <strong class="font-black text-black uppercase tracking-wide block mb-1">Compromiso Económico (R.M. 483-89) <span class="text-rose-600">*</span></strong>
                            <span x-show="nivel === 'primaria'">
                                Según R.M. 483-89, los colegios de convenio o acción conjunta y/o parroquiales cobran una pensión módica a los padres de familia. ¿Asume usted el pago de <strong>S/ 40.00</strong> de manera puntual y mensual, respetando el cronograma de pago de patronato del año <span x-text="anoLectivo || {{ (int) ($entrevista->ano_lectivo_postula ?? $anoActual) }}">{{ (int) ($entrevista->ano_lectivo_postula ?? $anoActual) }}</span>; caso contrario, ¿asumirá un adicional por su impuntualidad?
                            </span>
                            <span x-show="nivel === 'secundaria'" x-cloak>
                                Según R.M. 483-89, los colegios de convenio o acción conjunta y/o parroquiales cobran una pensión módica a los padres de familia. ¿Asume usted el pago de <strong>S/ 50.00</strong> de manera puntual y mensual, respetando el cronograma de pago de patronato del año <span x-text="anoLectivo || {{ (int) ($entrevista->ano_lectivo_postula ?? $anoActual) }}">{{ (int) ($entrevista->ano_lectivo_postula ?? $anoActual) }}</span>; caso contrario, ¿asumirá un adicional por su impuntualidad?
                            </span>
                        </div>
                        <select x-model="respuestas.compromiso_pago" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('compromiso_pago') }"
                                class="text-xs rounded-lg border-gray-400 font-black text-black shrink-0 sm:ml-3">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 8. OBLIGACIONES Y AUTORIZACIONES -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border-2 border-gray-300">
                <h3 class="text-sm font-black text-black uppercase tracking-wider mb-4 flex items-center gap-2 border-b-2 border-gray-200 pb-2">
                    <span class="w-6 h-6 rounded-lg bg-black text-white flex items-center justify-center text-xs font-black">7</span>
                    <span>Obligaciones de Padres y Autorizaciones</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('oblig_reuniones_aula') }"
                         :data-faltante="esCampoFaltante('oblig_reuniones_aula') ? '1' : null">
                        <span>Reuniones de aula</span>
                        <select x-model="respuestas.oblig_reuniones_aula" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('oblig_reuniones_aula') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('oblig_atencion_padres') }"
                         :data-faltante="esCampoFaltante('oblig_atencion_padres') ? '1' : null">
                        <span>Atención a Padres</span>
                        <select x-model="respuestas.oblig_atencion_padres" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('oblig_atencion_padres') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('oblig_escuela_padres') }"
                         :data-faltante="esCampoFaltante('oblig_escuela_padres') ? '1' : null">
                        <span>Escuela para Padres / Jornadas</span>
                        <select x-model="respuestas.oblig_escuela_padres" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('oblig_escuela_padres') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div x-show="nivel === 'primaria'" class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('oblig_eucaristia') }"
                         :data-faltante="esCampoFaltante('oblig_eucaristia') ? '1' : null">
                        <span>Participación activa en Eucaristía</span>
                        <select x-model="respuestas.oblig_eucaristia" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('oblig_eucaristia') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('oblig_conservacion') }"
                         :data-faltante="esCampoFaltante('oblig_conservacion') ? '1' : null">
                        <span>Conservación de ambientes</span>
                        <select x-model="respuestas.oblig_conservacion" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('oblig_conservacion') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div x-show="nivel === 'secundaria'" x-cloak class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('oblig_actividades_ie') }"
                         :data-faltante="esCampoFaltante('oblig_actividades_ie') ? '1' : null">
                        <span>Actividades programadas por la IE</span>
                        <select x-model="respuestas.oblig_actividades_ie" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('oblig_actividades_ie') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('oblig_multa_apafa') }"
                         :data-faltante="esCampoFaltante('oblig_multa_apafa') ? '1' : null">
                        <span>Multa por inasistencia APAFA</span>
                        <select x-model="respuestas.oblig_multa_apafa" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('oblig_multa_apafa') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('acuerdo_integracion_aulas') }"
                         :data-faltante="esCampoFaltante('acuerdo_integracion_aulas') ? '1' : null">
                        <span>Integración de aulas</span>
                        <select x-model="respuestas.acuerdo_integracion_aulas" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('acuerdo_integracion_aulas') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('autoriza_comunicacion') }"
                         :data-faltante="esCampoFaltante('autoriza_comunicacion') ? '1' : null">
                        <span>Comunicaciones WhatsApp / llamada</span>
                        <select x-model="respuestas.autoriza_comunicacion" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('autoriza_comunicacion') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('autoriza_fotos_videos') }"
                         :data-faltante="esCampoFaltante('autoriza_fotos_videos') ? '1' : null">
                        <span>Uso de fotos y videos</span>
                        <select x-model="respuestas.autoriza_fotos_videos" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('autoriza_fotos_videos') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('autoriza_actividades') }"
                         :data-faltante="esCampoFaltante('autoriza_actividades') ? '1' : null">
                        <span>Actividades dentro/fuera (paseos, desfiles)</span>
                        <select x-model="respuestas.autoriza_actividades" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('autoriza_actividades') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>

                    <div class="p-3 bg-gray-50 rounded-xl border border-gray-300 flex items-center justify-between text-xs font-bold text-black transition"
                         :class="{ 'campo-faltante': esCampoFaltante('autoriza_atencion_medica') }"
                         :data-faltante="esCampoFaltante('autoriza_atencion_medica') ? '1' : null">
                        <span>Atención médica de emergencia</span>
                        <select x-model="respuestas.autoriza_atencion_medica" @change="triggerAutosave()"
                                :class="{ 'campo-faltante': esCampoFaltante('autoriza_atencion_medica') }"
                                class="rounded-lg text-xs font-black py-1 border-gray-400 text-black">
                            <option value="">-- Seleccionar --</option>
                            <option value="Sí">Sí</option>
                            <option value="No">No</option>
                        </select>
                    </div>
                </div>

                <!-- RETIRO DEL ESTUDIANTE (AUTORIZACIÓN Y LISTA DE PERSONAS) -->
                <div class="mt-4 pt-4 border-t-2 border-gray-200 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3 bg-gray-50 rounded-xl border border-gray-300 transition"
                         :class="{ 'campo-faltante': esCampoFaltante('autoriza_regresa_solo') }"
                         :data-faltante="esCampoFaltante('autoriza_regresa_solo') ? '1' : null">
                        <div>
                            <label class="block text-xs font-black text-black">
                                37.5 ¿Autoriza que el estudiante regrese solo a casa? <span class="text-rose-600 font-black">*</span>
                            </label>
                            <p class="text-[11px] text-gray-700 font-bold">
                                Si marca "No", podrá registrar a una o más personas autorizadas para recoger al estudiante al finalizar la jornada.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="setAutorizaRegresaSolo('Sí')"
                                    :class="respuestas.autoriza_regresa_solo === 'Sí' ? 'bg-black text-white font-black border-black' : 'bg-white text-black border border-gray-400 font-bold hover:bg-gray-100'"
                                    class="px-4 py-2 rounded-xl text-xs border-2 transition">
                                Sí (Regresa solo)
                            </button>
                            <button type="button" @click="setAutorizaRegresaSolo('No')"
                                    :class="respuestas.autoriza_regresa_solo === 'No' ? 'bg-black text-white font-black border-black' : 'bg-white text-black border border-gray-400 font-bold hover:bg-gray-100'"
                                    class="px-4 py-2 rounded-xl text-xs border-2 transition">
                                No (Será recogido)
                            </button>
                        </div>
                    </div>

                    <!-- PANEL DE PERSONAS AUTORIZADAS A RECOGER (OPCIONAL CUANDO NO REGRESA SOLO) -->
                    <div x-show="respuestas.autoriza_regresa_solo === 'No'" x-cloak class="p-4 rounded-xl bg-gray-50 border-2 border-gray-400 space-y-3 transition">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-300 pb-2">
                            <div>
                                <h4 class="text-xs font-black text-black uppercase tracking-wider flex items-center gap-2">
                                    <span>Personas Autorizadas a Recoger al Estudiante</span>
                                    <span class="text-gray-600 font-bold text-[10px] lowercase">(opcional)</span>
                                </h4>
                                <p class="text-[11px] text-black font-bold">
                                    Añada a los familiares, apoderados o personas de confianza que pueden retirar al alumno (mamá, abuela, tíos, movilidad, etc.).
                                </p>
                            </div>
                            <span class="text-xs font-black px-2.5 py-1 bg-black text-white rounded-lg self-start sm:self-auto"
                                  x-text="personasRecogen.length + ' registrada(s)'"></span>
                        </div>

                        <!-- FORMULARIO RÁPIDO PARA AGREGAR PERSONA -->
                        <div x-show="!readOnly" class="grid grid-cols-1 sm:grid-cols-12 gap-2 bg-white p-3 rounded-xl border-2 border-gray-300">
                            <div class="sm:col-span-5">
                                <label class="block text-[10px] font-black uppercase text-black mb-1">
                                    Nombres y Apellidos Completos <span class="text-rose-600 font-black">*</span>
                                </label>
                                <input type="text" x-model="nuevaPersonaRecoge.nombre"
                                       @keydown.enter.prevent="anadirPersonaRecoge()"
                                       placeholder="Ej.: ROSA ELENA FLORES DÍAZ"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-black text-black uppercase py-2 px-3">
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[10px] font-black uppercase text-black mb-1">
                                    Parentesco / Vínculo
                                </label>
                                <input type="text" x-model="nuevaPersonaRecoge.parentesco"
                                       @keydown.enter.prevent="anadirPersonaRecoge()"
                                       placeholder="Ej.: Abuela / Tío / Movilidad"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-bold text-black py-2 px-3">
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-black uppercase text-black mb-1">
                                    DNI (Opcional)
                                </label>
                                <input type="text" x-model="nuevaPersonaRecoge.dni" maxlength="8"
                                       @keydown.enter.prevent="anadirPersonaRecoge()"
                                       placeholder="8 dígitos"
                                       class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-mono font-bold text-black py-2 px-3">
                            </div>

                            <div class="sm:col-span-2 flex items-end">
                                <button type="button" @click="anadirPersonaRecoge()"
                                        class="w-full py-2 px-3 bg-black text-white rounded-lg text-xs font-black hover:bg-gray-800 transition flex items-center justify-center gap-1 shadow-sm">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                    </svg>
                                    <span>+ Añadir</span>
                                </button>
                            </div>
                        </div>

                        <!-- TABLA DE PERSONAS REGISTRADAS -->
                        <div class="overflow-x-auto bg-white rounded-xl border-2 border-gray-300 shadow-sm">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-gray-200 text-black uppercase font-black text-[10px] border-b border-gray-300">
                                    <tr>
                                        <th class="p-2.5">Nombres y Apellidos</th>
                                        <th class="p-2.5">Parentesco / Vínculo</th>
                                        <th class="p-2.5">DNI</th>
                                        <th x-show="!readOnly" class="p-2.5 text-center w-24">Acción</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <template x-for="(persona, idx) in personasRecogen" :key="idx">
                                        <tr class="hover:bg-gray-50">
                                            <template x-if="editandoPersonaRecoge.idx !== idx">
                                                <td class="p-2.5 font-black uppercase text-black" x-text="persona.nombre"></td>
                                            </template>
                                            <template x-if="editandoPersonaRecoge.idx === idx">
                                                <td class="p-2">
                                                    <input type="text" x-model="editandoPersonaRecoge.nombre"
                                                           @keydown.enter.prevent="guardarEdicionPersonaRecoge()"
                                                           @keydown.escape.prevent="cancelarEdicionPersonaRecoge()"
                                                           class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-black text-black uppercase py-1.5 px-2">
                                                </td>
                                            </template>

                                            <template x-if="editandoPersonaRecoge.idx !== idx">
                                                <td class="p-2.5 text-black font-bold" x-text="persona.parentesco || 'Familiar'"></td>
                                            </template>
                                            <template x-if="editandoPersonaRecoge.idx === idx">
                                                <td class="p-2">
                                                    <input type="text" x-model="editandoPersonaRecoge.parentesco"
                                                           @keydown.enter.prevent="guardarEdicionPersonaRecoge()"
                                                           @keydown.escape.prevent="cancelarEdicionPersonaRecoge()"
                                                           class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-bold text-black py-1.5 px-2">
                                                </td>
                                            </template>

                                            <template x-if="editandoPersonaRecoge.idx !== idx">
                                                <td class="p-2.5 font-mono font-bold text-black" x-text="persona.dni || 'S/D'"></td>
                                            </template>
                                            <template x-if="editandoPersonaRecoge.idx === idx">
                                                <td class="p-2">
                                                    <input type="text" x-model="editandoPersonaRecoge.dni" maxlength="8"
                                                           @keydown.enter.prevent="guardarEdicionPersonaRecoge()"
                                                           @keydown.escape.prevent="cancelarEdicionPersonaRecoge()"
                                                           class="w-full text-xs rounded-lg border-gray-400 focus:ring-black focus:border-black font-mono font-bold text-black py-1.5 px-2">
                                                </td>
                                            </template>

                                            <td x-show="!readOnly" class="p-2.5 text-center whitespace-nowrap">
                                                <template x-if="editandoPersonaRecoge.idx !== idx">
                                                    <div class="inline-flex items-center justify-center gap-1">
                                                        <button type="button" @click="editarPersonaRecoge(idx)" class="text-indigo-600 hover:text-indigo-900 font-black p-1 rounded hover:bg-indigo-50 transition" title="Editar persona autorizada">
                                                            <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                            </svg>
                                                        </button>
                                                        <button type="button" @click="eliminarPersonaRecoge(idx)" class="text-rose-600 hover:text-rose-900 font-black p-1 rounded hover:bg-rose-50 transition" title="Quitar persona autorizada">
                                                            <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </template>
                                                <template x-if="editandoPersonaRecoge.idx === idx">
                                                    <div class="inline-flex items-center justify-center gap-1">
                                                        <button type="button" @click="guardarEdicionPersonaRecoge()" class="text-emerald-600 hover:text-emerald-900 font-black p-1 rounded hover:bg-emerald-50 transition" title="Guardar cambios">
                                                            <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
                                                            </svg>
                                                        </button>
                                                        <button type="button" @click="cancelarEdicionPersonaRecoge()" class="text-gray-500 hover:text-gray-900 font-black p-1 rounded hover:bg-gray-100 transition" title="Cancelar edición">
                                                            <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="personasRecogen.length === 0">
                                        <tr>
                                            <td colspan="4" class="p-3 text-center text-gray-600 font-semibold italic bg-gray-50">
                                                No hay personas autorizadas registradas (opcional). Si desea agregar una, ingrese los datos arriba y presione "+ Añadir".
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 9. CONFORMIDAD FINAL Y CIERRE -->
            <div class="bg-black text-white rounded-2xl p-6 shadow-xl border-2 border-black {{ !empty($readOnly) ? 'solo-lectura-dark' : '' }}">
                <h3 class="text-sm font-black uppercase tracking-wider mb-4 flex items-center gap-2 border-b border-gray-700 pb-2">
                    <span class="w-6 h-6 rounded-lg bg-white text-black flex items-center justify-center text-xs font-black">8</span>
                    <span>Conformidad de Entrevista y Cierre</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="p-2 rounded-xl transition"
                         :class="{ 'campo-faltante-dark border': esCampoFaltante('conformidad') }"
                         :data-faltante="esCampoFaltante('conformidad') ? '1' : null">
                        <label class="block text-xs font-black uppercase tracking-wider mb-2 text-white">
                            RESULTADO DE CONFORMIDAD <span class="text-rose-400">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="marcarConformidad('CONFORME')"
                                    :title="puedeDarConformidad ? 'Marcar entrevista como CONFORME' : 'Bloqueado: debe completar todos los campos obligatorios antes de dar conformidad'"
                                    :class="conformidad === 'CONFORME' ? 'bg-emerald-500 text-black shadow-lg font-black border-2 border-white' : (puedeDarConformidad ? 'bg-gray-800 text-emerald-400 border-2 border-emerald-600 hover:bg-gray-700 font-black' : 'bg-gray-900 text-gray-500 border-2 border-gray-800 opacity-60 cursor-not-allowed font-bold')"
                                    class="py-3 px-3 rounded-xl text-xs border transition text-center uppercase">
                                CONFORME
                            </button>
                            <button type="button" @click="marcarConformidad('NO CONFORME')"
                                    :class="conformidad === 'NO CONFORME' ? 'bg-rose-500 text-white shadow-lg font-black border-2 border-white' : 'bg-gray-800 text-gray-300 border-2 border-gray-700 font-bold hover:bg-gray-700'"
                                    class="py-3 px-3 rounded-xl text-xs border transition text-center uppercase">
                                NO CONFORME
                            </button>
                        </div>
                        <template x-if="!puedeDarConformidad">
                            <p class="text-[11px] text-amber-400 font-semibold mt-2">
                                Para marcar CONFORME debe responder todos los campos obligatorios pendientes (<span x-text="camposFaltantesSinConformidadCount"></span> faltantes).
                            </p>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider mb-2 text-white">Fecha de Entrevista</label>
                        <input type="date" x-model="fechaEntrevista" @change="triggerAutosave()"
                               class="w-full text-xs rounded-xl border-gray-700 bg-gray-900 text-white font-bold focus:border-white focus:ring-white">
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider mb-2 text-white">Entrevistador a Cargo</label>
                        <div class="p-2.5 bg-gray-900 rounded-xl border border-gray-700 text-xs text-white font-bold">
                            <strong>{{ ($entrevista->id && $entrevista->docenteEntrevistador) ? $entrevista->docenteEntrevistador->name : Auth::user()->name }}</strong>
                        </div>
                    </div>

                    <div class="md:col-span-3">
                        <label class="block text-xs font-black uppercase tracking-wider mb-2 text-white">Observaciones Adicionales de la Entrevista</label>
                        <textarea x-model="observaciones" @input="triggerAutosave()" rows="2"
                                  placeholder="Notas o acuerdos particulares con la familia..."
                                  class="w-full text-xs rounded-xl border-gray-700 bg-gray-900 text-white font-semibold focus:border-white focus:ring-white"></textarea>
                    </div>
                </div>

                @if(empty($readOnly))
                <!-- BOTONES DE ACCIÓN FINAL -->
                <div class="mt-6 pt-4 border-t border-gray-800 flex flex-wrap items-center justify-between gap-4">
                    <span class="text-xs text-gray-400 font-medium">
                        * Recuerde que puede guardar el progreso en cualquier momento y cerrar la ficha cuando esté completa.
                    </span>

                    <div class="flex items-center gap-3">
                        <button type="button" @click="guardarProgresoManual()" :disabled="isSaving"
                                class="px-5 py-2.5 bg-gray-800 hover:bg-gray-700 border border-gray-600 text-white rounded-xl text-xs font-black transition shadow-sm">
                            Guardar Progreso
                        </button>

                        <button type="button" @click="registrarYCerrar()" :disabled="isSaving || isClosing"
                                :class="camposPendientesCount === 0 ? 'bg-white hover:bg-gray-100 text-black shadow-lg font-black border-2 border-white' : 'bg-gray-800 text-gray-500 cursor-not-allowed border border-gray-700'"
                                class="px-6 py-2.5 rounded-xl text-xs font-black transition flex items-center gap-2">
                            <span>Registrar y Cerrar Entrevista</span>
                        </button>
                    </div>
                </div>
                @endif
            </div>
        @if(!empty($readOnly)) </fieldset> @endif
        </form>

        <!-- MODAL PARA AÑADIR HERMANO MANUALMENTE -->
        <div x-show="showManualHermanoModal" x-cloak
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="modal-title" role="dialog" aria-modal="true"
             @keydown.escape.window="cerrarModalManualHermano()">
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:p-0">
                <!-- Fondo oscuro con desenfoque -->
                <div x-show="showManualHermanoModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="cerrarModalManualHermano()"
                     class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity"
                     aria-hidden="true"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Tarjeta Modal -->
                <div x-show="showManualHermanoModal"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border-2 border-black z-10">

                    <!-- Cabecera -->
                    <div class="px-6 py-4 bg-black text-white flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-white text-black flex items-center justify-center text-xs font-black">20</span>
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wider text-white">
                                    Registrar Hermano(a) en la IE
                                </h3>
                                <p class="text-[11px] text-gray-300 font-bold">
                                    Añadir registro familiar para asociar a los hermanos
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="cerrarModalManualHermano()"
                                class="text-gray-400 hover:text-white p-1 rounded-lg transition"
                                title="Cerrar ventana">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Mensaje de error si falla validación -->
                    <template x-if="nuevoHermano.error">
                        <div class="mx-6 mt-4 p-3 rounded-xl bg-rose-50 border-2 border-rose-300 text-rose-800 text-xs font-black flex items-center gap-2">
                            <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span x-text="nuevoHermano.error"></span>
                        </div>
                    </template>

                    <!-- Formulario -->
                    <div class="p-6 space-y-4">
                        <!-- NOMBRES Y APELLIDOS -->
                        <div>
                            <label class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                                Nombres y Apellidos del Hermano(a) <span class="text-rose-600 font-black">*</span>
                            </label>
                            <input type="text" id="manual-hermano-nombre"
                                   x-model="nuevoHermano.nombre"
                                   @keydown.enter.prevent="guardarHermanoManual()"
                                   placeholder="Ej.: LUCAS GABRIEL MENDOZA FLORES"
                                   class="w-full text-xs rounded-xl border-2 border-gray-400 focus:ring-black focus:border-black font-black text-black uppercase py-2.5 px-3">
                        </div>

                        <!-- GRADO / NIVEL -->
                        <div>
                            <label class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                                Grado o Nivel en que Estudia
                            </label>
                            <div class="space-y-2">
                                <input type="text"
                                       x-model="nuevoHermano.grado"
                                       @keydown.enter.prevent="guardarHermanoManual()"
                                       placeholder="Ej.: 3° Primaria / 1° Secundaria / Inicial 5 años"
                                       class="w-full text-xs rounded-xl border-2 border-gray-400 focus:ring-black focus:border-black font-bold text-black py-2.5 px-3">
                                
                                <!-- Atajos rápidos de grados -->
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    <span class="text-[10px] text-gray-500 font-bold self-center mr-1">Rápido:</span>
                                    <button type="button" @click="nuevoHermano.grado = 'Inicial 5 años'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">Inicial</button>
                                    <button type="button" @click="nuevoHermano.grado = '1° Primaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">1° Prim.</button>
                                    <button type="button" @click="nuevoHermano.grado = '2° Primaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">2° Prim.</button>
                                    <button type="button" @click="nuevoHermano.grado = '3° Primaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">3° Prim.</button>
                                    <button type="button" @click="nuevoHermano.grado = '4° Primaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">4° Prim.</button>
                                    <button type="button" @click="nuevoHermano.grado = '5° Primaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">5° Prim.</button>
                                    <button type="button" @click="nuevoHermano.grado = '6° Primaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">6° Prim.</button>
                                    <button type="button" @click="nuevoHermano.grado = '1° Secundaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">1° Sec.</button>
                                    <button type="button" @click="nuevoHermano.grado = '2° Secundaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">2° Sec.</button>
                                    <button type="button" @click="nuevoHermano.grado = '3° Secundaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">3° Sec.</button>
                                    <button type="button" @click="nuevoHermano.grado = '4° Secundaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">4° Sec.</button>
                                    <button type="button" @click="nuevoHermano.grado = '5° Secundaria'"
                                            class="text-[10px] px-2 py-0.5 bg-gray-100 hover:bg-black hover:text-white rounded-md font-bold text-black border border-gray-300 transition">5° Sec.</button>
                                </div>
                            </div>
                        </div>

                        <!-- DNI DEL HERMANO (OPCIONAL) -->
                        <div>
                            <label class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                                D.N.I. del Hermano(a) <span class="text-gray-600 font-bold lowercase">(opcional)</span>
                            </label>
                            <input type="text"
                                   x-model="nuevoHermano.dni"
                                   @keydown.enter.prevent="guardarHermanoManual()"
                                   maxlength="8"
                                   placeholder="8 dígitos numéricos"
                                   class="w-full text-xs rounded-xl border-2 border-gray-400 focus:ring-black focus:border-black font-mono font-bold text-black py-2.5 px-3">
                            <p class="text-[11px] text-gray-600 font-bold mt-1">
                                No puede ingresar el mismo DNI del estudiante que está siendo entrevistado.
                            </p>
                        </div>
                    </div>

                    <!-- Botones de Acción -->
                    <div class="bg-gray-100 px-6 py-4 flex items-center justify-end gap-3 border-t-2 border-gray-300">
                        <button type="button" @click="cerrarModalManualHermano()"
                                class="px-4 py-2.5 bg-white text-black border-2 border-gray-400 font-black rounded-xl text-xs hover:bg-gray-50 transition">
                            Cancelar
                        </button>
                        <button type="button" @click="guardarHermanoManual()"
                                class="px-5 py-2.5 bg-black text-white border-2 border-black font-black rounded-xl text-xs hover:bg-gray-800 transition flex items-center gap-1.5 shadow-md">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            <span>Añadir Hermano</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SWEETALERT2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- SCRIPT ALPINE DEL FORMULARIO -->
    <script>
    function entrevistaForm(config) {
        const normalizarEstudios = (val) => {
            if (!val) return '';
            const v = String(val).toLowerCase().trim();
            if (v.includes('sin estudio') || v.includes('ningun') || v.includes('analfabet')) return 'Sin estudios';
            if (v.includes('posgrado') || v.includes('postgrado') || v.includes('maestri') || v.includes('doctor')) return 'Posgrado';
            if (v.includes('primaria') && (v.includes('inc') || v.includes('incom'))) return 'Primaria incompleta';
            if (v.includes('primaria')) return 'Primaria completa';
            if (v.includes('secundaria') && (v.includes('inc') || v.includes('incom'))) return 'Secundaria incompleta';
            if (v.includes('secundaria')) return 'Secundaria completa';
            if (v.includes('tecnic') && (v.includes('inc') || v.includes('incom'))) return 'Técnico incompleto';
            if (v.includes('tecnic')) return 'Técnico completo';
            if ((v.includes('universita') || v.includes('superior')) && (v.includes('inc') || v.includes('incom'))) return 'Superior universitario incompleto';
            if (v.includes('universita') || v.includes('superior')) return 'Superior universitario completo';
            return val;
        };

        const normalizarRespuestasIniciales = (raw) => {
            const out = Object.assign({
                padre_estado: '',
                padre_razon_ausencia: '',
                madre_estado: '',
                madre_razon_ausencia: '',
                num_hermanos: '',
                vive_con: '',
                hermanos_en_ie: '',
                hermanos_en_ie_cantidad: '',
                hermanos_en_ie_nombres: '',
                acuerdo_comunion: '',
                parroquia: '',
                comunidad_zonal: '',
                sacramento_bautizo: '',
                sacramento_eucaristia: '',
                sacramento_confirmacion: '',
                eucaristia_importante: '',
                eucaristia_por_que: '',
                eucaristia_dia: '',
                padres_casados: '',
                estado_conyugal: '',
                enfermedad: '',
                conoce_diagnostico: '',
                diagnostico_cual: '',
                patria_potestad: '',
                persona_dispuesta: '',
                oblig_reuniones_aula: '',
                oblig_atencion_padres: '',
                oblig_escuela_padres: '',
                oblig_eucaristia: '',
                oblig_conservacion: '',
                oblig_actividades_ie: '',
                oblig_multa_apafa: '',
                norma_horario: '',
                norma_corte_cabello: '',
                norma_cabello_trenzado: '',
                norma_uniforme: '',
                norma_asistencia: '',
                compromiso_pago: '',
                autoriza_comunicacion: '',
                autoriza_fotos_videos: '',
                autoriza_actividades: '',
                autoriza_atencion_medica: '',
                autoriza_regresa_solo: '',
                recoge_nombre: '',
                recoge_dni: '',
                acuerdo_integracion_aulas: ''
            }, (raw && !Array.isArray(raw)) ? raw : {});

            const camposSiNo = [
                'hermanos_en_ie', 'acuerdo_comunion', 'sacramento_bautizo', 'sacramento_eucaristia',
                'sacramento_confirmacion', 'eucaristia_importante', 'padres_casados', 'enfermedad',
                'conoce_diagnostico', 'oblig_reuniones_aula', 'oblig_atencion_padres', 'oblig_escuela_padres',
                'oblig_eucaristia', 'oblig_conservacion', 'oblig_actividades_ie', 'oblig_multa_apafa',
                'norma_horario', 'norma_corte_cabello', 'norma_cabello_trenzado', 'norma_uniforme',
                'norma_asistencia', 'compromiso_pago', 'autoriza_comunicacion', 'autoriza_fotos_videos',
                'autoriza_actividades', 'autoriza_atencion_medica', 'autoriza_regresa_solo',
                'acuerdo_integracion_aulas'
            ];
            camposSiNo.forEach(k => {
                if (out[k] === null || out[k] === undefined) {
                    out[k] = '';
                    return;
                }
                const norm = String(out[k]).trim().toLowerCase();
                if (norm === 'si' || norm === 'sí') out[k] = 'Sí';
                else if (norm === 'no') out[k] = 'No';
                else if (norm === 'no aplica' || norm === 'n/a') out[k] = 'No aplica';
            });
            return out;
        };

        return {
            readOnly: Boolean(config.readOnly),
            init() {
                window.entrevistaFormAnoLectivo = this.anoLectivo;
                window.obtenerEntrevistaReturnUrl = () => this.obtenerUrlRetorno();
                this.$watch('anoLectivo', val => { window.entrevistaFormAnoLectivo = val; });

                if (this.readOnly) {
                    return;
                }

                ['padreDni', 'padreNombres', 'padreTelefono', 'padreOcupacion', 'padreGradoEstudios', 'padreDomicilio'].forEach(campo => {
                    this.$watch(campo, () => {
                        if (this.apoderadoRol === 'PADRE') {
                            this.sincronizarDatosApoderado();
                        }
                    });
                });

                ['madreDni', 'madreNombres', 'madreTelefono', 'madreOcupacion', 'madreGradoEstudios', 'madreDomicilio'].forEach(campo => {
                    this.$watch(campo, () => {
                        if (this.apoderadoRol === 'MADRE') {
                            this.sincronizarDatosApoderado();
                        }
                    });
                });
            },
            entrevistaId: config.entrevistaId,
            anoLectivo: config.anoLectivo,
            nivel: config.nivel,
            estadoEntrevistaActual: '{{ $entrevista->estado_entrevista ?? 'en_progreso' }}',
            backUrl: config.backUrl,
            mostrarErroresFaltantes: false,
            gradoPostula: config.gradoPostula,
            estudianteDni: config.estudianteDni,
            estudianteNombres: config.estudianteNombres,
            estudianteApellidoPaterno: config.estudianteApellidoPaterno,
            estudianteApellidoMaterno: config.estudianteApellidoMaterno,
            estudianteSexo: config.estudianteSexo,
            estudianteFechaNacimiento: config.estudianteFechaNacimiento,
            colegioProcedencia: config.colegioProcedencia,

            padreDni: config.padreDni,
            padreNombres: config.padreNombres,
            padreTelefono: config.padreTelefono,
            padreOcupacion: config.padreOcupacion,
            padreGradoEstudios: normalizarEstudios(config.padreGradoEstudios),
            padreDomicilio: config.padreDomicilio,

            madreDni: config.madreDni,
            madreNombres: config.madreNombres,
            madreTelefono: config.madreTelefono,
            madreOcupacion: config.madreOcupacion,
            madreGradoEstudios: normalizarEstudios(config.madreGradoEstudios),
            madreDomicilio: config.madreDomicilio,

            apoderadoDni: config.apoderadoDni,
            apoderadoNombres: config.apoderadoNombres,
            apoderadoTelefono: config.apoderadoTelefono,
            apoderadoOcupacion: config.apoderadoOcupacion,
            apoderadoGradoEstudios: normalizarEstudios(config.apoderadoGradoEstudios),
            apoderadoDomicilio: config.apoderadoDomicilio,
            apoderadoParentesco: config.apoderadoParentesco,
            apoderadoRol: '',

            respuestas: normalizarRespuestasIniciales(config.respuestas),

            hermanosDatos: config.hermanosDatos || [],
            conformidad: config.conformidad || '',
            fechaEntrevista: config.fechaEntrevista,
            observaciones: config.observaciones,

            // Opciones Pregunta 19 (Con quién vive) - SIN EMOJIS
            opcionesConvivencia: [
                { id: 'Papá', label: 'Papá' },
                { id: 'Mamá', label: 'Mamá' },
                { id: 'Hermanos', label: 'Hermanos' },
                { id: 'Abuelos', label: 'Abuelos' },
                { id: 'Tíos', label: 'Tíos' },
                { id: 'Primos', label: 'Primos' },
                { id: 'Padrastro', label: 'Padrastro' },
                { id: 'Madrastra', label: 'Madrastra' },
                { id: 'Tutor legal', label: 'Tutor legal' },
                { id: 'Otro', label: 'Otro(s)' }
            ],
            viveConSelected: [],
            viveConOtro: '',

            // Opciones Pregunta 27.3 (Días Eucaristía) - SIN EMOJIS
            opcionesEucaristiaDias: ['Sábados', 'Domingos', 'Días de semana', 'Misas especiales', 'No participa', 'Otro'],
            eucaristiaDiasSelected: [],
            eucaristiaDiaOtro: '',

            // Búsqueda estudiante existente y verificación de grado
            searchEstudianteQuery: '',
            searchEstudianteResults: [],
            estudianteCargadoMensaje: '',
            usuarioSeleccionoGrado: Boolean(config.entrevistaId),
            usuarioSeleccionoAno: Boolean(config.entrevistaId),
            estudianteOrigenInfo: null,
            dniLookupTimer: null,
            ultimoDniConsultado: '',

            // Búsqueda hermano
            searchHermanoQuery: '',
            searchHermanoResults: [],

            // Modal para añadir hermano manualmente
            showManualHermanoModal: false,
            nuevoHermano: {
                dni: '',
                nombre: '',
                grado: '',
                error: ''
            },

            // Personas que recogen al estudiante (cuando autoriza_regresa_solo === 'No')
            personasRecogen: [],
            nuevaPersonaRecoge: {
                nombre: '',
                parentesco: '',
                dni: ''
            },
            editandoPersonaRecoge: {
                idx: null,
                nombre: '',
                parentesco: '',
                dni: ''
            },

            // Estados de guardado y respaldo offline/local
            isSaving: false,
            isClosing: false,
            isOffline: typeof navigator !== 'undefined' ? !navigator.onLine : false,
            hasUnsyncedLocalDraft: false,
            lastSaved: null,
            pendingAutosave: false,
            autosaveError: null,
            saveSeq: 0,
            localCacheTimer: null,
            syncRetryTimer: null,
            tabToken: null,
            debounceTimer: null,

            obtenerUrlRetorno() {
                const back = config.backUrl || config.backUrlBase || '';
                const base = config.backUrlBase || (back ? back.split('?')[0] : '');
                if (back && (Number(this.anoLectivo) === Number(config.initialAnoLectivo) || back.includes('ano_postula=todos'))) {
                    return back;
                }
                return `${base}?ano_postula=${this.anoLectivo}`;
            },

            obtenerTabToken() {
                if (this.tabToken) return this.tabToken;
                const ssKey = `sge_entrevista_tab_token_${config.userId || 0}`;
                try {
                    let token = window.sessionStorage ? window.sessionStorage.getItem(ssKey) : null;
                    if (!token) {
                        token = (window.crypto && window.crypto.randomUUID)
                            ? window.crypto.randomUUID()
                            : ('tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10));
                        if (window.sessionStorage) window.sessionStorage.setItem(ssKey, token);
                    }
                    this.tabToken = token;
                    return token;
                } catch (_) {
                    this.tabToken = 'tab-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
                    return this.tabToken;
                }
            },

            limpiarTabToken() {
                try {
                    const ssKey = `sge_entrevista_tab_token_${config.userId || 0}`;
                    if (window.sessionStorage) window.sessionStorage.removeItem(ssKey);
                } catch (_) {}
                this.tabToken = null;
            },

            obtenerClaveCacheLocal(overrideId = null) {
                const uid = config.userId || 0;
                const id = overrideId !== null ? overrideId : this.entrevistaId;
                if (id) {
                    return `sge_entrevista_draft_u${uid}_id_${id}`;
                }
                return `sge_entrevista_draft_u${uid}_tab_${this.obtenerTabToken()}`;
            },

            construirSnapshotLocal() {
                return {
                    anoLectivo: this.anoLectivo,
                    nivel: this.nivel,
                    gradoPostula: this.gradoPostula,
                    estudianteDni: this.estudianteDni,
                    estudianteNombres: this.estudianteNombres,
                    estudianteApellidoPaterno: this.estudianteApellidoPaterno,
                    estudianteApellidoMaterno: this.estudianteApellidoMaterno,
                    estudianteSexo: this.estudianteSexo,
                    estudianteFechaNacimiento: this.estudianteFechaNacimiento,
                    colegioProcedencia: this.colegioProcedencia,
                    padreDni: this.padreDni,
                    padreNombres: this.padreNombres,
                    padreTelefono: this.padreTelefono,
                    padreOcupacion: this.padreOcupacion,
                    padreGradoEstudios: this.padreGradoEstudios,
                    padreDomicilio: this.padreDomicilio,
                    madreDni: this.madreDni,
                    madreNombres: this.madreNombres,
                    madreTelefono: this.madreTelefono,
                    madreOcupacion: this.madreOcupacion,
                    madreGradoEstudios: this.madreGradoEstudios,
                    madreDomicilio: this.madreDomicilio,
                    apoderadoDni: this.apoderadoDni,
                    apoderadoNombres: this.apoderadoNombres,
                    apoderadoTelefono: this.apoderadoTelefono,
                    apoderadoOcupacion: this.apoderadoOcupacion,
                    apoderadoGradoEstudios: this.apoderadoGradoEstudios,
                    apoderadoDomicilio: this.apoderadoDomicilio,
                    apoderadoParentesco: this.apoderadoParentesco,
                    apoderadoRol: this.apoderadoRol,
                    respuestas: JSON.parse(JSON.stringify(this.respuestas || {})),
                    hermanosDatos: JSON.parse(JSON.stringify(this.hermanosDatos || [])),
                    personasRecogen: JSON.parse(JSON.stringify(this.personasRecogen || [])),
                    conformidad: this.conformidad,
                    fechaEntrevista: this.fechaEntrevista,
                    observaciones: this.observaciones,
                };
            },

            guardarEnCacheLocal(sincronizado = false) {
                if (!this.puedeAutoguardar()) return;
                try {
                    const key = this.obtenerClaveCacheLocal();
                    const data = {
                        v: 1,
                        entrevistaId: this.entrevistaId,
                        userId: config.userId || 0,
                        localUpdatedAt: Date.now(),
                        synced: Boolean(sincronizado),
                        lastServerSavedAt: this.lastSaved,
                        saveSeq: this.saveSeq,
                        snapshot: this.construirSnapshotLocal(),
                    };
                    window.localStorage.setItem(key, JSON.stringify(data));
                } catch (e) {
                    console.warn('No se pudo escribir respaldo en navegador:', e);
                }
            },

            promoverCacheLocalAlId(nuevoId, viejoClaveTab = null) {
                if (!nuevoId) return;
                this.entrevistaId = nuevoId;
                try {
                    if (viejoClaveTab && viejoClaveTab !== this.obtenerClaveCacheLocal(nuevoId)) {
                        window.localStorage.removeItem(viejoClaveTab);
                    }
                } catch (_) {}
                this.limpiarTabToken();
                if (config.editUrlTemplate && config.editUrlTemplate.includes('__ID__') && !window.location.pathname.includes('/editar')) {
                    try {
                        const newUrl = config.editUrlTemplate.replace('__ID__', nuevoId);
                        window.history.replaceState(null, '', newUrl);
                    } catch (_) {}
                }
            },

            eliminarCacheLocal() {
                try {
                    window.localStorage.removeItem(this.obtenerClaveCacheLocal());
                    if (this.tabToken) {
                        window.localStorage.removeItem(`sge_entrevista_draft_u${config.userId || 0}_tab_${this.tabToken}`);
                    }
                } catch (_) {}
                this.hasUnsyncedLocalDraft = false;
            },

            restaurarDesdeCacheLocal() {
                try {
                    const key = this.obtenerClaveCacheLocal();
                    const raw = window.localStorage.getItem(key);
                    if (!raw) return false;
                    const parsed = JSON.parse(raw);
                    if (!parsed || !parsed.snapshot) return false;

                    // Expiración suave tras 48h para evitar datos obsoletos antiguos
                    if (parsed.localUpdatedAt && (Date.now() - parsed.localUpdatedAt > 48 * 3600 * 1000)) {
                        window.localStorage.removeItem(key);
                        return false;
                    }

                    // Solo restaurar automáticamente si quedó pendiente de sincronizar, es más reciente que el servidor y contiene datos del estudiante
                    if (parsed.synced === true) return false;
                    if (config.entrevistaId && config.serverUpdatedAt && parsed.localUpdatedAt && parsed.localUpdatedAt + 5000 < config.serverUpdatedAt) {
                        window.localStorage.removeItem(key);
                        return false;
                    }

                    const s = parsed.snapshot;
                    const snapDni = String(s.estudianteDni || '').replace(/\D/g, '');
                    const snapNom = String(s.estudianteNombres || '').trim();
                    const snapApe = String(s.estudianteApellidoPaterno || '').trim();
                    if (!this.entrevistaId && snapDni.length < 8 && (snapNom.length < 2 || snapApe.length < 2)) {
                        window.localStorage.removeItem(key);
                        return false;
                    }
                    const camposDirectos = [
                        'anoLectivo', 'nivel', 'gradoPostula', 'estudianteDni', 'estudianteNombres',
                        'estudianteApellidoPaterno', 'estudianteApellidoMaterno', 'estudianteSexo',
                        'estudianteFechaNacimiento', 'colegioProcedencia',
                        'padreDni', 'padreNombres', 'padreTelefono', 'padreOcupacion', 'padreGradoEstudios', 'padreDomicilio',
                        'madreDni', 'madreNombres', 'madreTelefono', 'madreOcupacion', 'madreGradoEstudios', 'madreDomicilio',
                        'apoderadoDni', 'apoderadoNombres', 'apoderadoTelefono', 'apoderadoOcupacion', 'apoderadoGradoEstudios', 'apoderadoDomicilio', 'apoderadoParentesco',
                        'apoderadoRol', 'conformidad', 'fechaEntrevista', 'observaciones'
                    ];
                    camposDirectos.forEach(c => {
                        if (s[c] !== undefined && s[c] !== null && !(String(s[c]).trim() === '' && String(this[c] || '').trim() !== '')) {
                            this[c] = s[c];
                        }
                    });
                    if (s.respuestas && typeof s.respuestas === 'object') {
                        Object.entries(s.respuestas).forEach(([k, v]) => {
                            if (v !== undefined && v !== null && !(String(v).trim() === '' && String(this.respuestas[k] || '').trim() !== '')) {
                                this.respuestas[k] = v;
                            }
                        });
                    }
                    if (Array.isArray(s.hermanosDatos)) {
                        this.hermanosDatos = s.hermanosDatos;
                    }
                    if (Array.isArray(s.personasRecogen)) {
                        this.personasRecogen = s.personasRecogen;
                    }

                    this.hasUnsyncedLocalDraft = true;
                    this.pendingAutosave = true;
                    return true;
                } catch (e) {
                    console.warn('No se pudo restaurar respaldo local:', e);
                    return false;
                }
            },

            sincronizarEstadoDerivadoInicial() {
                this.viveConSelected = [];
                this.viveConOtro = '';
                this.eucaristiaDiasSelected = [];
                this.eucaristiaDiaOtro = '';

                // Parsear vive_con inicial si existe (compatible con listas del Excel)
                if (this.respuestas.vive_con) {
                    const partes = String(this.respuestas.vive_con).split(/\s*(?:,|\by\b)\s*/i).map(s => s.trim()).filter(Boolean);
                    partes.forEach(p => {
                        const low = p.toLowerCase();
                        if (low === 'papá y mamá' || low === 'papa y mama') {
                            if (!this.viveConSelected.includes('Papá')) this.viveConSelected.push('Papá');
                            if (!this.viveConSelected.includes('Mamá')) this.viveConSelected.push('Mamá');
                        } else if (low === 'solo mamá' || low === 'solo mama') {
                            if (!this.viveConSelected.includes('Mamá')) this.viveConSelected.push('Mamá');
                        } else if (low === 'solo papá' || low === 'solo papa') {
                            if (!this.viveConSelected.includes('Papá')) this.viveConSelected.push('Papá');
                        } else {
                            const existe = this.opcionesConvivencia.find(o => o.id.toLowerCase() === low || o.label.toLowerCase() === low);
                            if (existe) {
                                if (!this.viveConSelected.includes(existe.id)) this.viveConSelected.push(existe.id);
                            } else if (p) {
                                if (!this.viveConSelected.includes('Otro')) this.viveConSelected.push('Otro');
                                this.viveConOtro = p;
                            }
                        }
                    });
                }

                // Parsear eucaristia_dia inicial si existe (compatible con listas del Excel)
                if (this.respuestas.eucaristia_dia) {
                    const dias = this.respuestas.eucaristia_dia.split(',').map(s => s.trim());
                    dias.forEach(d => {
                        const low = d.toLowerCase();
                        if (low === 'sábado' || low === 'sabado' || low === 'sábados' || low === 'sabados') {
                            if (!this.eucaristiaDiasSelected.includes('Sábados')) this.eucaristiaDiasSelected.push('Sábados');
                        } else if (low === 'domingo' || low === 'domingos') {
                            if (!this.eucaristiaDiasSelected.includes('Domingos')) this.eucaristiaDiasSelected.push('Domingos');
                        } else if (low.includes('sábado y domingo') || low.includes('sabado y domingo')) {
                            if (!this.eucaristiaDiasSelected.includes('Sábados')) this.eucaristiaDiasSelected.push('Sábados');
                            if (!this.eucaristiaDiasSelected.includes('Domingos')) this.eucaristiaDiasSelected.push('Domingos');
                        } else if (this.opcionesEucaristiaDias.includes(d)) {
                            if (!this.eucaristiaDiasSelected.includes(d)) this.eucaristiaDiasSelected.push(d);
                        } else if (d) {
                            if (!this.eucaristiaDiasSelected.includes('Otro')) this.eucaristiaDiasSelected.push('Otro');
                            this.eucaristiaDiaOtro = d;
                        }
                    });
                }

                // Inicializar hermanos importados desde Excel si hermanosDatos vino vacío
                if ((!this.hermanosDatos || this.hermanosDatos.length === 0)
                    && this.respuestas.hermanos_en_ie_nombres
                    && String(this.respuestas.hermanos_en_ie_nombres).trim() !== ''
                    && String(this.respuestas.hermanos_en_ie_nombres).trim().toLowerCase() !== 'no aplica') {
                    this.hermanosDatos = String(this.respuestas.hermanos_en_ie_nombres)
                        .split(';')
                        .map(s => s.trim())
                        .filter(Boolean)
                        .map(nom => ({ id: null, dni: '', nombre: nom.toUpperCase(), grado: '' }));
                }

                // Inicializar personas autorizadas a recoger al estudiante
                if (Array.isArray(this.respuestas.personas_recogen) && this.respuestas.personas_recogen.length > 0) {
                    this.personasRecogen = JSON.parse(JSON.stringify(this.respuestas.personas_recogen));
                } else if (this.respuestas.recoge_nombre && this.respuestas.recoge_nombre.trim()) {
                    const nombres = this.respuestas.recoge_nombre.split(';').map(s => s.trim()).filter(Boolean);
                    const dnis = (this.respuestas.recoge_dni || '').split(';').map(s => s.trim());
                    this.personasRecogen = nombres.map((nom, i) => ({
                        nombre: nom,
                        parentesco: 'FAMILIAR',
                        dni: dnis[i] || ''
                    }));
                }

                // Ajustar regla de corte según sexo inicial
                if (this.estudianteSexo) {
                    this.setSexo(this.estudianteSexo, false);
                }

                // Detectar si el apoderado guardado corresponde al padre o a la madre
                this.detectarApoderadoRolInicial();
            },

            initForm() {
                if (this.readOnly) {
                    this.sincronizarEstadoDerivadoInicial();
                    return;
                }
                const restaurado = this.restaurarDesdeCacheLocal();
                this.sincronizarEstadoDerivadoInicial();

                if (Array.isArray(config.hermanosInversos) && config.hermanosInversos.length > 0 && this.hermanosDatos.length === 0 && this.respuestas.hermanos_en_ie !== 'No') {
                    const vinculados = this.vincularHermanosRelacionados(config.hermanosInversos);
                    if (vinculados > 0) {
                        this.triggerAutosave();
                    }
                }

                if ((this.estudianteDni || '').replace(/\D/g, '').length === 8) {
                    this.consultarContextoPorDni(this.estudianteDni, false);
                }

                window.addEventListener('online', () => {
                    this.isOffline = false;
                    if (!this.isClosing && (this.hasUnsyncedLocalDraft || this.pendingAutosave)) {
                        this.guardarProgresoAutomatico();
                    }
                });

                window.addEventListener('offline', () => {
                    this.isOffline = true;
                    this.guardarEnCacheLocal(false);
                });

                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'visible' && navigator.onLine && !this.isClosing) {
                        if (this.hasUnsyncedLocalDraft || this.pendingAutosave) {
                            this.guardarProgresoAutomatico();
                        }
                    }
                });

                window.addEventListener('beforeunload', (e) => {
                    if (!this.isClosing && (this.isSaving || this.pendingAutosave || this.hasUnsyncedLocalDraft)) {
                        this.guardarEnCacheLocal(false);
                        e.preventDefault();
                        e.returnValue = '';
                    }
                });

                // Reintento automático en segundo plano mientras existan cambios sin sincronizar
                this.syncRetryTimer = setInterval(() => {
                    if (!this.isClosing && !this.isSaving && navigator.onLine && (this.pendingAutosave || this.hasUnsyncedLocalDraft)) {
                        this.guardarProgresoAutomatico();
                    }
                }, 8000);

                if (restaurado) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'info',
                            title: 'Respaldo local recuperado. Sincronizando con el servidor...',
                            showConfirmButton: false,
                            timer: 4000,
                            timerProgressBar: true
                        });
                    }
                    setTimeout(() => {
                        if (navigator.onLine && !this.isClosing) {
                            this.guardarProgresoAutomatico();
                        }
                    }, 500);
                }
            },

            detectarApoderadoRolInicial() {
                const parentescoNorm = (this.apoderadoParentesco || '').trim().toUpperCase();
                const apoDni = (this.apoderadoDni || '').trim();
                const apoNom = (this.apoderadoNombres || '').trim().toUpperCase();
                const padreNom = (this.padreNombres || '').trim().toUpperCase();
                const madreNom = (this.madreNombres || '').trim().toUpperCase();

                if (parentescoNorm === 'PADRE' || parentescoNorm === 'PAPÁ' || parentescoNorm === 'PAPA') {
                    this.apoderadoRol = (!apoNom || !padreNom || apoNom === padreNom) ? 'PADRE' : '';
                } else if (parentescoNorm === 'MADRE' || parentescoNorm === 'MAMÁ' || parentescoNorm === 'MAMA') {
                    this.apoderadoRol = (!apoNom || !madreNom || apoNom === madreNom) ? 'MADRE' : '';
                } else if ((!parentescoNorm || parentescoNorm === 'APODERADO') && (apoDni || apoNom)) {
                    if ((apoDni && apoDni === (this.padreDni || '').trim()) || (apoNom && apoNom === padreNom)) {
                        this.apoderadoRol = 'PADRE';
                    } else if ((apoDni && apoDni === (this.madreDni || '').trim()) || (apoNom && apoNom === madreNom)) {
                        this.apoderadoRol = 'MADRE';
                    } else {
                        this.apoderadoRol = '';
                    }
                } else {
                    this.apoderadoRol = '';
                }
            },

            toggleApoderado(rol, checked) {
                if (checked) {
                    this.apoderadoRol = rol;
                    this.sincronizarDatosApoderado();
                } else if (this.apoderadoRol === rol) {
                    this.apoderadoRol = '';
                    this.apoderadoParentesco = '';
                    this.apoderadoDni = '';
                    this.apoderadoNombres = '';
                    this.apoderadoTelefono = '';
                    this.apoderadoOcupacion = '';
                    this.apoderadoGradoEstudios = '';
                    this.apoderadoDomicilio = '';
                }
                this.triggerAutosave();
            },

            sincronizarDatosApoderado() {
                if (this.apoderadoRol === 'PADRE') {
                    this.apoderadoParentesco = 'PADRE';
                    this.apoderadoDni = this.padreDni || '';
                    this.apoderadoNombres = this.padreNombres || '';
                    this.apoderadoTelefono = this.padreTelefono || '';
                    this.apoderadoOcupacion = this.padreOcupacion || '';
                    this.apoderadoGradoEstudios = this.padreGradoEstudios || '';
                    this.apoderadoDomicilio = this.padreDomicilio || '';
                } else if (this.apoderadoRol === 'MADRE') {
                    this.apoderadoParentesco = 'MADRE';
                    this.apoderadoDni = this.madreDni || '';
                    this.apoderadoNombres = this.madreNombres || '';
                    this.apoderadoTelefono = this.madreTelefono || '';
                    this.apoderadoOcupacion = this.madreOcupacion || '';
                    this.apoderadoGradoEstudios = this.madreGradoEstudios || '';
                    this.apoderadoDomicilio = this.madreDomicilio || '';
                }
            },

            setAutorizaRegresaSolo(val) {
                if (this.readOnly) return;
                this.respuestas.autoriza_regresa_solo = val;
                this.sincronizarPersonasRecogen();
                this.triggerAutosave();
            },

            anadirPersonaRecoge() {
                const nombre = (this.nuevaPersonaRecoge.nombre || '').trim();
                const parentesco = (this.nuevaPersonaRecoge.parentesco || '').trim();
                const dni = (this.nuevaPersonaRecoge.dni || '').trim();

                if (!nombre) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Campo Requerido',
                        text: 'Debe ingresar los nombres y apellidos de la persona autorizada.',
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    });
                    return;
                }

                this.personasRecogen.push({
                    nombre: nombre.toUpperCase(),
                    parentesco: parentesco ? parentesco.toUpperCase() : 'FAMILIAR',
                    dni: dni
                });

                this.nuevaPersonaRecoge = { nombre: '', parentesco: '', dni: '' };
                this.sincronizarPersonasRecogen();
                this.triggerAutosave();
            },

            editarPersonaRecoge(index) {
                const persona = this.personasRecogen[index];
                if (!persona) return;
                this.editandoPersonaRecoge = {
                    idx: index,
                    nombre: persona.nombre || '',
                    parentesco: persona.parentesco || '',
                    dni: persona.dni || ''
                };
            },

            guardarEdicionPersonaRecoge() {
                const idx = this.editandoPersonaRecoge.idx;
                if (idx === null || !this.personasRecogen[idx]) return;

                const nombre = (this.editandoPersonaRecoge.nombre || '').trim();
                const parentesco = (this.editandoPersonaRecoge.parentesco || '').trim();
                const dni = (this.editandoPersonaRecoge.dni || '').trim();

                if (!nombre) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Campo Requerido',
                        text: 'Debe ingresar los nombres y apellidos de la persona autorizada.',
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    });
                    return;
                }

                this.personasRecogen.splice(idx, 1, {
                    nombre: nombre.toUpperCase(),
                    parentesco: parentesco ? parentesco.toUpperCase() : 'FAMILIAR',
                    dni: dni
                });
                this.cancelarEdicionPersonaRecoge();
                this.sincronizarPersonasRecogen();
                this.triggerAutosave();
            },

            cancelarEdicionPersonaRecoge() {
                this.editandoPersonaRecoge = { idx: null, nombre: '', parentesco: '', dni: '' };
            },

            eliminarPersonaRecoge(index) {
                if (this.editandoPersonaRecoge.idx === index) {
                    this.cancelarEdicionPersonaRecoge();
                } else if (this.editandoPersonaRecoge.idx !== null && this.editandoPersonaRecoge.idx > index) {
                    this.editandoPersonaRecoge.idx--;
                }
                this.personasRecogen.splice(index, 1);
                this.sincronizarPersonasRecogen();
                this.triggerAutosave();
            },

            sincronizarPersonasRecogen() {
                this.respuestas.personas_recogen = this.personasRecogen;
                if (this.personasRecogen.length > 0) {
                    this.respuestas.recoge_nombre = this.personasRecogen
                        .map(p => p.nombre + (p.parentesco ? ` (${p.parentesco})` : ''))
                        .join(' ; ');
                    this.respuestas.recoge_dni = this.personasRecogen
                        .map(p => p.dni)
                        .filter(Boolean)
                        .join(' ; ');
                } else if (this.respuestas.autoriza_regresa_solo === 'Sí') {
                    this.respuestas.recoge_nombre = '';
                    this.respuestas.recoge_dni = '';
                }
            },

            cambiarNivel(nuevoNivel) {
                if (this.readOnly) return;
                this.nivel = nuevoNivel;
                if (nuevoNivel === 'secundaria' && !this.gradoPostula.toLowerCase().includes('secundaria')) {
                    this.gradoPostula = config.defaultGradoSecundaria || '1ro Secundaria';
                } else if (nuevoNivel === 'primaria' && !this.gradoPostula.toLowerCase().includes('primaria')) {
                    this.gradoPostula = config.defaultGradoPrimaria || '1ro Primaria';
                }
                this.triggerAutosave();
            },

            setSexo(sexo, autosave = true) {
                if (this.readOnly && autosave) return;
                this.estudianteSexo = sexo;
                if (sexo === 'M') {
                    if (this.respuestas.norma_corte_cabello === 'No aplica') {
                        this.respuestas.norma_corte_cabello = '';
                    }
                    this.respuestas.norma_cabello_trenzado = 'No aplica';
                } else if (sexo === 'F') {
                    if (this.respuestas.norma_cabello_trenzado === 'No aplica') {
                        this.respuestas.norma_cabello_trenzado = '';
                    }
                    this.respuestas.norma_corte_cabello = 'No aplica';
                }
                if (autosave) this.triggerAutosave();
            },

            setTieneHermanos(val) {
                if (this.readOnly) return;
                this.respuestas.hermanos_en_ie = val;
                if (val === 'No') {
                    this.hermanosDatos = [];
                }
                this.triggerAutosave();
            },

            actualizarViveCon() {
                const seleccionados = this.viveConSelected.filter(id => id !== 'Otro');
                if (this.viveConSelected.includes('Otro') && this.viveConOtro.trim()) {
                    seleccionados.push(this.viveConOtro.trim());
                }
                this.respuestas.vive_con = seleccionados.join(', ');
                this.triggerAutosave();
            },

            actualizarEucaristiaDia() {
                const dias = this.eucaristiaDiasSelected.filter(d => d !== 'Otro');
                if (this.eucaristiaDiasSelected.includes('Otro') && this.eucaristiaDiaOtro.trim()) {
                    dias.push(this.eucaristiaDiaOtro.trim());
                }
                this.respuestas.eucaristia_dia = dias.join(', ');
                this.triggerAutosave();
            },

            async buscarEstudianteExistente() {
                const q = this.searchEstudianteQuery.trim();
                if (q.length < 2) {
                    this.searchEstudianteResults = [];
                    return;
                }
                try {
                    const res = await fetch(`${config.buscarEstudiantesUrl}?q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    this.searchEstudianteResults = data;
                } catch (e) {
                    console.error('Error buscando estudiante:', e);
                }
            },

            normalizarClaveGradoLocal(grado, nivel = '') {
                const g = String(grado || '').toLowerCase();
                const match = g.match(/([1-6])/);
                if (!match) return g.trim();
                const niv = (g.includes('sec') || String(nivel || '').toLowerCase() === 'secundaria') ? 'secundaria' : 'primaria';
                return `${match[1]}|${niv}`;
            },

            get verificacionGradoContinuidad() {
                const info = this.estudianteOrigenInfo;
                if (!info || !info.gradoActual) {
                    return null;
                }

                const anoBase = Number(config.anoActual || {{ (int) $anoActual }});
                const esContinuidad = Number(this.anoLectivo) > anoBase;

                let gradoEsperado = info.gradoActual;
                let nivelEsperado = info.nivelActual || this.nivel;

                if (esContinuidad) {
                    gradoEsperado = info.gradoSiguiente || info.gradoActual;
                    nivelEsperado = info.nivelSiguiente || nivelEsperado;
                } else if (info.ultimoAno && Number(info.ultimoAno) < Number(this.anoLectivo)) {
                    gradoEsperado = info.gradoSiguiente || info.gradoActual;
                    nivelEsperado = info.nivelSiguiente || nivelEsperado;
                }

                const claveActual = this.normalizarClaveGradoLocal(this.gradoPostula, this.nivel);
                const claveEsperada = this.normalizarClaveGradoLocal(gradoEsperado, nivelEsperado);
                const modoTexto = esContinuidad ? `Continuidad (${this.anoLectivo})` : `Año actual (${this.anoLectivo})`;

                if (claveActual === claveEsperada) {
                    return {
                        coincide: true,
                        gradoSugerido: gradoEsperado,
                        nivelSugerido: nivelEsperado,
                        mensaje: `Grado verificado (${modoTexto}): cursa ${info.gradoActualLabel || info.gradoActual} y corresponde pasar a ${gradoEsperado}.`
                    };
                }

                return {
                    coincide: false,
                    gradoSugerido: gradoEsperado,
                    nivelSugerido: nivelEsperado,
                    mensaje: `Verificación (no bloqueante): el estudiante registra ${info.gradoActualLabel || info.gradoActual}; según ${modoTexto} corresponde ${gradoEsperado}, pero arriba está seleccionado ${this.gradoPostula}.`
                };
            },

            aplicarGradoSugerido() {
                const v = this.verificacionGradoContinuidad;
                if (!v || !v.gradoSugerido) return;
                if (v.nivelSugerido && v.nivelSugerido !== this.nivel) {
                    this.nivel = v.nivelSugerido;
                }
                this.gradoPostula = v.gradoSugerido;
                this.usuarioSeleccionoGrado = true;
                this.triggerAutosave();
            },

            alCambiarEstadoProgenitor(tipo) {
                if (tipo === 'padre' && this.respuestas.padre_estado !== 'Ausente') {
                    this.respuestas.padre_razon_ausencia = '';
                }
                if (tipo === 'madre' && this.respuestas.madre_estado !== 'Ausente') {
                    this.respuestas.madre_razon_ausencia = '';
                }
            },

            alCambiarRazonAusencia(tipo) {
                const razon = tipo === 'padre'
                    ? this.respuestas.padre_razon_ausencia
                    : this.respuestas.madre_razon_ausencia;
                if (razon === 'Fallecido') {
                    this.respuestas.estado_conyugal = 'Viudo(a)';
                }
            },

            vincularHermanosRelacionados(lista) {
                if (!Array.isArray(lista) || lista.length === 0) return 0;
                const dniActual = (this.estudianteDni || '').replace(/\D/g, '');
                let agregados = 0;

                lista.forEach(h => {
                    const hDni = (h.dni || '').replace(/\D/g, '');
                    const hNombre = String(h.nombre || '').trim().toUpperCase();
                    if (!hNombre) return;
                    if (dniActual && hDni && hDni === dniActual) return;

                    const yaExiste = this.hermanosDatos.some(x => {
                        const xDni = (x.dni || '').replace(/\D/g, '');
                        const xNom = String(x.nombre || '').trim().toUpperCase();
                        return (hDni && xDni && xDni === hDni) || (xNom && xNom === hNombre);
                    });

                    if (!yaExiste) {
                        this.hermanosDatos.push({
                            id: h.id || null,
                            dni: h.dni || '',
                            nombre: hNombre,
                            grado: h.grado || ''
                        });
                        agregados++;
                    }
                });

                if (agregados > 0) {
                    this.respuestas.hermanos_en_ie = 'Sí';
                }
                return agregados;
            },

            alCambiarDniEstudiante() {
                clearTimeout(this.dniLookupTimer);
                const dni = (this.estudianteDni || '').replace(/\D/g, '');
                if (dni.length !== 8 || dni === this.ultimoDniConsultado) return;
                this.dniLookupTimer = setTimeout(() => {
                    this.consultarContextoPorDni(dni, true);
                }, 350);
            },

            async consultarContextoPorDni(dni, autoguardarSiVincula = true) {
                const limpio = String(dni || '').replace(/\D/g, '');
                if (limpio.length !== 8) return;
                this.ultimoDniConsultado = limpio;
                try {
                    const url = `${config.buscarEstudiantesUrl}?dni_ficha=${encodeURIComponent(limpio)}&excluir_id=${encodeURIComponent(this.entrevistaId || '')}`;
                    const res = await fetch(url);
                    if (!res.ok) return;
                    const data = await res.json();

                    if (data && data.estudiante) {
                        const est = data.estudiante;
                        this.estudianteOrigenInfo = {
                            nombre: est.nombre_completo,
                            dni: est.dni,
                            gradoActual: est.grado_actual_nombre || null,
                            gradoActualLabel: est.grado_actual || null,
                            nivelActual: est.nivel_actual || null,
                            gradoSiguiente: est.grado_siguiente || null,
                            nivelSiguiente: est.nivel_siguiente || null,
                            ultimoAno: est.ultimo_ano || null,
                            anoSiguiente: est.ano_siguiente || null,
                            esContinuidad: Boolean(est.es_continuidad)
                        };
                    }

                    const vinculados = this.vincularHermanosRelacionados(data?.hermanos_relacionados || []);
                    if (vinculados > 0 && autoguardarSiVincula) {
                        this.triggerAutosave();
                    }
                } catch (e) {
                    console.warn('No se pudo consultar contexto por DNI:', e);
                }
            },

            cargarDatosEstudianteExistente(est) {
                this.estudianteDni = est.dni || '';
                this.ultimoDniConsultado = (est.dni || '').replace(/\D/g, '');
                this.estudianteNombres = est.nombres || '';
                this.estudianteApellidoPaterno = est.apellido_paterno || '';
                this.estudianteApellidoMaterno = est.apellido_materno || '';
                this.estudianteFechaNacimiento = est.fecha_nacimiento || '';
                this.colegioProcedencia = est.colegio_procedencia || 'I.E.P. Santísima Cruz';

                this.estudianteOrigenInfo = {
                    nombre: est.nombre_completo,
                    dni: est.dni,
                    gradoActual: est.grado_actual_nombre || null,
                    gradoActualLabel: est.grado_actual || null,
                    nivelActual: est.nivel_actual || null,
                    gradoSiguiente: est.grado_siguiente || null,
                    nivelSiguiente: est.nivel_siguiente || null,
                    ultimoAno: est.ultimo_ano || null,
                    anoSiguiente: est.ano_siguiente || null,
                    esContinuidad: Boolean(est.es_continuidad)
                };

                if (est.sexo) {
                    this.setSexo(est.sexo, false);
                }

                if (!this.usuarioSeleccionoGrado && est.grado_siguiente) {
                    this.gradoPostula = est.grado_siguiente;
                    if (est.nivel_siguiente) this.nivel = est.nivel_siguiente;
                }

                // Actualizar año lectivo solo si el entrevistador no lo eligió manualmente antes
                if (!this.usuarioSeleccionoAno) {
                    if (est.ano_siguiente) {
                        this.anoLectivo = parseInt(est.ano_siguiente, 10);
                    } else if (est.es_continuidad || (est.grado_siguiente && est.grado_actual)) {
                        this.anoLectivo = Number(config.anoActual || {{ (int) $anoActual }}) + 1;
                    }
                }

                if (est.padre) {
                    this.padreDni = est.padre.dni || this.padreDni;
                    this.padreNombres = est.padre.nombres || this.padreNombres;
                    this.padreTelefono = est.padre.telefono || this.padreTelefono;
                    this.padreDomicilio = est.padre.domicilio || this.padreDomicilio;
                }

                if (est.madre) {
                    this.madreDni = est.madre.dni || this.madreDni;
                    this.madreNombres = est.madre.nombres || this.madreNombres;
                    this.madreTelefono = est.madre.telefono || this.madreTelefono;
                    this.madreDomicilio = est.madre.domicilio || this.madreDomicilio;
                }

                if (est.apoderado) {
                    this.apoderadoDni = est.apoderado.dni || this.apoderadoDni;
                    this.apoderadoNombres = est.apoderado.nombres || this.apoderadoNombres;
                    this.apoderadoTelefono = est.apoderado.telefono || this.apoderadoTelefono;
                    this.apoderadoDomicilio = est.apoderado.domicilio || this.apoderadoDomicilio;
                    this.apoderadoParentesco = est.apoderado.parentesco || this.apoderadoParentesco;
                }
                this.detectarApoderadoRolInicial();
                if (this.apoderadoRol) {
                    this.sincronizarDatosApoderado();
                }

                const hermanosVinculados = this.vincularHermanosRelacionados(est.hermanos_relacionados || []);
                const msgHermanos = hermanosVinculados > 0
                    ? ` Se jalaron ${hermanosVinculados} hermano(s) registrado(s) previamente en entrevista.`
                    : '';

                this.estudianteCargadoMensaje = `Estudiante cargado: ${est.nombre_completo} · Grado actual: ${est.grado_actual || 'Sin matrícula'} (${this.anoLectivo}). Datos familiares vinculados.${msgHermanos}`;
                this.searchEstudianteResults = [];
                this.searchEstudianteQuery = '';
                this.triggerAutosave();
            },

            async buscarHermano() {
                const q = this.searchHermanoQuery.trim();
                if (q.length < 2) {
                    this.searchHermanoResults = [];
                    return;
                }
                try {
                    const res = await fetch(`${config.buscarEstudiantesUrl}?q=${encodeURIComponent(q)}`);
                    const data = await res.json();
                    // FILTRAR PARA NO MOSTRAR AL MISMO ESTUDIANTE QUE SE ESTÁ ENTREVISTANDO
                    const dniActual = (this.estudianteDni || '').trim();
                    this.searchHermanoResults = data.filter(h => {
                        if (dniActual && h.dni && h.dni.trim() === dniActual) {
                            return false;
                        }
                        return true;
                    });
                } catch (e) {
                    console.error('Error buscando hermanos:', e);
                }
            },

            anadirHermanoDesdeBusqueda(h) {
                // VALIDACIÓN: NO PERMITIR AÑADIRSE AL MISMO ESTUDIANTE COMO HERMANO
                const dniActual = (this.estudianteDni || '').trim();
                if (dniActual && h.dni && h.dni.trim() === dniActual) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Acción no permitida',
                        text: 'No se puede agregar al mismo estudiante que se está entrevistando como su propio hermano.',
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    });
                    return;
                }

                if (this.hermanosDatos.some(x => x.dni && x.dni.trim() === h.dni.trim())) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Hermano ya añadido',
                        text: 'Este hermano ya ha sido añadido a la lista.',
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    });
                    return;
                }

                this.hermanosDatos.push({
                    id: h.id,
                    dni: h.dni,
                    nombre: h.nombre_completo,
                    grado: h.grado_actual || ''
                });
                this.searchHermanoResults = [];
                this.searchHermanoQuery = '';
                this.respuestas.hermanos_en_ie = 'Sí';
                this.triggerAutosave();
            },

            abrirModalManualHermano() {
                this.nuevoHermano = {
                    dni: '',
                    nombre: '',
                    grado: '',
                    error: ''
                };
                this.showManualHermanoModal = true;
                setTimeout(() => {
                    const input = document.getElementById('manual-hermano-nombre');
                    if (input) input.focus();
                }, 100);
            },

            cerrarModalManualHermano() {
                this.showManualHermanoModal = false;
                this.nuevoHermano = {
                    dni: '',
                    nombre: '',
                    grado: '',
                    error: ''
                };
            },

            guardarHermanoManual() {
                this.nuevoHermano.error = '';
                const nombre = (this.nuevoHermano.nombre || '').trim();
                const grado = (this.nuevoHermano.grado || '').trim();
                const dni = (this.nuevoHermano.dni || '').trim();

                if (!nombre) {
                    this.nuevoHermano.error = 'Debe ingresar los nombres y apellidos del hermano(a).';
                    return;
                }

                // VALIDACIÓN: NO PERMITIR DNI DEL MISMO ESTUDIANTE
                const dniActual = (this.estudianteDni || '').trim();
                if (dni && dniActual && dni === dniActual) {
                    this.nuevoHermano.error = 'No se puede agregar al mismo estudiante que se está entrevistando como su propio hermano.';
                    return;
                }

                if (dni && this.hermanosDatos.some(x => x.dni && x.dni.trim() === dni)) {
                    this.nuevoHermano.error = 'Este hermano ya se encuentra registrado con el DNI ' + dni + '.';
                    return;
                }

                this.hermanosDatos.push({
                    id: null,
                    dni: dni,
                    nombre: nombre.toUpperCase(),
                    grado: grado
                });
                this.respuestas.hermanos_en_ie = 'Sí';
                this.triggerAutosave();
                this.cerrarModalManualHermano();
            },

            eliminarHermano(index) {
                this.hermanosDatos.splice(index, 1);
                if (this.hermanosDatos.length === 0) {
                    this.respuestas.hermanos_en_ie = 'No';
                }
                this.triggerAutosave();
            },

            esParejaSeparada() {
                return ['Separados', 'Divorciados', 'Madre soltera', 'Padre soltero', 'Viudo(a)'].includes(this.respuestas.estado_conyugal)
                    || this.respuestas.padre_estado === 'Ausente'
                    || this.respuestas.madre_estado === 'Ausente';
            },

            obtenerReglasObligatorias() {
                const esSeparada = this.esParejaSeparada();
                const tieneResponsable = Boolean(
                    (this.apoderadoNombres && this.apoderadoNombres.trim())
                    || (esSeparada && ((this.padreNombres && this.padreNombres.trim()) || (this.madreNombres && this.madreNombres.trim())))
                );

                return [
                    { key: 'estudianteDni', label: 'DNI del Estudiante (8 dígitos)', missing: !this.estudianteDni || this.estudianteDni.length < 8 },
                    { key: 'estudianteNombres', label: 'Nombres del Estudiante', missing: !this.estudianteNombres || !this.estudianteNombres.trim() },
                    { key: 'estudianteApellidoPaterno', label: 'Apellido Paterno del Estudiante', missing: !this.estudianteApellidoPaterno || !this.estudianteApellidoPaterno.trim() },
                    { key: 'estudianteSexo', label: 'Género / Sexo del Estudiante', missing: !this.estudianteSexo },
                    { key: 'gradoPostula', label: 'Grado al que postula', missing: !this.gradoPostula },
                    {
                        key: 'apoderadoNombres',
                        label: (!this.padreNombres && !this.madreNombres && !this.apoderadoNombres)
                            ? 'Datos de al menos un Padre, Madre o Apoderado'
                            : (this.apoderadoRol
                                ? 'Datos del Apoderado (complete el nombre del progenitor marcado)'
                                : 'Datos del Apoderado (marque Padre/Madre o ingrese sus datos manualmente)'),
                        missing: !tieneResponsable
                    },
                    { key: 'vive_con', label: 'Pregunta 19: ¿Con quién vive el estudiante?', missing: !this.respuestas.vive_con || !this.respuestas.vive_con.trim() },
                    { key: 'hermanos_en_ie', label: 'Pregunta 20: ¿Tiene hermanos en la IE?', missing: !this.respuestas.hermanos_en_ie },
                    { key: 'hermanosDatos', label: 'Pregunta 20: Añadir al menos un hermano en la IE', missing: this.respuestas.hermanos_en_ie === 'Sí' && this.hermanosDatos.length === 0 },
                    { key: 'acuerdo_comunion', label: 'Pregunta 23: Axiología Institucional', missing: !this.respuestas.acuerdo_comunion },
                    { key: 'sacramento_bautizo', label: 'Pregunta 26.1: Bautizo celebrado', missing: !this.respuestas.sacramento_bautizo },
                    { key: 'sacramento_eucaristia', label: 'Pregunta 26.2: Primera Comunión', missing: !this.respuestas.sacramento_eucaristia },
                    { key: 'sacramento_confirmacion', label: 'Pregunta 26.3: Confirmación', missing: this.nivel === 'secundaria' && !this.respuestas.sacramento_confirmacion },
                    { key: 'eucaristia_importante', label: 'Pregunta 27.1: Importancia de la Eucaristía', missing: !this.respuestas.eucaristia_importante },
                    { key: 'padres_casados', label: 'Pregunta 28: ¿Padres casados?', missing: !this.respuestas.padres_casados },
                    { key: 'enfermedad', label: 'Pregunta 29: ¿Padece alguna enfermedad?', missing: !this.respuestas.enfermedad },
                    { key: 'norma_horario', label: 'Norma: Horario de entrada', missing: !this.respuestas.norma_horario },
                    { key: 'norma_corte_cabello', label: 'Norma: Corte de cabello escolar', missing: this.estudianteSexo === 'M' && (!this.respuestas.norma_corte_cabello || this.respuestas.norma_corte_cabello === 'No aplica') },
                    { key: 'norma_cabello_trenzado', label: 'Norma: Cabello trenzado sin maquillaje', missing: this.estudianteSexo === 'F' && (!this.respuestas.norma_cabello_trenzado || this.respuestas.norma_cabello_trenzado === 'No aplica') },
                    { key: 'norma_uniforme', label: 'Norma: Uso de uniforme completo', missing: !this.respuestas.norma_uniforme },
                    { key: 'norma_asistencia', label: 'Norma: Asistencia y puntualidad', missing: !this.respuestas.norma_asistencia },
                    { key: 'compromiso_pago', label: 'Compromiso económico de pensiones', missing: !this.respuestas.compromiso_pago },
                    { key: 'oblig_reuniones_aula', label: 'Obligación: Reuniones de aula', missing: !this.respuestas.oblig_reuniones_aula },
                    { key: 'oblig_atencion_padres', label: 'Obligación: Atención a Padres', missing: !this.respuestas.oblig_atencion_padres },
                    { key: 'oblig_escuela_padres', label: 'Obligación: Escuela para Padres', missing: !this.respuestas.oblig_escuela_padres },
                    { key: 'oblig_eucaristia', label: 'Obligación: Participación activa en Eucaristía', missing: this.nivel === 'primaria' && !this.respuestas.oblig_eucaristia },
                    { key: 'oblig_conservacion', label: 'Obligación: Conservación de ambientes', missing: !this.respuestas.oblig_conservacion },
                    { key: 'oblig_actividades_ie', label: 'Obligación: Actividades programadas por la IE', missing: this.nivel === 'secundaria' && !this.respuestas.oblig_actividades_ie },
                    { key: 'oblig_multa_apafa', label: 'Obligación: Multa APAFA', missing: !this.respuestas.oblig_multa_apafa },
                    { key: 'acuerdo_integracion_aulas', label: 'Obligación: Integración de aulas', missing: !this.respuestas.acuerdo_integracion_aulas },
                    { key: 'autoriza_comunicacion', label: 'Autorización: Comunicaciones WhatsApp', missing: !this.respuestas.autoriza_comunicacion },
                    { key: 'autoriza_fotos_videos', label: 'Autorización: Fotos y videos', missing: !this.respuestas.autoriza_fotos_videos },
                    { key: 'autoriza_actividades', label: 'Autorización: Actividades dentro y fuera de la IE', missing: !this.respuestas.autoriza_actividades },
                    { key: 'autoriza_atencion_medica', label: 'Autorización: Atención médica', missing: !this.respuestas.autoriza_atencion_medica },
                    { key: 'autoriza_regresa_solo', label: 'Autorización: Retiro de estudiante (¿Regresa solo?)', missing: !this.respuestas.autoriza_regresa_solo },
                ];
            },

            obtenerCamposFaltantes() {
                return this.obtenerReglasObligatorias()
                    .filter(r => r.missing)
                    .map(r => r.label);
            },

            esCampoFaltante(key) {
                if (!this.mostrarErroresFaltantes) return false;
                if (key === 'conformidad') {
                    return !this.conformidad;
                }
                const regla = this.obtenerReglasObligatorias().find(r => r.key === key);
                return regla ? regla.missing : false;
            },

            irAPrimerCampoFaltante() {
                this.$nextTick(() => {
                    const el = document.querySelector('[data-faltante="1"]');
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            },

            get camposFaltantesSinConformidadCount() {
                return this.obtenerCamposFaltantes().length;
            },

            get puedeDarConformidad() {
                return this.obtenerCamposFaltantes().length === 0;
            },

            get camposPendientesCount() {
                const faltantes = this.obtenerCamposFaltantes();
                return faltantes.length + (!this.conformidad ? 1 : 0);
            },

            marcarConformidad(tipo) {
                if (this.readOnly) return;
                if (tipo === 'CONFORME') {
                    const faltantes = this.obtenerCamposFaltantes();
                    if (faltantes.length > 0) {
                        const listaHtml = '<ul style="text-align: left; font-size: 13px; line-height: 1.6; margin-top: 10px; max-height: 220px; overflow-y: auto; padding-left: 12px;">' +
                            faltantes.map(f => `<li style="margin-bottom: 4px;">• <strong>${f}</strong></li>`).join('') +
                            '</ul>';

                        Swal.fire({
                            icon: 'warning',
                            title: 'Campos obligatorios incompletos',
                            html: `<p style="font-size: 14px;">No se puede otorgar <strong>CONFORMIDAD</strong> mientras queden <strong>${faltantes.length}</strong> campo(s) obligatorio(s) sin marcar o responder:</p>${listaHtml}<p style="margin-top: 12px; font-weight: bold; font-size: 13px; color: #b91c1c;">Por favor complete los campos faltantes antes de seleccionar Conforme.</p>`,
                            confirmButtonText: 'Revisar campos pendientes',
                            confirmButtonColor: '#000000'
                        }).then(() => {
                            this.mostrarErroresFaltantes = true;
                            this.irAPrimerCampoFaltante();
                        });
                        return;
                    }
                }
                this.conformidad = tipo;
                this.triggerAutosave();
            },

            tieneDatosEstudiante() {
                const dni = (this.estudianteDni || '').replace(/\D/g, '');
                const nombres = (this.estudianteNombres || '').trim();
                const apePat = (this.estudianteApellidoPaterno || '').trim();
                return dni.length === 8 || (nombres.length >= 2 && apePat.length >= 2);
            },

            puedeAutoguardar() {
                return Boolean(this.entrevistaId) || this.tieneDatosEstudiante();
            },

            triggerAutosave() {
                if (this.readOnly) return;
                clearTimeout(this.debounceTimer);
                clearTimeout(this.localCacheTimer);
                if (this.isClosing) return;

                // No autoguardar ni generar borrador al abrir/editar si aún no se han seleccionado o llenado los datos del estudiante
                if (!this.puedeAutoguardar()) {
                    this.pendingAutosave = false;
                    this.hasUnsyncedLocalDraft = false;
                    return;
                }

                this.saveSeq++;
                this.pendingAutosave = true;
                this.hasUnsyncedLocalDraft = true;

                // Respaldo inmediato en navegador ante pérdida de internet o recarga
                this.localCacheTimer = setTimeout(() => {
                    this.guardarEnCacheLocal(false);
                }, 150);

                this.debounceTimer = setTimeout(() => {
                    this.guardarProgresoAutomatico();
                }, 1200);
            },

            async refrescarCsrfToken() {
                if (!config.csrfRefreshUrl) return false;
                const res = await fetch(config.csrfRefreshUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const ct = res.headers.get('content-type') || '';
                if (!res.ok || !ct.includes('application/json')) {
                    return false;
                }
                const data = await res.json();
                if (data && data.csrf_token) {
                    config.csrfToken = data.csrf_token;
                    window.__csrfToken = data.csrf_token;
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.setAttribute('content', data.csrf_token);
                    return true;
                }
                return false;
            },

            async postJsonConReintentoCsrf(url, payload, reintentado = false) {
                if (window.__csrfToken) {
                    config.csrfToken = window.__csrfToken;
                }
                payload._token = config.csrfToken;

                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 25000);

                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': config.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload),
                        signal: controller.signal
                    });

                    if (res.status === 419 && !reintentado) {
                        const renovado = await this.refrescarCsrfToken();
                        if (renovado) {
                            payload._token = config.csrfToken;
                            return await this.postJsonConReintentoCsrf(url, payload, true);
                        }
                        throw new Error('Su sesión expiró o cambió de pestaña. Recargue la página (su respaldo local está seguro).');
                    }

                    if (res.status >= 500 && !reintentado) {
                        // Reintento único automático si Vercel/Postgres sufrió un corte transitorio 500
                        await new Promise(resolve => setTimeout(resolve, 600));
                        return await this.postJsonConReintentoCsrf(url, payload, true);
                    }

                    if (res.status === 401 || (res.redirected && res.url && res.url.includes('/login'))) {
                        throw new Error('Su sesión ha finalizado. Vuelva a iniciar sesión (su respaldo local está seguro).');
                    }

                    const contentType = res.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        throw new Error(`El servidor devolvió una respuesta inesperada (HTTP ${res.status}). Sus avances siguen guardados localmente.`);
                    }

                    const data = await res.json();
                    return { res, data };
                } catch (e) {
                    if (e && e.name === 'AbortError') {
                        throw new Error('Señal lenta o tiempo agotado; el respaldo sigue en este dispositivo.');
                    }
                    throw e;
                } finally {
                    clearTimeout(timeoutId);
                }
            },

            prepararPayload(estadoEntrevista = 'en_progreso') {
                return {
                    _token: config.csrfToken,
                    entrevista_id: this.entrevistaId,
                    ano_lectivo_postula: this.anoLectivo,
                    nivel: this.nivel,
                    grado_postula: this.gradoPostula,
                    estudiante_dni: this.estudianteDni,
                    estudiante_nombres: this.estudianteNombres,
                    estudiante_apellido_paterno: this.estudianteApellidoPaterno,
                    estudiante_apellido_materno: this.estudianteApellidoMaterno,
                    estudiante_sexo: this.estudianteSexo,
                    estudiante_fecha_nacimiento: this.estudianteFechaNacimiento,
                    colegio_procedencia: this.colegioProcedencia,

                    padre_dni: this.padreDni,
                    padre_nombres: this.padreNombres,
                    padre_telefono: this.padreTelefono,
                    padre_ocupacion: this.padreOcupacion,
                    padre_grado_estudios: this.padreGradoEstudios,
                    padre_domicilio: this.padreDomicilio,

                    madre_dni: this.madreDni,
                    madre_nombres: this.madreNombres,
                    madre_telefono: this.madreTelefono,
                    madre_ocupacion: this.madreOcupacion,
                    madre_grado_estudios: this.madreGradoEstudios,
                    madre_domicilio: this.madreDomicilio,
                    madreTelefono: this.madreTelefono,
                    madreOcupacion: this.madreOcupacion,
                    madreGradoEstudios: this.madreGradoEstudios,
                    madreDomicilio: this.madreDomicilio,

                    apoderado_dni: this.apoderadoDni,
                    apoderado_nombres: this.apoderadoNombres,
                    apoderado_telefono: this.apoderadoTelefono,
                    apoderado_ocupacion: this.apoderadoOcupacion,
                    apoderado_grado_estudios: this.apoderadoGradoEstudios,
                    apoderado_domicilio: this.apoderadoDomicilio,
                    apoderado_parentesco: this.apoderadoParentesco,

                    hermanos_datos: this.hermanosDatos,
                    personas_recogen: this.personasRecogen,
                    resultado_conformidad: this.conformidad,
                    fecha_entrevista: this.fechaEntrevista,
                    observaciones: this.observaciones,
                    estado_entrevista: estadoEntrevista,
                    return_to: this.obtenerUrlRetorno(),

                    // Cuestionario completo
                    ...this.respuestas,
                    personas_recogen: this.personasRecogen
                };
            },

            async guardarProgresoAutomatico() {
                if (this.readOnly || this.isClosing) return;
                if (!this.puedeAutoguardar()) {
                    this.pendingAutosave = false;
                    this.hasUnsyncedLocalDraft = false;
                    return;
                }
                if (!navigator.onLine) {
                    this.isOffline = true;
                    this.guardarEnCacheLocal(false);
                    return;
                }
                if (this.isSaving) {
                    this.pendingAutosave = true;
                    return;
                }

                this.guardarEnCacheLocal(false);
                const seqEnviado = this.saveSeq;
                const claveTabPrevia = !this.entrevistaId ? this.obtenerClaveCacheLocal() : null;

                this.isSaving = true;
                this.pendingAutosave = false;

                try {
                    const estadoDestino = this.estadoEntrevistaActual === 'completada' ? 'completada' : 'en_progreso';
                    const payload = this.prepararPayload(estadoDestino);
                    const { res, data } = await this.postJsonConReintentoCsrf(config.storeUrl, payload);

                    if (data.success && !this.isClosing) {
                        this.isOffline = false;
                        if (data.entrevista_id && !this.entrevistaId) {
                            this.promoverCacheLocalAlId(data.entrevista_id, claveTabPrevia);
                        } else if (data.entrevista_id) {
                            this.entrevistaId = data.entrevista_id;
                        }
                        this.lastSaved = data.saved_at || new Date().toLocaleTimeString();
                        this.autosaveError = null;

                        if (this.saveSeq === seqEnviado) {
                            this.hasUnsyncedLocalDraft = false;
                            this.guardarEnCacheLocal(true);
                        } else {
                            this.pendingAutosave = true;
                            this.guardarEnCacheLocal(false);
                        }
                    } else if (!this.isClosing) {
                        this.autosaveError = data.mensaje || data.message || `Error al autoguardar (HTTP ${res.status})`;
                        this.guardarEnCacheLocal(false);
                    }
                } catch (e) {
                    console.error('Error en autoguardado:', e);
                    if (!this.isClosing) {
                        if (!navigator.onLine) this.isOffline = true;
                        this.hasUnsyncedLocalDraft = true;
                        this.autosaveError = (e && e.message) ? e.message : 'Error al autoguardar progreso';
                        this.guardarEnCacheLocal(false);
                    }
                } finally {
                    this.isSaving = false;
                    if (this.pendingAutosave && !this.isClosing && navigator.onLine) {
                        setTimeout(() => this.guardarProgresoAutomatico(), 400);
                    }
                }
            },

            async guardarProgresoManual() {
                if (this.readOnly) return;
                clearTimeout(this.debounceTimer);
                clearTimeout(this.localCacheTimer);
                this.guardarEnCacheLocal(false);
                this.pendingAutosave = false;
                let espera = 0;
                while (this.isSaving && espera < 75) {
                    await new Promise(resolve => setTimeout(resolve, 80));
                    espera++;
                }
                const seqEnviado = ++this.saveSeq;
                const claveTabPrevia = !this.entrevistaId ? this.obtenerClaveCacheLocal() : null;
                this.isSaving = true;
                try {
                    const estadoDestino = this.estadoEntrevistaActual === 'completada' ? 'completada' : 'en_progreso';
                    const payload = this.prepararPayload(estadoDestino);
                    const { res, data } = await this.postJsonConReintentoCsrf(config.storeUrl, payload);

                    if (data.success) {
                        this.isOffline = false;
                        if (data.entrevista_id && !this.entrevistaId) {
                            this.promoverCacheLocalAlId(data.entrevista_id, claveTabPrevia);
                        } else if (data.entrevista_id) {
                            this.entrevistaId = data.entrevista_id;
                        }
                        this.lastSaved = data.saved_at || new Date().toLocaleTimeString();
                        this.autosaveError = null;
                        if (this.saveSeq === seqEnviado) {
                            this.hasUnsyncedLocalDraft = false;
                            this.guardarEnCacheLocal(true);
                        }
                        Swal.fire({
                            icon: 'success',
                            title: '¡Progreso Guardado!',
                            html: `<p style="font-size: 14px;">La ficha ha sido guardada en progreso para el <strong>Año ${this.anoLectivo}</strong>.</p><p style="font-size: 12px; color: #6b7280; margin-top: 6px;">Puede continuar completando la ficha o volver a la vista de admisión cuando desee.</p>`,
                            confirmButtonColor: '#000000',
                            confirmButtonText: 'Continuar llenando'
                        });
                    } else {
                        const msg = data.mensaje || data.message || `Error al guardar progreso (HTTP ${res.status})`;
                        this.autosaveError = msg;
                        this.hasUnsyncedLocalDraft = true;
                        this.guardarEnCacheLocal(false);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error al Guardar',
                            text: msg,
                            confirmButtonColor: '#000000',
                            confirmButtonText: 'Entendido'
                        });
                    }
                } catch (e) {
                    const msg = (e && e.message) ? e.message : 'No se pudo conectar con el servidor para guardar el progreso.';
                    this.autosaveError = msg;
                    this.hasUnsyncedLocalDraft = true;
                    this.guardarEnCacheLocal(false);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de Conexión',
                        text: msg,
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    });
                } finally {
                    this.isSaving = false;
                }
            },

            async registrarYCerrar() {
                if (this.readOnly) return;
                const faltantes = this.obtenerCamposFaltantes();
                if (faltantes.length > 0) {
                    const listaHtml = '<ul style="text-align: left; font-size: 13px; line-height: 1.6; margin-top: 10px; max-height: 220px; overflow-y: auto; padding-left: 12px;">' +
                        faltantes.map(f => `<li style="margin-bottom: 4px;">• <strong>${f}</strong></li>`).join('') +
                        '</ul>';

                    Swal.fire({
                        icon: 'error',
                        title: 'No se puede registrar y cerrar',
                        html: `<p style="font-size: 14px;">Faltan responder <strong>${faltantes.length}</strong> campo(s) obligatorio(s):</p>${listaHtml}`,
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Completar campos faltantes'
                    }).then(() => {
                        this.mostrarErroresFaltantes = true;
                        this.irAPrimerCampoFaltante();
                    });
                    return;
                }

                if (!this.conformidad) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Conformidad Requerida',
                        text: 'Debe seleccionar el Resultado de Conformidad (CONFORME o NO CONFORME) para poder cerrar la entrevista.',
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    }).then(() => {
                        this.mostrarErroresFaltantes = true;
                        this.irAPrimerCampoFaltante();
                    });
                    return;
                }

                const result = await Swal.fire({
                    title: '¿Registrar y Cerrar Entrevista?',
                    text: 'Una vez cerrada, la entrevista quedará registrada y pasará al estado completada en el sistema de admisión.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#000000',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sí, registrar y cerrar',
                    cancelButtonText: 'Seguir revisando'
                });
                if (!result.isConfirmed) return;

                clearTimeout(this.debounceTimer);
                this.isClosing = true;
                try {
                    let espera = 0;
                    while (this.isSaving && espera < 60) {
                        await new Promise(resolve => setTimeout(resolve, 80));
                        espera++;
                    }
                    const payload = this.prepararPayload('completada');
                    const cerrarUrl = this.entrevistaId
                        ? config.cerrarUrlTemplate.replace('__ID__', this.entrevistaId)
                        : config.storeUrl;

                    const { res, data } = await this.postJsonConReintentoCsrf(cerrarUrl, payload);
                    if (data.success) {
                        this.estadoEntrevistaActual = 'completada';
                        this.mostrarErroresFaltantes = false;
                        this.autosaveError = null;
                        if (this.syncRetryTimer) clearInterval(this.syncRetryTimer);
                        this.eliminarCacheLocal();
                        this.limpiarTabToken();
                        await Swal.fire({
                            icon: 'success',
                            title: '¡Entrevista Completada!',
                            text: data.mensaje || 'Entrevista registrada y cerrada exitosamente.',
                            confirmButtonColor: '#000000',
                            confirmButtonText: 'Ir al Listado de Admisión'
                        });
                        window.location.href = data.redirect || this.obtenerUrlRetorno();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error al Cerrar',
                            text: data.mensaje || data.message || `Error al cerrar entrevista (HTTP ${res.status})`,
                            confirmButtonColor: '#000000',
                            confirmButtonText: 'Entendido'
                        });
                        this.isClosing = false;
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error de Conexión',
                        text: (e && e.message) ? e.message : 'No se pudo conectar con el servidor para registrar y cerrar la entrevista.',
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    });
                    this.isClosing = false;
                }
            }
        };
    }
    </script>
</x-app-layout>
