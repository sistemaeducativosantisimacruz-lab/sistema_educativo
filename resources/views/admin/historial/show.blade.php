<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Historial del Estudiante
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">Trayectoria escolar, libretas bimestrales por año y fichas de entrevista.</p>
            </div>
            <a href="{{ route('admin.historial.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-50 shadow-sm">
                ← Volver al Buscador Histórico
            </a>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ showEntrevistaModal: false, selectedEntrevista: null }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- 1. CABECERA DEL ESTUDIANTE -->
            <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-200">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h3 class="text-2xl font-black text-gray-900">
                                {{ $estudiante->apellido_paterno }} {{ $estudiante->apellido_materno }}, {{ $estudiante->nombres }}
                            </h3>
                            @if($estudiante->estado === 'egresado')
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200">
                                    Egresado (5to Secundaria)
                                </span>
                            @elseif($estudiante->estado === 'retirado')
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-gray-200 text-gray-700">
                                    Retirado
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                    Activo / Matriculado
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-x-6 gap-y-1 text-xs text-gray-600 mt-2">
                            <span>DNI: <strong class="font-mono text-gray-900">{{ $estudiante->dni }}</strong></span>
                            @if($estudiante->codigo_estudiante)
                                <span>Código Estudiante: <strong class="font-mono text-gray-900">{{ $estudiante->codigo_estudiante }}</strong></span>
                            @endif
                            <span>Sexo: <strong>{{ $estudiante->sexo === 'F' ? 'Femenino' : 'Masculino' }}</strong></span>
                            @if($estudiante->fecha_nacimiento)
                                <span>Fecha Nac.: <strong>{{ $estudiante->fecha_nacimiento->format('d/m/Y') }}</strong></span>
                            @endif
                            @if($estudiante->colegio_inicial)
                                <span>Colegio Procedencia: <strong>{{ $estudiante->colegio_inicial }}</strong></span>
                            @endif
                        </div>
                    </div>

                    <div class="text-xs bg-gray-50 border border-gray-200 rounded-lg p-3 min-w-[240px]">
                        <div class="font-bold text-gray-700 uppercase mb-1">Familia / Apoderado</div>
                        @if($estudiante->apoderado)
                            <div class="text-gray-900 font-semibold">
                                {{ $estudiante->apoderado->nombres }} {{ $estudiante->apoderado->apellido_paterno }}
                                <span class="text-indigo-700">({{ $estudiante->apoderado->parentesco ?: 'Apoderado' }})</span>
                            </div>
                            <div class="text-gray-500 mt-0.5">
                                DNI: {{ $estudiante->apoderado->dni ?: '—' }} · Tel: {{ $estudiante->apoderado->telefono ?: '—' }}
                            </div>
                        @else
                            <div class="text-gray-400 italic">Sin apoderado titular registrado</div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2. TRAYECTORIA POR AÑO LECTIVO Y DESCARGA DE LIBRETAS -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h4 class="text-base font-bold text-gray-900">Trayectoria Escolar y Libretas por Año Lectivo</h4>
                        <p class="text-xs text-gray-500">Cada año lectivo conserva su grado, sección y libreta oficial de notas bimestrales.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800">
                        {{ $matriculas->count() }} año(s) registrado(s)
                    </span>
                </div>

                @if($matriculas->isEmpty())
                    <div class="p-8 text-center text-sm text-gray-500">
                        Este estudiante no tiene matrículas registradas en años lectivos aún.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-bold text-gray-600 uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-left">Año Lectivo</th>
                                    <th class="px-5 py-3 text-left">Grado y Sección</th>
                                    <th class="px-5 py-3 text-center">Estado en ese Año</th>
                                    <th class="px-5 py-3 text-right">Libreta / Notas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($matriculas as $mat)
                                    @php
                                        $esSeleccionado = $matriculaSeleccionada && $matriculaSeleccionada->id === $mat->id;
                                    @endphp
                                    <tr class="{{ $esSeleccionado ? 'bg-indigo-50/40' : 'hover:bg-gray-50' }}">
                                        <td class="px-5 py-3.5 font-bold text-gray-900 whitespace-nowrap">
                                            Año {{ $mat->anoLectivo?->anio }}
                                            @if($mat->anoLectivo?->activo)
                                                <span class="ml-1 px-1.5 py-0.5 text-[10px] rounded bg-emerald-100 text-emerald-800 font-bold">Activo</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-gray-800 font-medium">
                                            {{ $mat->gradoSeccion?->grado?->nombre }} - Sección {{ $mat->gradoSeccion?->seccion?->nombre }}
                                            <span class="text-xs text-gray-400 capitalize">({{ $mat->gradoSeccion?->grado?->nivel }})</span>
                                        </td>
                                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                            @if($mat->estado === 'egresado')
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800">Egresado</span>
                                            @elseif($mat->estado === 'retirado')
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-gray-200 text-gray-700">
                                                    Retirado {{ $mat->motivo_baja ? '(' . $mat->motivo_baja . ')' : '' }}
                                                </span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">{{ ucfirst($mat->estado) }}</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                            <a href="{{ route('admin.historial.show', ['estudiante' => $estudiante->id, 'ano_lectivo_id' => $mat->ano_lectivo_id]) }}#libreta-preview"
                                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-bold transition {{ $esSeleccionado ? 'bg-indigo-600 text-white' : 'bg-white border border-indigo-300 text-indigo-700 hover:bg-indigo-50' }}">
                                                Ver Notas en Pantalla
                                            </a>
                                            <a href="{{ route('admin.rendimiento.exportar_estudiante', ['estudiante_id' => $estudiante->id, 'ano_lectivo_id' => $mat->ano_lectivo_id]) }}"
                                               class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                                Descargar Libreta Excel ({{ $mat->anoLectivo?->anio }})
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- 3. VISTA PREVIA EN PANTALLA DE LA LIBRETA DEL AÑO SELECCIONADO -->
            @if($matriculaSeleccionada)
                <div id="libreta-preview" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h4 class="text-base font-bold text-indigo-950">
                                Libreta de Notas — Año Lectivo {{ $matriculaSeleccionada->anoLectivo?->anio }}
                            </h4>
                            <p class="text-xs text-indigo-700">
                                {{ $matriculaSeleccionada->gradoSeccion?->grado?->nombre }} - Sección {{ $matriculaSeleccionada->gradoSeccion?->seccion?->nombre }}
                            </p>
                        </div>
                        <a href="{{ route('admin.rendimiento.exportar_estudiante', ['estudiante_id' => $estudiante->id, 'ano_lectivo_id' => $matriculaSeleccionada->ano_lectivo_id]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition self-start sm:self-auto">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                            Descargar Excel Oficial ({{ $matriculaSeleccionada->anoLectivo?->anio }})
                        </a>
                    </div>

                    @if($bimestres->isEmpty() || $cursos->isEmpty())
                        <div class="p-8 text-center text-sm text-gray-500">
                            No hay bimestres o cursos registrados para mostrar notas en el año {{ $matriculaSeleccionada->anoLectivo?->anio }}.
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-xs">
                                <thead class="bg-gray-50 text-gray-700 uppercase font-bold">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Curso</th>
                                        <th class="px-4 py-3 text-left">Competencia</th>
                                        @foreach($bimestres as $bim)
                                            <th class="px-3 py-3 text-center w-20">B{{ $bim->numero }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach($cursos as $curso)
                                        @if($curso->competencias->count() > 0)
                                            @foreach($curso->competencias as $idx => $comp)
                                                <tr class="hover:bg-gray-50">
                                                    @if($idx === 0)
                                                        <td rowspan="{{ $curso->competencias->count() }}" class="px-4 py-2.5 font-bold text-gray-900 align-middle bg-gray-50/50 border-r border-gray-100">
                                                            {{ $curso->nombre }}
                                                        </td>
                                                    @endif
                                                    <td class="px-4 py-2.5 text-gray-700">{{ $comp->nombre }}</td>
                                                    @foreach($bimestres as $bim)
                                                        @php
                                                            $notaObj = $notasMap[$curso->id][$comp->id][$bim->id] ?? null;
                                                            $val = $notaObj ? ($notaObj->nota == '0' ? '-' : $notaObj->nota) : '—';
                                                            $badge = match ($val) {
                                                                'AD' => 'bg-emerald-100 text-emerald-800',
                                                                'A' => 'bg-blue-100 text-blue-800',
                                                                'B' => 'bg-amber-100 text-amber-800',
                                                                'C' => 'bg-rose-100 text-rose-800',
                                                                default => 'text-gray-400',
                                                            };
                                                        @endphp
                                                        <td class="px-3 py-2.5 text-center font-bold">
                                                            <span class="inline-block min-w-[28px] px-1.5 py-0.5 rounded {{ $badge }}">{{ $val }}</span>
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endif

            <!-- 4. FICHAS DE ENTREVISTA DE ADMISIÓN -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h4 class="text-base font-bold text-gray-900">Fichas de Entrevista de Admisión</h4>
                        <p class="text-xs text-gray-500">Registro histórico de entrevistas de ingreso, continuidad o reingreso.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                        {{ $entrevistas->count() }} ficha(s)
                    </span>
                </div>

                @if($entrevistas->isEmpty())
                    <div class="p-8 text-center text-sm text-gray-500">
                        Este estudiante no tiene fichas de entrevista registradas en Admisión.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-bold text-gray-600 uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-left">Año Postula</th>
                                    <th class="px-5 py-3 text-left">Grado / Nivel</th>
                                    <th class="px-5 py-3 text-left">Entrevistador / Fecha</th>
                                    <th class="px-5 py-3 text-center">Conformidad</th>
                                    <th class="px-5 py-3 text-center">Estado Ficha</th>
                                    <th class="px-5 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($entrevistas as $ent)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-5 py-3.5 font-bold text-indigo-700">Año {{ $ent->ano_lectivo_postula }}</td>
                                        <td class="px-5 py-3.5">
                                            <div class="font-semibold text-gray-900">{{ $ent->grado_postula }}</div>
                                            <div class="text-xs text-gray-500 capitalize">{{ $ent->nivel }}</div>
                                        </td>
                                        <td class="px-5 py-3.5 text-xs">
                                            <div class="font-medium text-gray-800">{{ $ent->docenteEntrevistador?->name ?: 'Docente / Admin' }}</div>
                                            <div class="text-gray-500">{{ $ent->fecha_entrevista ? $ent->fecha_entrevista->format('d/m/Y') : 'Sin fecha' }}</div>
                                        </td>
                                        <td class="px-5 py-3.5 text-center">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $ent->resultado_conformidad === 'CONFORME' ? 'bg-emerald-100 text-emerald-800' : ($ent->resultado_conformidad === 'NO CONFORME' ? 'bg-rose-100 text-rose-800' : 'bg-gray-100 text-gray-600') }}">
                                                {{ $ent->resultado_conformidad ?: 'Pendiente' }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-center">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $ent->estado === 'matriculado' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $ent->estado === 'matriculado' ? 'Matriculado' : ($ent->estado_entrevista === 'en_progreso' ? 'En Progreso' : 'Completada') }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right space-x-2">
                                            <button type="button" @click="selectedEntrevista = {{ json_encode($ent) }}; showEntrevistaModal = true"
                                                    class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-xs font-bold border border-indigo-200 transition">
                                                Ver Ficha Completa
                                            </button>
                                            @if(auth()->user()->puedeEditar())
                                                <a href="{{ route('admin.admision.edit', $ent) }}"
                                                   class="px-2.5 py-1.5 bg-white hover:bg-gray-50 text-gray-700 rounded-lg text-xs font-semibold border border-gray-300 transition">
                                                    Abrir Formulario
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- 5. MOVIMIENTOS HISTÓRICOS (RETIROS / REINCORPORACIONES / EGRESO) -->
            @php
                $todosMovimientos = $matriculas->flatMap->movimientos->sortByDesc('id');
            @endphp
            @if($todosMovimientos->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                        <h4 class="text-base font-bold text-gray-900">Historial de Movimientos (Retiros, Reincorporaciones y Egreso)</h4>
                    </div>
                    <div class="divide-y divide-gray-200">
                        @foreach($todosMovimientos as $mov)
                            <div class="px-6 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-3">
                                    <span class="px-2 py-0.5 rounded font-bold uppercase {{ $mov->tipo_movimiento === 'egreso' ? 'bg-purple-100 text-purple-800' : ($mov->tipo_movimiento === 'retiro' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800') }}">
                                        {{ $mov->tipo_movimiento }}
                                    </span>
                                    <span class="font-semibold text-gray-800">{{ $mov->motivo ?: '—' }}</span>
                                    @if($mov->observaciones)
                                        <span class="text-gray-500">· {{ $mov->observaciones }}</span>
                                    @endif
                                </div>
                                <span class="text-gray-500 font-mono">{{ $mov->fecha_movimiento ? \Carbon\Carbon::parse($mov->fecha_movimiento)->format('d/m/Y') : '' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- MODAL: Detalle Completo de Ficha de Entrevista -->
        <div x-show="showEntrevistaModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showEntrevistaModal" @click="showEntrevistaModal = false" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div x-show="showEntrevistaModal" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                    <template x-if="selectedEntrevista">
                        <div>
                            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50">
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900" x-text="`Ficha de Entrevista — Año ${selectedEntrevista.ano_lectivo_postula}`"></h3>
                                    <p class="text-xs text-gray-500" x-text="`${selectedEntrevista.grado_postula} (${selectedEntrevista.nivel})`"></p>
                                </div>
                                <button type="button" @click="showEntrevistaModal = false" class="text-gray-400 hover:text-gray-600 text-2xl font-light">&times;</button>
                            </div>
                            <div class="px-6 py-5 max-h-[75vh] overflow-y-auto space-y-4 text-xs">
                                <div class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div><span class="text-gray-500 block">Postulante:</span><strong x-text="`${selectedEntrevista.estudiante_apellido_paterno || ''} ${selectedEntrevista.estudiante_apellido_materno || ''}, ${selectedEntrevista.estudiante_nombres || ''}`"></strong></div>
                                    <div><span class="text-gray-500 block">DNI:</span><strong class="font-mono" x-text="selectedEntrevista.estudiante_dni"></strong></div>
                                    <div><span class="text-gray-500 block">Procedencia:</span><strong x-text="selectedEntrevista.colegio_procedencia || '—'"></strong></div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                                        <div class="font-bold text-gray-700 mb-1">Padre</div>
                                        <div x-text="selectedEntrevista.padre_nombres || '—'"></div>
                                        <div class="text-gray-500" x-text="selectedEntrevista.padre_telefono || ''"></div>
                                    </div>
                                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                                        <div class="font-bold text-gray-700 mb-1">Madre</div>
                                        <div x-text="selectedEntrevista.madre_nombres || '—'"></div>
                                        <div class="text-gray-500" x-text="selectedEntrevista.madre_telefono || ''"></div>
                                    </div>
                                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                                        <div class="font-bold text-gray-700 mb-1">Apoderado (<span x-text="selectedEntrevista.apoderado_parentesco || 'Titular'"></span>)</div>
                                        <div x-text="selectedEntrevista.apoderado_nombres || '—'"></div>
                                        <div class="text-gray-500" x-text="selectedEntrevista.apoderado_telefono || ''"></div>
                                    </div>
                                </div>
                                <div class="p-4 bg-white rounded-xl border border-gray-200">
                                    <div class="font-bold text-gray-800 mb-2">Respuestas Registradas en Ficha</div>
                                    <template x-if="selectedEntrevista.respuestas_cuestionario">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            <template x-for="(val, key) in selectedEntrevista.respuestas_cuestionario" :key="key">
                                                <div class="p-2 bg-gray-50 rounded border border-gray-100">
                                                    <span class="text-gray-500 uppercase text-[10px]" x-text="key.replace(/_/g, ' ')"></span>
                                                    <div class="font-semibold text-gray-800" x-text="Array.isArray(val) ? val.join(', ') : (val || '—')"></div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!selectedEntrevista.respuestas_cuestionario">
                                        <p class="text-gray-400 italic">Sin detalles adicionales registrados.</p>
                                    </template>
                                </div>
                            </div>
                            <div class="bg-gray-50 px-6 py-3 text-right">
                                <button type="button" @click="showEntrevistaModal = false" class="px-4 py-2 bg-gray-900 text-white rounded-lg text-xs font-bold hover:bg-gray-800">
                                    Cerrar
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
