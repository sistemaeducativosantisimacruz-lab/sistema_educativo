<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 leading-tight flex flex-wrap items-center gap-2.5">
                    <svg class="w-7 h-7 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span>Consulta de Entrevistas {{ $anoPostula ? $anoPostula : '(Todos los Años)' }}</span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-black bg-sky-100 text-sky-800 border border-sky-300 uppercase tracking-wider">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        Solo Lectura
                    </span>
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Visualización completa de todas las fichas registradas en la institución y los datos llenados (sin opciones de edición ni matrícula).
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route($routeVolver) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                    <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <span>{{ $esDocente ? 'Volver a Mis Entrevistas' : 'Volver a Admisión' }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Tarjetas Resumen -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Entrevistas</p>
                        <p class="text-2xl font-black text-gray-900 mt-1">{{ $totalEntrevistas }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Conformes</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $totalConformes }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">No Conformes</p>
                        <p class="text-2xl font-black text-rose-600 mt-1">{{ $totalNoConformes }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>

                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Matriculados</p>
                        <p class="text-2xl font-black text-blue-600 mt-1">{{ $totalMatriculados }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Panel de Filtros -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100"
                 x-data='{
                    nivelFiltro: @json((string) request("nivel", ""), JSON_HEX_APOS),
                    gradoKeyFiltro: @json((string) request("grado_key", ""), JSON_HEX_APOS),
                    seccionFiltro: @json((string) request("seccion", ""), JSON_HEX_APOS),
                    catalogo: @json($catalogoTransiciones ?? [], JSON_HEX_APOS),
                    get gradosFiltrados() {
                        if (!this.nivelFiltro) return this.catalogo;
                        return this.catalogo.filter(g => g.nivel === this.nivelFiltro);
                    },
                    get seccionesDisponibles() {
                        if (!this.gradoKeyFiltro) return [];
                        const found = this.catalogo.find(g => g.key === this.gradoKeyFiltro);
                        return found ? (found.secciones || []) : [];
                    },
                    onNivelChange() {
                        if (this.gradoKeyFiltro && !this.gradosFiltrados.some(g => g.key === this.gradoKeyFiltro)) {
                            this.gradoKeyFiltro = "";
                            this.seccionFiltro = "";
                        }
                    },
                    onGradoChange() {
                        if (!this.gradoKeyFiltro) {
                            this.seccionFiltro = "";
                            return;
                        }
                        if (this.seccionFiltro && this.seccionFiltro !== "SIN_SECCION" && !this.seccionesDisponibles.includes(this.seccionFiltro)) {
                            this.seccionFiltro = "";
                        }
                    }
                 }'>
                <form method="GET" action="{{ route($routeConsulta) }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3">
                    <input type="hidden" name="filtrado" value="1">

                    <!-- Año Postulación -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Año Postulación</label>
                        <select name="ano_postula" onchange="this.form.submit()" class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 font-semibold">
                            <option value="todos" {{ $anoPostula === null ? 'selected' : '' }}>Todos los Años</option>
                            @foreach($todosLosAnos as $anio)
                                <option value="{{ $anio }}" {{ $anoPostula == $anio ? 'selected' : '' }}>{{ $anio }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nivel -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Nivel</label>
                        <select name="nivel" x-model="nivelFiltro" @change="onNivelChange()" class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                            <option value="">Todos</option>
                            <option value="primaria">Primaria</option>
                            <option value="secundaria">Secundaria</option>
                        </select>
                    </div>

                    <!-- Grado (Actual -> Pasa a) -->
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Grado (Actual → Pasa a)</label>
                        <select name="grado_key" x-ref="gradoKeySelect" x-model="gradoKeyFiltro" @change="onGradoChange()"
                                x-effect="$nextTick(() => { if ($refs.gradoKeySelect) $refs.gradoKeySelect.value = gradoKeyFiltro; })"
                                class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 font-semibold text-gray-800">
                            <option value="">Todos los grados</option>
                            <template x-for="g in gradosFiltrados" :key="g.key">
                                <option :value="g.key" x-text="g.etiqueta"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Sección -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Sección</label>
                        <select name="seccion" x-ref="seccionSelect" x-model="seccionFiltro" :disabled="!gradoKeyFiltro"
                                x-effect="$nextTick(() => { if ($refs.seccionSelect) $refs.seccionSelect.value = seccionFiltro; })"
                                :class="!gradoKeyFiltro ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-800'"
                                class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500 transition">
                            <option value="" x-text="gradoKeyFiltro ? 'Todas' : 'Elija grado'"></option>
                            <template x-for="sec in seccionesDisponibles" :key="'sec-' + sec">
                                <option :value="sec" x-text="'Sección ' + sec"></option>
                            </template>
                            <option value="SIN_SECCION" x-show="gradoKeyFiltro">Sin sección</option>
                        </select>
                    </div>

                    <!-- Conformidad -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Conformidad</label>
                        <select name="resultado_conformidad" class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                            <option value="">Todas</option>
                            <option value="CONFORME" {{ request('resultado_conformidad') === 'CONFORME' ? 'selected' : '' }}>Conforme</option>
                            <option value="NO CONFORME" {{ request('resultado_conformidad') === 'NO CONFORME' ? 'selected' : '' }}>No Conforme</option>
                            <option value="PENDIENTE" {{ request('resultado_conformidad') === 'PENDIENTE' ? 'selected' : '' }}>Pendiente</option>
                        </select>
                    </div>

                    <!-- Estado -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Estado</label>
                        <select name="estado" class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                            <option value="">Todos</option>
                            <option value="en_progreso" {{ request('estado') === 'en_progreso' ? 'selected' : '' }}>En Progreso</option>
                            <option value="completada" {{ request('estado') === 'completada' ? 'selected' : '' }}>Completada</option>
                            <option value="matriculado" {{ request('estado') === 'matriculado' ? 'selected' : '' }}>Matriculado</option>
                        </select>
                    </div>

                    <!-- Entrevistador -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Entrevistador</label>
                        <select name="docente_id" class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                            <option value="">Todos</option>
                            @foreach(($entrevistadoresConEntrevistas ?? collect()) as $entrevistador)
                                <option value="{{ $entrevistador->id }}" {{ (string) request('docente_id') === (string) $entrevistador->id ? 'selected' : '' }}>
                                    {{ $entrevistador->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Búsqueda por DNI / Nombres y Apellidos o viceversa -->
                    <div class="sm:col-span-2 md:col-span-3 lg:col-span-6">
                        <label class="block text-xs font-medium text-gray-600 mb-1">
                            Buscar (DNI, Nombres y Apellidos o Apellidos y Nombres)
                        </label>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Ej. 60082241, Emerson Lozada o Lozada Emerson (sin importar tildes ni orden)"
                               class="w-full text-xs rounded-lg border-gray-300 focus:border-sky-500 focus:ring-sky-500">
                    </div>

                    <!-- Botones Filtrar / Limpiar -->
                    <div class="sm:col-span-2 md:col-span-1 lg:col-span-2 flex items-end gap-2">
                        <button type="submit" class="w-full py-2 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-800 transition">
                            Filtrar
                        </button>
                        <a href="{{ route($routeConsulta, ['ano_postula' => 'todos', 'filtrado' => 1]) }}"
                           class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-200 transition"
                           title="Restablecer Todos los Filtros">
                            ↺
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tabla de Consulta Solo Lectura -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-center w-14">N°</th>
                                <th class="px-5 py-3">Postulante</th>
                                <th class="px-5 py-3">Grado (Actual → Pasa a)</th>
                                <th class="px-5 py-3">Familia / Contacto</th>
                                <th class="px-5 py-3">Entrevistador</th>
                                <th class="px-5 py-3 text-center">Conformidad</th>
                                <th class="px-5 py-3 text-center">Estado Actual</th>
                                <th class="px-5 py-3 text-right">Solo Ver</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($entrevistas as $entrevista)
                                @php
                                    $transInfo = $entrevista->grado_transicion_info;
                                @endphp
                                <tr class="hover:bg-sky-50/40 transition">
                                    <td class="px-4 py-4 text-center text-xs font-bold text-gray-500 font-mono">
                                        {{ ($entrevistas->firstItem() ?? 0) + $loop->index }}
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="font-bold text-gray-900">
                                            {{ trim(str_replace(',', '', $entrevista->nombre_completo_estudiante ?? '')) ? $entrevista->nombre_completo_estudiante : '(Borrador sin nombre)' }}
                                        </div>
                                        <div class="flex items-center gap-2 mt-1">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-medium bg-gray-100 text-gray-800">
                                                DNI: {{ $entrevista->estudiante_dni && !str_starts_with($entrevista->estudiante_dni, 'BORRADOR') ? $entrevista->estudiante_dni : 'Pendiente' }}
                                            </span>
                                            @if($entrevista->estudiante_fecha_nacimiento)
                                                <span class="text-xs text-gray-500">
                                                    Nac: {{ $entrevista->estudiante_fecha_nacimiento->format('d/m/Y') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-5 py-4">
                                        @if(!empty($transInfo))
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold {{ !empty($transInfo['es_continuidad']) ? 'bg-emerald-50 text-emerald-900 border border-emerald-200' : 'bg-indigo-50 text-indigo-900 border border-indigo-200' }}">
                                                <span>{{ $transInfo['actual'] }}</span>
                                                <span class="text-sm leading-none">→</span>
                                                <span>{{ $transInfo['destino'] }}</span>
                                            </div>
                                        @else
                                            <div class="font-semibold text-gray-800">{{ $entrevista->grado_postula }}</div>
                                        @endif
                                        <div class="text-xs text-gray-500 capitalize flex items-center gap-1.5 mt-1">
                                            <span>{{ $entrevista->nivel }}</span>
                                            <span class="text-gray-300">·</span>
                                            <span class="font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200">Año {{ $entrevista->ano_lectivo_postula }}</span>
                                        </div>
                                    </td>

                                    <td class="px-5 py-4">
                                        @if($entrevista->apoderado_nombres)
                                            <div class="text-xs font-semibold text-gray-800">
                                                {{ $entrevista->apoderado_nombres }} ({{ $entrevista->apoderado_parentesco ?: 'Apod.' }})
                                            </div>
                                        @elseif($entrevista->padre_nombres)
                                            <div class="text-xs font-semibold text-gray-800">P: {{ $entrevista->padre_nombres }}</div>
                                        @elseif($entrevista->madre_nombres)
                                            <div class="text-xs font-semibold text-gray-800">M: {{ $entrevista->madre_nombres }}</div>
                                        @endif
                                        @php
                                            $tel = $entrevista->apoderado_telefono ?: ($entrevista->padre_telefono ?: $entrevista->madre_telefono);
                                        @endphp
                                        @if($tel)
                                            <div class="text-xs text-gray-500 mt-0.5">Tel: {{ $tel }}</div>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="text-xs font-medium text-gray-800">
                                            {{ $entrevista->docenteEntrevistador?->name ?: 'Docente Registrado' }}
                                        </div>
                                        <div class="text-xs text-gray-500 mt-0.5">
                                            {{ $entrevista->fecha_entrevista ? $entrevista->fecha_entrevista->format('d/m/Y') : 'Sin fecha' }}
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-center">
                                        @if($entrevista->resultado_conformidad === 'CONFORME')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                CONFORME
                                            </span>
                                        @elseif($entrevista->resultado_conformidad === 'NO CONFORME')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                NO CONFORME
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-300">
                                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                                Pendiente
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4 text-center">
                                        @if($entrevista->estado === 'matriculado')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                                                Matriculado ({{ $entrevista->seccionAsignada?->grado?->nombre }} {{ $entrevista->seccionAsignada?->seccion?->nombre }})
                                            </span>
                                        @elseif($entrevista->esBorrador())
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                En Progreso
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                Completada
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4 text-right">
                                        <a href="{{ route($routeVer, ['entrevista' => $entrevista, 'return_to' => request()->getRequestUri()]) }}"
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-sky-600 text-white rounded-lg text-xs font-bold hover:bg-sky-700 shadow-sm transition"
                                           title="Ver ficha completa de entrevista (solo lectura)">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                            <span>Ver Ficha</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-gray-500">
                                        <p class="font-medium text-base text-gray-700">No se encontraron entrevistas con los filtros seleccionados</p>
                                        <div class="mt-3">
                                            <a href="{{ route($routeConsulta, ['ano_postula' => 'todos', 'filtrado' => 1]) }}"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-800 transition">
                                                Ver Todas las Entrevistas
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($entrevistas->hasPages())
                    <div class="px-5 py-4 border-t border-gray-100">
                        {{ $entrevistas->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
