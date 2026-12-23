<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 leading-tight flex items-center gap-2">
                    <svg class="w-7 h-7 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Admisión e Ingresantes {{ $anoPostula ? $anoPostula : '(Todos los Años)' }}</span>
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Gestión de fichas de entrevista a padres para nuevos postulantes (A Primaria y Secundaria).
                </p>
            </div>
            <div x-data class="flex flex-wrap items-center gap-3">
                <!-- Botón Ver Entrevistas (Solo Lectura) -->
                <a href="{{ route('admin.admision.consulta') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-sky-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-wider shadow-sm hover:bg-sky-700 transition"
                   title="Consultar todas las entrevistas en vista de solo lectura (con filtro de grado actual → grado al que pasan)">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                    <span>Ver Entrevistas (Solo Lectura)</span>
                </a>

                <!-- Botón para abrir modal de Generar Reportes -->
                <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('abrir-consolidado-modal'))"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-[#1F4E79] hover:bg-[#163a5c] text-white rounded-lg font-semibold text-xs uppercase tracking-wider shadow-sm transition"
                        title="Generar reportes en Excel (Sin entrevista, Con entrevista y Consolidado)">
                    <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Generar Reportes</span>
                </button>

                <!-- Dropdown Descargar Plantilla -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button @click="open = !open" type="button" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        Descargar Plantilla
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div x-show="open" x-cloak class="absolute right-0 mt-2 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-20 py-1">
                        <a href="{{ route('admin.admision.plantilla', ['nivel' => 'primaria']) }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                            Plantilla Primaria
                        </a>
                        <a href="{{ route('admin.admision.plantilla', ['nivel' => 'secundaria']) }}" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            Plantilla Secundaria
                        </a>
                    </div>
                </div>

                @if(auth()->user()->esEntrevistador())
                <!-- Botón Llenar Entrevista en Línea -->
                <a href="{{ route('admin.admision.create', ['return_to' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:from-emerald-700 hover:to-teal-700 shadow-md shadow-emerald-200 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg>
                    Llenar Entrevista en Línea
                </a>
                @endif

                @if(auth()->user()->puedeEditar())
                <!-- Botón Asignar Rol de Entrevistador -->
                <button x-data @click="window.dispatchEvent(new CustomEvent('open-entrevistadores-modal'))" type="button" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                    Asignar Rol de Entrevistador
                </button>
                @endif

                @if(auth()->user()->esEntrevistador())
                <!-- Botón Subir Entrevistas -->
                <button x-data @click="window.dispatchEvent(new CustomEvent('open-import-modal'))" type="button" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                    </svg>
                    Importar Entrevistas
                </button>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6" x-data="{
        showImportModal: false,
        showAssignModal: false,
        showDetailModal: false,
        showEntrevistadoresModal: false,
        searchDocente: '',
        puedeMatricular: {{ $puedeMatricular ? 'true' : 'false' }},
        bimestresCerrados: {{ $bimestresCerrados }},
        bimestresTotal: {{ $bimestresTotal }},
        anoActivoAnio: '{{ $anoActivo ? $anoActivo->anio : '' }}',
        docentesList: {{ json_encode(
            auth()->user()->puedeEditar()
                ? ($directivosParaAsignar ?? collect())->map(fn($dir) => [
                    'key' => 'directivo-' . $dir->id,
                    'id' => $dir->id,
                    'tipo' => 'directivo',
                    'dni' => $dir->dni ?: '',
                    'nombre_completo' => $dir->nombre_completo,
                    'nivel' => $dir->cargo ?: 'Directivo',
                    'es_entrevistador' => (bool)$dir->es_entrevistador,
                    'toggle_url' => route('admin.admision.directivos.toggle', $dir),
                    'updating' => false,
                ])->concat($docentesParaAsignar->map(fn($d) => [
                    'key' => 'docente-' . $d->id,
                    'id' => $d->id,
                    'tipo' => 'docente',
                    'dni' => $d->dni ?: '',
                    'nombre_completo' => $d->nombre_completo,
                    'nivel' => $d->nivel ?: 'General',
                    'es_entrevistador' => (bool)$d->es_entrevistador,
                    'toggle_url' => route('admin.admision.docentes.toggle', $d),
                    'updating' => false,
                ]))->values()
                : []
        ) }},
        async toggleDocente(docente) {
            docente.updating = true;
            try {
                const res = await fetch(docente.toggle_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    docente.es_entrevistador = data.es_entrevistador;
                }
            } catch (e) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo actualizar el rol de entrevistador',
                        confirmButtonColor: '#000000',
                        confirmButtonText: 'Entendido'
                    });
                }
            } finally {
                docente.updating = false;
            }
        },
        get filteredDocentes() {
            if (!this.searchDocente.trim()) return this.docentesList;
            const s = this.searchDocente.toLowerCase();
            return this.docentesList.filter(d => 
                (d.nombre_completo && d.nombre_completo.toLowerCase().includes(s)) ||
                (d.dni && d.dni.toLowerCase().includes(s)) ||
                (d.nivel && d.nivel.toLowerCase().includes(s))
            );
        },
        get totalEntrevistadores() {
            return this.docentesList.filter(d => d.es_entrevistador).length;
        },
        selectedEntrevista: null,
        selectedGradoSeccionId: '',
        puedeMatricularEntrevista(entrevista) {
            if (this.puedeMatricular) return true;
            if (!this.anoActivoAnio || !entrevista || !entrevista.ano_lectivo_postula) return false;
            return parseInt(entrevista.ano_lectivo_postula, 10) <= parseInt(this.anoActivoAnio, 10);
        },
        openAssign(entrevista) {
            if (!this.puedeMatricularEntrevista(entrevista)) {
                this.mostrarAvisoMatriculaBloqueada(entrevista);
                return;
            }
            this.selectedEntrevista = entrevista;
            this.selectedGradoSeccionId = entrevista?.continuidad_sugerida?.grado_seccion_id
                ? String(entrevista.continuidad_sugerida.grado_seccion_id)
                : '';
            this.showAssignModal = true;
        },
        openDetail(entrevista) {
            this.selectedEntrevista = entrevista;
            this.showDetailModal = true;
        },
        mostrarAvisoMatriculaBloqueada(entrevista = null) {
            const anoContinuidad = entrevista?.ano_lectivo_postula || (this.anoActivoAnio ? parseInt(this.anoActivoAnio, 10) + 1 : 'próximo');
            Swal.fire({
                icon: 'warning',
                title: `Matrícula ${anoContinuidad} Bloqueada`,
                html: `
                    <div class='text-left text-sm space-y-3'>
                        <p>La opción de formalizar la matrícula para el año de continuidad <strong>${anoContinuidad}</strong> se encuentra <strong>bloqueada</strong> en este momento.</p>
                        <div class='p-3 bg-amber-50 border border-amber-200 rounded-lg text-amber-900 text-xs leading-relaxed'>
                            <strong>Requisito del Sistema:</strong> Para matricular postulantes de continuidad / próximo año lectivo, es necesario que los <strong>4 bimestres</strong> del año lectivo activo (${this.anoActivoAnio || 'actual'}) estén completamente cerrados en el sistema. Las entrevistas del año lectivo en curso (${this.anoActivoAnio || 'actual'}) sí pueden matricularse directamente.
                        </div>
                        <div class='text-xs text-gray-700 font-semibold flex items-center justify-between p-2 bg-gray-50 rounded-lg border border-gray-200'>
                            <span>Progreso de bimestres cerrados:</span>
                            <span class='px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold'>${this.bimestresCerrados} de 4 cerrados</span>
                        </div>
                    </div>
                `,
                confirmButtonColor: '#000000',
                confirmButtonText: 'Entendido'
            });
        },
        confirmarEliminarEntrevista(url, nombre) {
            Swal.fire({
                title: '¿Eliminar ficha de entrevista?',
                html: `<p class='text-sm text-gray-600'>¿Está seguro de eliminar permanentemente la ficha de entrevista de <strong>${nombre}</strong>?</p><p class='text-xs text-rose-600 mt-2 font-medium'>Esta acción no se puede revertir.</p>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#b91c1c',
                cancelButtonColor: '#4b5563',
                confirmButtonText: 'Sí, eliminar ficha',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = url;
                    form.innerHTML = `
                        <input type='hidden' name='_token' value='${document.querySelector('meta[name=\'csrf-token\']').getAttribute('content')}'>
                        <input type='hidden' name='_method' value='DELETE'>
                        <input type='hidden' name='return_to' value='${window.location.pathname + window.location.search}'>
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        },
        confirmarMatricularContinuidadMasivo(anoPostula, cantidad) {
            Swal.fire({
                title: `¿Matricular masivamente a ${cantidad} estudiante(s) (${anoPostula})?`,
                html: `<p class='text-sm text-gray-600'>Solo se matricularán los postulantes con conformidad <strong>CONFORME</strong> y estado actual <strong>Completada</strong> que cuenten con matrícula previa, promoviéndolos al grado que les corresponde en ${anoPostula} y manteniéndolos en <strong>su misma sección</strong> (ej. todos los de 1° B pasan a 2° B).</p><p class='text-xs text-indigo-700 mt-2 font-medium'>Borradores En Progreso, NO CONFORME o alumnos nuevos externos seguirán pendientes para gestión manual.</p>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#4b5563',
                confirmButtonText: 'Sí, matricular masivamente',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '{{ route('admin.admision.matricular-continuidad') }}';
                    form.innerHTML = `
                        <input type='hidden' name='_token' value='${document.querySelector('meta[name=\'csrf-token\']').getAttribute('content')}'>
                        <input type='hidden' name='ano_postula' value='${anoPostula}'>
                    `;
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    }" @open-import-modal.window="showImportModal = true"
       @open-entrevistadores-modal.window="showEntrevistadoresModal = true">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Alertas Flash -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="font-medium text-sm">{{ session('success') }}</span>
                    </div>
                    <button type="button" @click="$el.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
                </div>
            @endif

            @if(session('warning'))
                <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span class="font-medium text-sm">{{ session('warning') }}</span>
                    </div>
                    <button type="button" @click="$el.parentElement.remove()" class="text-amber-500 hover:text-amber-700">&times;</button>
                </div>
            @endif

            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between shadow-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="font-medium text-sm">{{ session('error') }}</span>
                    </div>
                    <button type="button" @click="$el.parentElement.remove()" class="text-rose-500 hover:text-rose-700">&times;</button>
                </div>
            @endif

            <!-- Banner informativo si la matrícula de continuidad se encuentra bloqueada por bimestres pendientes -->
            @if(!$puedeMatricular && (!$anoActivo || !$anoPostula || (int) $anoPostula > (int) $anoActivo->anio))
                <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl flex items-start gap-3.5 text-amber-950 shadow-sm">
                    <div class="p-2 bg-amber-100 text-amber-800 rounded-lg shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                    </div>
                    <div class="flex-1 text-sm">
                        <div class="font-bold text-amber-950 flex flex-wrap items-center gap-2">
                            <span>Matrícula de Continuidad ({{ ($anoActivo ? $anoActivo->anio : $anoActual) + 1 }}) Bloqueada</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-amber-200 text-amber-900 border border-amber-300">
                                {{ $bimestresCerrados }}/4 Bimestres Cerrados en {{ $anoActivo ? $anoActivo->anio : 'Año Actual' }}
                            </span>
                        </div>
                        <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                            Para matricular postulantes de <strong>continuidad / próximo año lectivo</strong>, es requisito que el año lectivo en curso ({{ $anoActivo ? $anoActivo->anio : 'actual' }}) haya concluido y los <strong>4 bimestres</strong> estén cerrados. Las entrevistas del año lectivo actual ({{ $anoActivo ? $anoActivo->anio : $anoActual }}) sí pueden matricularse directamente.
                        </p>
                    </div>
                </div>
            @endif

            <!-- Tarjetas de Métricas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <!-- Total Postulantes -->
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Postulantes</p>
                        <p class="text-2xl font-black text-gray-900 mt-1">{{ $totalPostulantes }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        </svg>
                    </div>
                </div>

                <!-- Conformes -->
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

                <!-- No Conformes -->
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

                <!-- Pendientes de Asignar -->
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Pendientes Asignar</p>
                        <p class="text-2xl font-black text-amber-600 mt-1">{{ $totalPendientes }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>

                <!-- Ya Matriculados -->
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

            @php
                $admisionIndexRoute = request()->routeIs('docente.*') ? 'docente.admision.index' : 'admin.admision.index';
            @endphp
            <!-- Panel de Filtros -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100"
                 x-data='{
                    nivelFiltro: @json((string) request("nivel", ""), JSON_HEX_APOS),
                    gradoFiltro: @json((string) request("grado_postula", ""), JSON_HEX_APOS),
                    seccionFiltro: @json((string) request("seccion", ""), JSON_HEX_APOS),
                    catalogoGrados: @json($catalogoGradosFiltro ?? [], JSON_HEX_APOS),
                    get gradosFiltrados() {
                        if (!this.nivelFiltro) return this.catalogoGrados;
                        return this.catalogoGrados.filter(g => g.nivel === this.nivelFiltro);
                    },
                    get seccionesDisponibles() {
                        if (!this.gradoFiltro) return [];
                        const found = this.catalogoGrados.find(g => g.nombre === this.gradoFiltro);
                        return found ? (found.secciones || []) : [];
                    },
                    onNivelChange() {
                        if (this.gradoFiltro && !this.gradosFiltrados.some(g => g.nombre === this.gradoFiltro)) {
                            this.gradoFiltro = "";
                            this.seccionFiltro = "";
                        }
                    },
                    onGradoChange() {
                        if (!this.gradoFiltro) {
                            this.seccionFiltro = "";
                            return;
                        }
                        if (this.seccionFiltro && this.seccionFiltro !== "SIN_SECCION" && !this.seccionesDisponibles.includes(this.seccionFiltro)) {
                            this.seccionFiltro = "";
                        }
                    }
                 }'>
                <form method="GET" action="{{ route($admisionIndexRoute) }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
                    <input type="hidden" name="filtrado" value="1">
                    <!-- Año -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Año Postulación</label>
                        <select name="ano_postula" onchange="this.form.submit()" class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-semibold">
                            <option value="todos" {{ $anoPostula === null ? 'selected' : '' }}>Todos los Años</option>
                            @foreach($todosLosAnos as $anio)
                                <option value="{{ $anio }}" {{ $anoPostula == $anio ? 'selected' : '' }}>{{ $anio }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Nivel -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Nivel</label>
                        <select name="nivel" x-model="nivelFiltro" @change="onNivelChange()" class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Todos</option>
                            <option value="primaria">Primaria</option>
                            <option value="secundaria">Secundaria</option>
                        </select>
                    </div>

                    <!-- Grado -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Grado Postula</label>
                        <select name="grado_postula" x-ref="gradoSelect" x-model="gradoFiltro" @change="onGradoChange()"
                                x-effect="$nextTick(() => { if ($refs.gradoSelect) $refs.gradoSelect.value = gradoFiltro; })"
                                class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Todos</option>
                            <template x-for="g in gradosFiltrados" :key="g.nombre">
                                <option :value="g.nombre" x-text="g.nombre"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Sección (según el grado seleccionado) -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Sección</label>
                        <select name="seccion" x-ref="seccionSelect" x-model="seccionFiltro" :disabled="!gradoFiltro"
                                x-effect="$nextTick(() => { if ($refs.seccionSelect) $refs.seccionSelect.value = seccionFiltro; })"
                                :class="!gradoFiltro ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-800'"
                                class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 transition">
                            <option value="" x-text="gradoFiltro ? 'Todas las secciones' : 'Seleccione un grado'"></option>
                            <template x-for="sec in seccionesDisponibles" :key="'sec-' + sec">
                                <option :value="sec" x-text="'Sección ' + sec"></option>
                            </template>
                            <option value="SIN_SECCION" x-show="gradoFiltro">Sin sección (Nuevos)</option>
                        </select>
                    </div>

                    <!-- Conformidad -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Conformidad</label>
                        <select name="resultado_conformidad" class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Todas</option>
                            <option value="CONFORME" {{ request('resultado_conformidad') === 'CONFORME' ? 'selected' : '' }}>Conforme</option>
                            <option value="NO CONFORME" {{ request('resultado_conformidad') === 'NO CONFORME' ? 'selected' : '' }}>No Conforme</option>
                            <option value="PENDIENTE" {{ request('resultado_conformidad') === 'PENDIENTE' ? 'selected' : '' }}>Pendiente</option>
                        </select>
                    </div>

                    <!-- Estado -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Estado</label>
                        <select name="estado" class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Todos los Estados</option>
                            <option value="en_progreso" {{ request('estado') === 'en_progreso' ? 'selected' : '' }}>En Progreso (Borrador)</option>
                            <option value="completada" {{ request('estado') === 'completada' ? 'selected' : '' }}>Completada</option>
                            <option value="matriculado" {{ request('estado') === 'matriculado' ? 'selected' : '' }}>Matriculado</option>
                        </select>
                    </div>

                    <!-- Docente Entrevistador -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Entrevistador</label>
                        <select name="docente_id" class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Todos los Entrevistadores</option>
                            @foreach(($entrevistadoresConEntrevistas ?? collect()) as $entrevistador)
                                <option value="{{ $entrevistador->id }}" {{ (string) request('docente_id') === (string) $entrevistador->id ? 'selected' : '' }}>
                                    {{ $entrevistador->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Fecha de Entrevista -->
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Fecha de Entrevista</label>
                        <input type="date" name="fecha_entrevista" value="{{ request('fecha_entrevista') }}" class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <!-- Búsqueda -->
                    <div class="lg:col-span-1">
                        <label class="block text-xs font-medium text-gray-600 mb-1">Buscar (DNI / Nombre)</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Ej. 74839201 o Torres" class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-end gap-2">
                        <button type="submit" class="w-full py-2 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-800 transition">
                            Filtrar
                        </button>
                        <a href="{{ route($admisionIndexRoute, ['ano_postula' => 'todos', 'filtrado' => 1]) }}" class="px-3 py-2 bg-gray-100 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-200 transition" title="Restablecer Todos los Filtros">
                            ↺
                        </a>
                    </div>
                </form>
            </div>

            @if(auth()->user()->puedeEditar() && $anoPostula)
                @php
                    $puedeMatricularVista = $puedeMatricular || ($anoActivo && (int) $anoPostula <= (int) $anoActivo->anio);
                @endphp
                @if($totalContinuidadElegible > 0)
                    <div class="p-4 {{ $puedeMatricularVista ? 'bg-emerald-50 border-emerald-200 text-emerald-950' : 'bg-gray-50 border-gray-200 text-gray-800' }} border rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm">
                        <div class="text-xs">
                            <span class="font-bold text-sm block {{ $puedeMatricularVista ? 'text-emerald-900' : 'text-gray-900' }}">Matrícula Masiva por Continuidad — Misma Sección ({{ $anoPostula }})</span>
                            Hay <strong>{{ $totalContinuidadElegible }}</strong> postulante(s) con conformidad <strong>CONFORME</strong> y estado <strong>Completada</strong> listos para avanzar de grado conservando su misma sección (ej. 1° B → 2° B).
                        </div>
                        @if($puedeMatricularVista)
                            <button type="button" @click="confirmarMatricularContinuidadMasivo({{ (int) $anoPostula }}, {{ $totalContinuidadElegible }})"
                                    class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 shadow-sm transition shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                </svg>
                                Matricular Masivamente ({{ $totalContinuidadElegible }})
                            </button>
                        @else
                            <button type="button" @click="mostrarAvisoMatriculaBloqueada({ ano_lectivo_postula: {{ (int) $anoPostula }} })"
                                    class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 border border-gray-300 text-gray-600 rounded-lg text-xs font-semibold hover:bg-gray-200 shadow-sm transition shrink-0"
                                    title="Matrícula masiva bloqueada: requiere cerrar los 4 bimestres del año lectivo activo">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                                Matricular Masivamente ({{ $totalContinuidadElegible }})
                            </button>
                        @endif
                    </div>
                @elseif($totalContinuidadSinEstructura > 0)
                    <div class="p-3.5 bg-indigo-50 border border-indigo-200 rounded-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-indigo-950">
                        <div>
                            De los postulantes <strong>Completados y CONFORME</strong> para <strong>{{ $anoPostula }}</strong>, hay <strong>{{ $totalContinuidadSinEstructura }}</strong> de continuidad (con matrícula previa para pase automático de sección)@if(($totalNuevosConformesSinContinuidad ?? 0) > 0) y <strong>{{ $totalNuevosConformesSinContinuidad }}</strong> nuevo(s)/externo(s)@endif; aún no se han creado sus grados y secciones en el año {{ $anoPostula }}.
                        </div>
                        <a href="{{ route('admin.anos-lectivos.index') }}" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg font-bold hover:bg-indigo-700 transition shrink-0">
                            Ir a Años Lectivos
                        </a>
                    </div>
                @endif
            @endif

            <!-- Tabla de Postulantes -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-center w-14">N°</th>
                                <th class="px-5 py-3">Postulante</th>
                                <th class="px-5 py-3">Grado Postula</th>
                                <th class="px-5 py-3">Familia / Contacto</th>
                                <th class="px-5 py-3">Entrevistador</th>
                                <th class="px-5 py-3 text-center">Conformidad</th>
                                <th class="px-5 py-3 text-center">Estado Actual</th>
                                <th class="px-5 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($entrevistas as $entrevista)
                                <tr class="hover:bg-gray-50/75 transition">
                                    <!-- Número de Orden -->
                                    <td class="px-4 py-4 text-center text-xs font-bold text-gray-500 font-mono">
                                        {{ ($entrevistas->firstItem() ?? 0) + $loop->index }}
                                    </td>

                                    <!-- Postulante -->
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

                                    <!-- Grado Postula -->
                                    <td class="px-5 py-4">
                                        <div class="font-semibold text-gray-800">{{ $entrevista->grado_postula }}</div>
                                        <div class="text-xs text-gray-500 capitalize flex items-center gap-1.5 mt-0.5">
                                            <span>{{ $entrevista->nivel }}</span>
                                            <span class="text-gray-300">·</span>
                                            <span class="font-bold text-indigo-700 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200">Año {{ $entrevista->ano_lectivo_postula }}</span>
                                        </div>
                                        @if(!empty($entrevista->continuidad_sugerida))
                                            <div class="mt-1">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold {{ !empty($entrevista->continuidad_sugerida['grado_seccion_id']) ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}"
                                                      title="Misma sección que el año {{ $entrevista->continuidad_sugerida['origen_ano'] }}">
                                                    Pase: {{ $entrevista->continuidad_sugerida['etiqueta'] }}
                                                </span>
                                            </div>
                                        @endif
                                        @if($entrevista->colegio_procedencia)
                                            <div class="text-xs text-indigo-600 truncate max-w-xs mt-0.5" title="Colegio de procedencia">
                                                Col: {{ $entrevista->colegio_procedencia }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Familia / Contacto -->
                                    <td class="px-5 py-4">
                                        @if($entrevista->apoderado_nombres)
                                            <div class="text-xs font-semibold text-gray-800">
                                                {{ $entrevista->apoderado_nombres }} ({{ $entrevista->apoderado_parentesco ?: 'Apod.' }})
                                            </div>
                                        @elseif($entrevista->padre_nombres)
                                            <div class="text-xs font-semibold text-gray-800">
                                                P: {{ $entrevista->padre_nombres }}
                                            </div>
                                        @elseif($entrevista->madre_nombres)
                                            <div class="text-xs font-semibold text-gray-800">
                                                M: {{ $entrevista->madre_nombres }}
                                            </div>
                                        @endif

                                        @php
                                            $tel = $entrevista->apoderado_telefono ?: ($entrevista->padre_telefono ?: $entrevista->madre_telefono);
                                        @endphp
                                        @if($tel)
                                            <a href="tel:{{ $tel }}" class="inline-flex items-center gap-1 text-xs text-indigo-600 hover:underline mt-0.5">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                                                </svg>
                                                {{ $tel }}
                                            </a>
                                        @endif
                                    </td>

                                    <!-- Entrevistador -->
                                    <td class="px-5 py-4">
                                        <div class="text-xs font-medium text-gray-800">
                                            {{ $entrevista->docenteEntrevistador?->name ?: 'Docente Registrado' }}
                                        </div>
                                        <div class="text-xs text-gray-500 mt-0.5">
                                            {{ $entrevista->fecha_entrevista ? $entrevista->fecha_entrevista->format('d/m/Y') : 'Sin fecha' }}
                                        </div>
                                    </td>

                                    <!-- Conformidad -->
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

                                    <!-- Estado Actual -->
                                    <td class="px-5 py-4 text-center">
                                        @if($entrevista->estado === 'matriculado')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                                Matriculado ({{ $entrevista->seccionAsignada?->grado?->nombre }} {{ $entrevista->seccionAsignada?->seccion?->nombre }})
                                            </span>
                                        @elseif($entrevista->esBorrador())
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                En Progreso (Borrador)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Completada
                                            </span>
                                        @endif
                                    </td>

                                    <!-- Acciones -->
                                    <td class="px-5 py-4 text-right space-x-1.5">
                                        @if(auth()->user()->puedeEditar() || (auth()->user()->esEntrevistador() && $entrevista->docente_entrevistador_id === auth()->id()))
                                            <!-- Continuar o Editar -->
                                            @if($entrevista->esBorrador())
                                                <a href="{{ route('admin.admision.edit', ['entrevista' => $entrevista, 'return_to' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-amber-500 text-white rounded-lg text-xs font-bold hover:bg-amber-600 shadow-sm transition" title="Continuar llenando la ficha">
                                                    <svg class="w-3.5 h-3.5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                    Continuar
                                                </a>
                                            @else
                                                <a href="{{ route('admin.admision.edit', ['entrevista' => $entrevista, 'return_to' => request()->getRequestUri()]) }}" class="p-1.5 text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition inline-block" title="Editar Ficha">
                                                    <svg class="w-4 h-4 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                </a>
                                            @endif
                                        @endif

                                        <!-- Ver Detalle -->
                                        <button type="button" @click="openDetail({{ json_encode($entrevista) }})" class="p-1.5 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="Ver Ficha y Respuestas de la Entrevista">
                                            <svg class="w-5 h-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                            </svg>
                                        </button>

                                        @if(auth()->user()->puedeEditar())
                                            <!-- Asignar Sección / Matricular -->
                                            @if($entrevista->estado === 'nuevo_ingresante')
                                                @php
                                                    $puedeMatricularFila = $puedeMatricular || ($anoActivo && (int) $entrevista->ano_lectivo_postula <= (int) $anoActivo->anio);
                                                @endphp
                                                @if($puedeMatricularFila)
                                                    <button type="button" @click="openAssign({{ json_encode($entrevista) }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 shadow-sm transition" title="Asignar Sección y Matricular">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
                                                        </svg>
                                                        Matricular
                                                    </button>
                                                @else
                                                    <button type="button" @click="mostrarAvisoMatriculaBloqueada({{ json_encode($entrevista) }})" class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-gray-100 border border-gray-300 text-gray-500 rounded-lg text-xs font-semibold hover:bg-gray-200 hover:text-gray-800 shadow-sm transition cursor-pointer" title="Matrícula de continuidad bloqueada: requiere que los 4 bimestres del año lectivo activo estén cerrados">
                                                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                                        </svg>
                                                        Matricular
                                                    </button>
                                                @endif

                                                <!-- Eliminar Ficha con SweetAlert2 -->
                                                <button type="button" @click="confirmarEliminarEntrevista('{{ route('admin.admision.destroy', $entrevista) }}', '{{ addslashes($entrevista->nombre_completo_estudiante) }}')" class="p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Eliminar Ficha">
                                                    <svg class="w-5 h-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                </button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-12 text-center text-gray-500">
                                        <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <p class="font-medium text-base text-gray-700">No se encontraron fichas de entrevista con los filtros seleccionados</p>
                                        <p class="text-xs text-gray-500 mt-1">Es posible que las fichas correspondan a otro año lectivo o estado.</p>
                                        <div class="mt-4 flex items-center justify-center gap-3">
                                            <a href="{{ route($admisionIndexRoute, ['ano_postula' => 'todos', 'filtrado' => 1]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-semibold hover:bg-gray-800 transition shadow-sm">
                                                Ver Todas las Fichas (Todos los Años)
                                            </a>
                                            <a href="{{ route('admin.admision.create', ['return_to' => request()->getRequestUri()]) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition shadow-sm">
                                                Nueva Entrevista en Línea
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                @if($entrevistas->hasPages())
                    <div class="px-5 py-4 border-t border-gray-100">
                        {{ $entrevistas->links() }}
                    </div>
                @endif
            </div>

            <!-- MODAL: Subir / Importar Entrevistas Excel -->
            <div x-show="showImportModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="showImportModal" @click="showImportModal = false" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    <div x-show="showImportModal" x-data="{
                        filesSelected: 0,
                        isProcessing: false,
                        progressText: '',
                        progressPercent: 0,
                        handleFileChange(e) {
                            this.filesSelected = e.target.files ? e.target.files.length : 0;
                        },
                        async submitBatch(e) {
                            const fileInput = this.$refs.archivosInput;
                            const totalFiles = fileInput && fileInput.files ? fileInput.files.length : 0;
                            if (totalFiles === 0) return;

                            if (totalFiles <= 15) {
                                return; // Envío estándar directo
                            }

                            e.preventDefault();
                            this.isProcessing = true;
                            const anoPostula = this.$refs.anoPostulaInput.value;
                            const docenteId = this.$refs.docenteSelect.value;
                            const csrfToken = document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}';
                            
                            const batchSize = 15;
                            const totalBatches = Math.ceil(totalFiles / batchSize);
                            let totalProcesados = 0;

                            for (let b = 0; b < totalBatches; b++) {
                                const start = b * batchSize;
                                const end = Math.min(start + batchSize, totalFiles);
                                this.progressPercent = Math.round((b / totalBatches) * 100);
                                this.progressText = `Procesando lote ${b + 1} de ${totalBatches} (${start + 1} a ${end} de ${totalFiles} archivos)...`;

                                const formData = new FormData();
                                formData.append('_token', csrfToken);
                                formData.append('ano_postula', anoPostula);
                                if (docenteId) formData.append('docente_id', docenteId);

                                for (let i = start; i < end; i++) {
                                    formData.append('archivos[]', fileInput.files[i]);
                                }

                                try {
                                    const res = await fetch('{{ route('admin.admision.importar') }}', {
                                        method: 'POST',
                                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                        body: formData
                                    });
                                    const data = await res.json();
                                    if (data.procesados) totalProcesados += data.procesados;
                                } catch (err) {
                                    console.error(err);
                                }
                            }

                            this.progressPercent = 100;
                            this.progressText = `¡Listo! Se procesaron las fichas exitosamente. Recargando lista...`;
                            setTimeout(() => {
                                window.location.href = '{{ route('admin.admision.index') }}?ano_postula=' + anoPostula;
                            }, 1000);
                        }
                    }" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                        <form method="POST" action="{{ route('admin.admision.importar') }}" enctype="multipart/form-data" @submit="submitBatch($event)">
                            @csrf
                            <div class="bg-white px-6 pt-6 pb-4">
                                <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                        </svg>
                                        Importar Fichas de Entrevista Excel
                                    </h3>
                                    <button type="button" @click="if(!isProcessing) showImportModal = false" class="text-gray-400 hover:text-gray-600">&times;</button>
                                </div>

                                <div class="mt-4 space-y-4">
                                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-800">
                                        <div class="flex items-start gap-2">
                                            <svg class="w-4 h-4 text-amber-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <div>
                                                <strong>Aislamiento de Postulantes:</strong> Los estudiantes importados se guardan como <em>"Nuevo Ingresante"</em>. No aparecerán en las listas de alumnos activos ni en calificaciones ni mensualidades hasta que usted les asigne una sección.
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Año de Postulación o Continuidad</label>
                                        <select x-ref="anoPostulaInput" name="ano_postula" required class="w-full text-sm rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-medium text-gray-800">
                                            <option value="{{ (int) $anoActual }}" {{ (int) ($anoPostula ?? $anoActual) === (int) $anoActual ? 'selected' : '' }}>
                                                {{ (int) $anoActual }} — Año Lectivo Actual (Ingreso / Traslado {{ (int) $anoActual }})
                                            </option>
                                            <option value="{{ (int) ($anoActual + 1) }}" {{ (int) ($anoPostula ?? $anoActual) === (int) ($anoActual + 1) ? 'selected' : '' }}>
                                                {{ (int) ($anoActual + 1) }} — Próximo Año (Postulación / Continuidad {{ (int) ($anoActual + 1) }})
                                            </option>
                                        </select>
                                        <p class="text-[11px] text-gray-500 mt-1">Indique si las fichas corresponden al año lectivo en curso ({{ (int) $anoActual }}) o a postulación/continuidad del siguiente año ({{ (int) ($anoActual + 1) }}).</p>
                                    </div>

                                    @if(auth()->user()->puedeEditar())
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">Entrevistador (Opcional)</label>
                                        <select x-ref="docenteSelect" name="docente_id" class="w-full text-sm rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="">-- Registrar como Administrador Actual --</option>
                                            @foreach($docentes as $docente)
                                                <option value="{{ $docente->id }}">{{ $docente->name }}</option>
                                            @endforeach
                                        </select>
                                        <p class="text-[11px] text-gray-500 mt-1">Si no se especifica, se asignará a su usuario administrador.</p>
                                    </div>
                                    @else
                                    <input type="hidden" x-ref="docenteSelect" name="docente_id" value="">
                                    @endif

                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-xs font-semibold text-gray-700 uppercase">Archivos Excel (.xlsx)</label>
                                            <span x-show="filesSelected > 0" class="text-[11px] font-bold text-indigo-600" x-text="`${filesSelected} archivo(s) seleccionado(s)`"></span>
                                        </div>
                                        <input type="file" x-ref="archivosInput" @change="handleFileChange($event)" name="archivos[]" multiple accept=".xlsx,.xls" :disabled="isProcessing" required class="w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 disabled:opacity-50">
                                        <p class="text-[11px] text-gray-500 mt-1">Puede seleccionar uno o más de 90 archivos a la vez (se procesan automáticamente en lotes).</p>
                                    </div>

                                    <!-- Barra de progreso para lotes masivos -->
                                    <div x-show="isProcessing" class="p-3 bg-indigo-50 border border-indigo-100 rounded-xl space-y-2">
                                        <div class="flex items-center justify-between text-xs text-indigo-900 font-semibold">
                                            <span x-text="progressText"></span>
                                            <span x-text="`${progressPercent}%`"></span>
                                        </div>
                                        <div class="w-full bg-indigo-200 rounded-full h-2 overflow-hidden">
                                            <div class="bg-indigo-600 h-2 rounded-full transition-all duration-300" :style="`width: ${progressPercent}%`"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gray-50 px-6 py-3 flex items-center justify-end gap-3 rounded-b-2xl">
                                <button type="button" @click="showImportModal = false" :disabled="isProcessing" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition disabled:opacity-50">
                                    Cancelar
                                </button>
                                <button type="submit" :disabled="isProcessing" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-xs font-semibold hover:bg-indigo-700 transition flex items-center gap-2 disabled:opacity-50">
                                    <svg x-show="isProcessing" class="animate-spin -ml-1 mr-1 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    <span x-text="isProcessing ? 'Procesando Fichas...' : 'Procesar Fichas'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- MODAL: Asignar Sección y Formalizar Matrícula -->
            <div x-show="showAssignModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="showAssignModal" @click="showAssignModal = false" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    <div x-show="showAssignModal" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                        <template x-if="selectedEntrevista">
                            <form method="POST" :action="`{{ url('admin/admision') }}/${selectedEntrevista.id}/matricular`">
                                @csrf
                                <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
                                <div class="bg-white px-6 pt-6 pb-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                                        <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                            <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            Asignar Sección y Formalizar Matrícula
                                        </h3>
                                        <button type="button" @click="showAssignModal = false" class="text-gray-400 hover:text-gray-600">&times;</button>
                                    </div>

                                    <div class="mt-4 space-y-4">
                                        <!-- Resumen del Postulante -->
                                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-lg">
                                            <p class="text-xs text-gray-500 font-semibold uppercase">Postulante</p>
                                            <p class="text-sm font-bold text-gray-900" x-text="`${selectedEntrevista.estudiante_apellido_paterno || ''} ${selectedEntrevista.estudiante_apellido_materno || ''}, ${selectedEntrevista.estudiante_nombres || ''}`"></p>
                                            <div class="flex items-center gap-4 text-xs text-gray-600 mt-1">
                                                <span>DNI: <strong class="font-mono" x-text="selectedEntrevista.estudiante_dni"></strong></span>
                                                <span>Grado Postula: <strong class="text-indigo-600" x-text="selectedEntrevista.grado_postula"></strong></span>
                                            </div>
                                        </div>

                                        <!-- Aviso de continuidad de misma sección -->
                                        <template x-if="selectedEntrevista.continuidad_sugerida && selectedEntrevista.continuidad_sugerida.grado_seccion_id">
                                            <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-lg text-xs text-indigo-900">
                                                <strong>Continuidad automática (misma sección):</strong>
                                                El estudiante cursó <span class="font-bold" x-text="`${selectedEntrevista.continuidad_sugerida.origen_grado} ${selectedEntrevista.continuidad_sugerida.origen_seccion} (${selectedEntrevista.continuidad_sugerida.origen_ano})`"></span>.
                                                Se preseleccionó <span class="font-bold" x-text="`${selectedEntrevista.continuidad_sugerida.destino_grado} - Sección ${selectedEntrevista.continuidad_sugerida.destino_seccion} (Año ${selectedEntrevista.continuidad_sugerida.destino_ano})`"></span>.
                                            </div>
                                        </template>
                                        <template x-if="selectedEntrevista.continuidad_sugerida && selectedEntrevista.continuidad_sugerida.falta_estructura">
                                            <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900">
                                                <strong>Sección sugerida pendiente de crear:</strong>
                                                El estudiante proviene de <span class="font-bold" x-text="`${selectedEntrevista.continuidad_sugerida.origen_grado} ${selectedEntrevista.continuidad_sugerida.origen_seccion}`"></span>, pero aún no existe <span class="font-bold" x-text="`${selectedEntrevista.continuidad_sugerida.destino_grado} ${selectedEntrevista.continuidad_sugerida.destino_seccion}`"></span> en el año <span x-text="selectedEntrevista.continuidad_sugerida.destino_ano"></span>. Puede generar las secciones automáticamente desde <strong>Años Lectivos</strong>.
                                            </div>
                                        </template>

                                        <!-- Selector de Sección -->
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 uppercase mb-1">
                                                Sección de Destino <span class="text-rose-500">*</span>
                                            </label>
                                            <select name="grado_seccion_id" x-model="selectedGradoSeccionId" required class="w-full text-sm rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                                <option value="">-- Seleccionar Sección --</option>
                                                @foreach($gradoSecciones as $gs)
                                                    <option value="{{ $gs->id }}">
                                                        {{ $gs->grado->nombre }} - Sección {{ $gs->seccion->nombre }} ({{ ucfirst($gs->grado->nivel) }} · Año {{ $gs->anoLectivo?->anio }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-lg text-xs text-emerald-800 flex items-start gap-2">
                                            <svg class="w-4 h-4 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                            <div>
                                                <strong>Acción del Sistema:</strong> Al matricular, se creará el usuario del estudiante, sus apoderados oficiales y la matrícula activa. A partir de este momento formará parte de los reportes y listas oficiales del aula.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="bg-gray-50 px-6 py-3 flex items-center justify-end gap-3 rounded-b-2xl">
                                    <button type="button" @click="showAssignModal = false" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                        Cancelar
                                    </button>
                                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg text-xs font-semibold hover:bg-emerald-700 transition">
                                        Confirmar y Matricular
                                    </button>
                                </div>
                            </form>
                        </template>
                    </div>
                </div>
            </div>

            <!-- MODAL: Detalle Completo de Ficha y Respuestas -->
            <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="showDetailModal" @click="showDetailModal = false" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    <div x-show="showDetailModal" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                        <template x-if="selectedEntrevista">
                            <div class="bg-white">
                                <!-- Modal Header -->
                                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50">
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-900" x-text="`Ficha de Entrevista: ${selectedEntrevista.estudiante_apellido_paterno || ''} ${selectedEntrevista.estudiante_apellido_materno || ''}, ${selectedEntrevista.estudiante_nombres || ''}`"></h3>
                                        <p class="text-xs text-gray-500 mt-0.5" x-text="`Postula a: ${selectedEntrevista.grado_postula} (${selectedEntrevista.nivel}) · Año ${selectedEntrevista.ano_lectivo_postula}`"></p>
                                    </div>
                                    <button type="button" @click="showDetailModal = false" class="text-gray-400 hover:text-gray-600 text-2xl font-light">&times;</button>
                                </div>

                                <!-- Modal Content Body -->
                                <div class="px-6 py-5 max-h-[75vh] overflow-y-auto space-y-6">
                                    <!-- Datos Estudiante -->
                                    <div class="bg-indigo-50/50 p-4 rounded-xl border border-indigo-100">
                                        <h4 class="text-xs font-bold text-indigo-900 uppercase tracking-wider mb-3">1. Datos del Postulante</h4>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                            <div>
                                                <span class="text-gray-500 block">DNI:</span>
                                                <span class="font-bold text-gray-800 font-mono" x-text="selectedEntrevista.estudiante_dni"></span>
                                            </div>
                                            <div>
                                                <span class="text-gray-500 block">Fecha Nacimiento:</span>
                                                <span class="font-bold text-gray-800" x-text="selectedEntrevista.estudiante_fecha_nacimiento ? selectedEntrevista.estudiante_fecha_nacimiento.substring(0, 10) : 'No registrada'"></span>
                                            </div>
                                            <div>
                                                <span class="text-gray-500 block">Colegio Procedencia:</span>
                                                <span class="font-bold text-gray-800" x-text="selectedEntrevista.colegio_procedencia || 'No registrado'"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Datos Padres y Apoderado -->
                                    <div class="bg-gray-50 p-4 rounded-xl border border-gray-200">
                                        <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-3">2. Datos de los Padres y Apoderado</h4>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                                            <!-- Padre -->
                                            <div class="p-3 bg-white rounded-lg border border-gray-100">
                                                <span class="font-bold text-gray-700 block mb-1">Padre:</span>
                                                <p class="font-semibold text-gray-900" x-text="selectedEntrevista.padre_nombres || 'No registrado'"></p>
                                                <p class="text-gray-500" x-text="`DNI: ${selectedEntrevista.padre_dni || '-'} | Tel: ${selectedEntrevista.padre_telefono || '-'}`"></p>
                                                <p class="text-gray-500" x-text="`Ocupación: ${selectedEntrevista.padre_ocupacion || '-'} | Estudios: ${selectedEntrevista.padre_grado_estudios || '-'}`"></p>
                                                <p class="text-gray-500 mt-1" x-text="`Dirección: ${selectedEntrevista.padre_domicilio || '-'}`"></p>
                                            </div>
                                            <!-- Madre -->
                                            <div class="p-3 bg-white rounded-lg border border-gray-100">
                                                <span class="font-bold text-gray-700 block mb-1">Madre:</span>
                                                <p class="font-semibold text-gray-900" x-text="selectedEntrevista.madre_nombres || 'No registrada'"></p>
                                                <p class="text-gray-500" x-text="`DNI: ${selectedEntrevista.madre_dni || '-'} | Tel: ${selectedEntrevista.madre_telefono || '-'}`"></p>
                                                <p class="text-gray-500" x-text="`Ocupación: ${selectedEntrevista.madre_ocupacion || '-'} | Estudios: ${selectedEntrevista.madre_grado_estudios || '-'}`"></p>
                                                <p class="text-gray-500 mt-1" x-text="`Dirección: ${selectedEntrevista.madre_domicilio || '-'}`"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Respuestas del Cuestionario -->
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-900 uppercase tracking-wider mb-3">3. Respuestas de la Entrevista y Cuestionario</h4>
                                        <template x-if="selectedEntrevista.respuestas_cuestionario && Object.keys(selectedEntrevista.respuestas_cuestionario).length > 0">
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                                <template x-for="(valor, clave) in selectedEntrevista.respuestas_cuestionario" :key="clave">
                                                    <div class="p-3 rounded-lg border border-gray-100 bg-gray-50/75">
                                                        <span class="font-bold text-gray-600 block uppercase text-[10px]" x-text="clave.replace(/_/g, ' ')"></span>
                                                        <span class="font-medium text-gray-900 mt-1 block"
                                                              x-text="Array.isArray(valor) ? valor.map(v => typeof v === 'object' ? (v.nombre + (v.parentesco ? ' ('+v.parentesco+')' : '') + (v.dni ? ' - DNI: '+v.dni : '')) : v).join(' ; ') : (valor || 'Sin respuesta')"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                        <template x-if="!selectedEntrevista.respuestas_cuestionario || Object.keys(selectedEntrevista.respuestas_cuestionario).length === 0">
                                            <p class="text-xs text-gray-500 italic">No se registraron respuestas adicionales en este archivo.</p>
                                        </template>
                                    </div>

                                    <!-- Dictamen y Archivo -->
                                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs">
                                        <div>
                                            <span class="text-gray-500 block">Archivo Original:</span>
                                            <span class="font-mono font-medium text-gray-800" x-text="selectedEntrevista.archivo_excel_origen || 'No especificado'"></span>
                                        </div>
                                        <div>
                                            <span class="text-gray-500 block">Resultado Conformidad:</span>
                                            <span class="font-bold" :class="selectedEntrevista.resultado_conformidad === 'CONFORME' ? 'text-emerald-600' : 'text-rose-600'" x-text="selectedEntrevista.resultado_conformidad"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-end gap-2">
                                    <a :href="`{{ url('admin/admision/consulta') }}/${selectedEntrevista.id}?return_to=${encodeURIComponent(window.location.pathname + window.location.search)}`"
                                       class="px-4 py-2 bg-sky-600 text-white rounded-lg text-xs font-semibold hover:bg-sky-700 transition">
                                        Ver Ficha Completa
                                    </a>
                                    <button type="button" @click="showDetailModal = false" class="px-4 py-2 bg-gray-800 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition">
                                        Cerrar
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            @if(auth()->user()->puedeEditar())
            <!-- MODAL: Asignar Rol de Entrevistador a Docentes y Directivos -->
            <div x-show="showEntrevistadoresModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div x-show="showEntrevistadoresModal" @click="showEntrevistadoresModal = false" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                    <div x-show="showEntrevistadoresModal" class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                        <div class="bg-white">
                            <!-- Modal Header -->
                            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50">
                                <div>
                                    <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                                        <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                                        </svg>
                                        Asignar Rol de Entrevistador
                                    </h3>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        Los docentes y directivos con este rol activo podrán registrar y llenar fichas de entrevista en <strong>Admisión</strong>.
                                    </p>
                                </div>
                                <button type="button" @click="showEntrevistadoresModal = false" class="text-gray-400 hover:text-gray-600 text-2xl font-light">&times;</button>
                            </div>

                            <!-- Search & Counters -->
                            <div class="px-6 pt-4 pb-2 border-b border-gray-100 bg-white">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div class="relative flex-1">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                            </svg>
                                        </div>
                                        <input type="text" x-model="searchDocente" placeholder="Buscar por nombre, DNI o cargo (Directora, Subdirectora, Primaria, Secundaria)..." class="w-full pl-9 text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                            <span class="w-2 h-2 rounded-full bg-indigo-600 mr-1.5"></span>
                                            <span x-text="`${totalEntrevistadores} asignados`"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Docentes y Directivos List -->
                            <div class="px-6 py-2 max-h-[55vh] overflow-y-auto divide-y divide-gray-100">
                                <template x-for="docente in filteredDocentes" :key="docente.key">
                                    <div class="py-3 flex items-center justify-between gap-3 hover:bg-gray-50/75 rounded-lg px-2 transition">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-xs"
                                                 :class="docente.es_entrevistador ? 'bg-indigo-100 text-indigo-700 border border-indigo-200' : (docente.tipo === 'directivo' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-gray-100 text-gray-600')">
                                                <span x-text="docente.nombre_completo.substring(0, 2).toUpperCase()"></span>
                                            </div>
                                            <div>
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <p class="text-xs font-bold text-gray-900" x-text="docente.nombre_completo"></p>
                                                    <span x-show="docente.tipo === 'directivo'" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                        Directivo
                                                    </span>
                                                </div>
                                                <div class="flex items-center gap-2 mt-0.5">
                                                    <span class="text-[11px] font-mono text-gray-500" x-text="`DNI: ${docente.dni || 'Sin DNI'}`"></span>
                                                    <span class="text-gray-300">·</span>
                                                    <span class="text-[11px] text-gray-500" :class="docente.tipo === 'docente' ? 'capitalize' : 'font-semibold text-gray-700'" x-text="docente.nivel"></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-3">
                                            <span x-show="docente.es_entrevistador" class="hidden sm:inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                                Entrevistador
                                            </span>
                                            <span x-show="!docente.es_entrevistador" class="hidden sm:inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-600">
                                                Sin rol
                                            </span>

                                            <!-- Toggle Switch Button -->
                                            <button type="button" @click="toggleDocente(docente)" :disabled="docente.updating" class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2" :class="docente.es_entrevistador ? 'bg-indigo-600' : 'bg-gray-200'">
                                                <span class="sr-only">Asignar rol</span>
                                                <span aria-hidden="true" class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out" :class="docente.es_entrevistador ? 'translate-x-5' : 'translate-x-0'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="filteredDocentes.length === 0">
                                    <div class="py-8 text-center text-xs text-gray-500">
                                        No se encontraron docentes o directivos con ese criterio.
                                    </div>
                                </template>
                            </div>

                            <!-- Modal Footer -->
                            <div class="px-6 py-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                                <span class="text-[11px] text-gray-500">
                                    Los cambios se guardan automáticamente al activar el interruptor.
                                </span>
                                <button type="button" @click="showEntrevistadoresModal = false" class="px-4 py-2 bg-gray-800 text-white rounded-lg text-xs font-semibold hover:bg-gray-700 transition">
                                    Listo
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- MODAL CENTRAL DE GENERAR REPORTES (MENÚ + 3 VENTANAS) -->
            @php
                $anoReporteDefault = $anoPostula ?: (($anoActivo ? (int) $anoActivo->anio : (int) $anoActual) + 1);
            @endphp
            <div x-data='{
                showConsolidadoModal: false,
                vistaModal: "menu",
                nivelConsolidado: "primaria",
                gradosSeleccionados: ["1°", "2°", "3°", "4°", "5°", "6°"],
                nivelConEntrevista: "todos",
                gradoConEntrevista: "todos",
                catalogoGradosReporte: @json($catalogoGradosFiltro ?? [], JSON_HEX_APOS),
                opcionesGrado: {
                    "todos": [
                        { val: "1°", label: "1° Grado" },
                        { val: "2°", label: "2° Grado" },
                        { val: "3°", label: "3° Grado" },
                        { val: "4°", label: "4° Grado" },
                        { val: "5°", label: "5° Grado" },
                        { val: "6°", label: "6° Grado" }
                    ],
                    "primaria": [
                        { val: "1°", label: "1° Primaria" },
                        { val: "2°", label: "2° Primaria" },
                        { val: "3°", label: "3° Primaria" },
                        { val: "4°", label: "4° Primaria" },
                        { val: "5°", label: "5° Primaria" },
                        { val: "6°", label: "6° Primaria" }
                    ],
                    "secundaria": [
                        { val: "1°", label: "1° Secundaria" },
                        { val: "2°", label: "2° Secundaria" },
                        { val: "3°", label: "3° Secundaria" },
                        { val: "4°", label: "4° Secundaria" },
                        { val: "5°", label: "5° Secundaria" }
                    ]
                },
                get gradosActuales() {
                    return this.opcionesGrado[this.nivelConsolidado] || this.opcionesGrado["primaria"];
                },
                get gradosParaConEntrevista() {
                    if (this.nivelConEntrevista === "todos") return this.catalogoGradosReporte;
                    return this.catalogoGradosReporte.filter(g => g.nivel === this.nivelConEntrevista);
                },
                seleccionarTodos() {
                    this.gradosSeleccionados = this.gradosActuales.map(g => g.val);
                },
                onNivelChange() {
                    this.seleccionarTodos();
                },
                abrirModal() {
                    this.vistaModal = "menu";
                    this.showConsolidadoModal = true;
                }
            }' @abrir-consolidado-modal.window="abrirModal()">
                <div x-show="showConsolidadoModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-consolidado-title" role="dialog" aria-modal="true" x-cloak>
                    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div x-show="showConsolidadoModal"
                             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                             class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" @click="showConsolidadoModal = false"></div>

                        <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

                        <div x-show="showConsolidadoModal"
                             x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">

                            <!-- CABECERA DINÁMICA DEL MODAL -->
                            <div class="px-6 py-4 bg-gradient-to-r from-[#1F4E79] to-[#276096] text-white flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <svg class="w-5 h-5 text-emerald-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    <div>
                                        <h3 class="text-base font-bold" id="modal-consolidado-title"
                                            x-text="vistaModal === 'menu' ? 'Generar Reportes de Admisión' : (vistaModal === 'sin_entrevista' ? 'Reporte: Estudiantes sin Entrevista' : (vistaModal === 'con_entrevista' ? 'Reporte: Estudiantes con Entrevista' : 'Exportar Consolidado de Entrevistas'))"></h3>
                                        <p class="text-[11px] text-blue-100"
                                           x-text="vistaModal === 'menu' ? 'Selecciona el tipo de reporte en Excel que deseas generar.' : (vistaModal === 'sin_entrevista' ? 'Listado de estudiantes activos en el sistema que aún no pasaron entrevista.' : (vistaModal === 'con_entrevista' ? 'Postulantes entrevistados ubicados en el grado y sección al que pasan.' : 'Filtra por nivel y selecciona uno o varios grados al que postulan.'))"></p>
                                    </div>
                                </div>
                                <button type="button" @click="showConsolidadoModal = false" class="text-white/80 hover:text-white">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>
                            </div>

                            <!-- VISTA 0: MENÚ DE OPCIONES -->
                            <div x-show="vistaModal === 'menu'" class="p-6 space-y-3.5">
                                <!-- Opción 1: Sin Entrevista -->
                                <button type="button" @click="vistaModal = 'sin_entrevista'"
                                        class="w-full text-left p-4 rounded-xl border border-gray-200 hover:border-amber-400 hover:bg-amber-50/40 transition group flex items-start gap-3.5 shadow-sm">
                                    <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 group-hover:bg-amber-600 group-hover:text-white transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-sm text-gray-900 group-hover:text-amber-900">1. Estudiantes sin Entrevista</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800 uppercase">Pendientes</span>
                                        </div>
                                        <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                            Identifica a los estudiantes activos que no tuvieron entrevista en el sistema, con resumen numérico por grado general y sección y selector para separar en hojas.
                                        </p>
                                    </div>
                                    <svg class="w-5 h-5 text-gray-400 group-hover:text-amber-600 self-center shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </button>

                                <!-- Opción 2: Con Entrevista -->
                                <button type="button" @click="vistaModal = 'con_entrevista'"
                                        class="w-full text-left p-4 rounded-xl border border-gray-200 hover:border-emerald-500 hover:bg-emerald-50/40 transition group flex items-start gap-3.5 shadow-sm">
                                    <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 group-hover:bg-emerald-600 group-hover:text-white transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-sm text-gray-900 group-hover:text-emerald-900">2. Estudiantes con Entrevista</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 uppercase">Grado/Sec. Destino</span>
                                        </div>
                                        <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                            Descarga la nómina de quienes sí pasaron entrevista, ubicando las hojas y estudiantes automáticamente en el grado y sección al que pasan.
                                        </p>
                                    </div>
                                    <svg class="w-5 h-5 text-gray-400 group-hover:text-emerald-600 self-center shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </button>

                                <!-- Opción 3: Consolidado Estadístico -->
                                <button type="button" @click="vistaModal = 'consolidado'"
                                        class="w-full text-left p-4 rounded-xl border border-gray-200 hover:border-[#1F4E79] hover:bg-blue-50/40 transition group flex items-start gap-3.5 shadow-sm">
                                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-[#1F4E79] flex items-center justify-center shrink-0 group-hover:bg-[#1F4E79] group-hover:text-white transition">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-sm text-gray-900 group-hover:text-[#1F4E79]">3. Consolidado Estadístico Oficial</span>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-blue-100 text-[#1F4E79] uppercase">4 Hojas</span>
                                        </div>
                                        <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                                            Reporte estadístico completo (Consolidado General, Salud y Geografía, Ocupaciones y BD Consolidada) filtrado por nivel y grados.
                                        </p>
                                    </div>
                                    <svg class="w-5 h-5 text-gray-400 group-hover:text-[#1F4E79] self-center shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </button>
                            </div>

                            <div x-show="vistaModal === 'menu'" class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-end">
                                <button type="button" @click="showConsolidadoModal = false" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                    Cerrar
                                </button>
                            </div>

                            <!-- VISTA 1: ESTUDIANTES SIN ENTREVISTA -->
                            <form x-show="vistaModal === 'sin_entrevista'" method="GET" action="{{ route('admin.admision.reporte_sin_entrevista') }}"
                                  @submit="setTimeout(() => showConsolidadoModal = false, 400)">
                                <div class="p-6 space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Año de Entrevista a Evaluar</label>
                                            <select name="ano_postula" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79] font-semibold">
                                                @foreach($todosLosAnos as $anio)
                                                    <option value="{{ $anio }}" {{ $anoReporteDefault == $anio ? 'selected' : '' }}>Año {{ $anio }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Nivel Educativo</label>
                                            <select name="nivel" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79]">
                                                <option value="todos">Todos los Niveles</option>
                                                <option value="primaria">Solo Primaria</option>
                                                <option value="secundaria">Solo Secundaria</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Separación de Hojas (Libros) en Excel</label>
                                        <select name="agrupacion" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79] font-medium">
                                            <option value="grado_seccion" selected>Separar hojas por Grado y Sección (ej. 1ro Primaria - A, 1ro Primaria - B...)</option>
                                            <option value="grado">Separar hojas solo por Grado (ej. 1ro Primaria, 2do Primaria...)</option>
                                            <option value="unico">Un solo listado general (sin separar por aula)</option>
                                        </select>
                                        <p class="text-[11px] text-gray-500 mt-1">
                                            La primera hoja (<strong>Resumen General</strong>) siempre mostrará el cuadro con cantidades en números por grado general y sección.
                                        </p>
                                    </div>

                                    <div class="space-y-2.5 pt-1 bg-amber-50/60 border border-amber-100 rounded-xl p-3.5">
                                        <label class="flex items-start gap-2.5 cursor-pointer text-xs text-gray-700">
                                            <input type="hidden" name="incluir_borradores" value="0">
                                            <input type="checkbox" name="incluir_borradores" value="1" checked class="mt-0.5 rounded border-gray-300 text-[#1F4E79] focus:ring-[#1F4E79]">
                                            <span><strong>Incluir borradores En Progreso</strong> como pendientes (no tienen entrevista completada aún).</span>
                                        </label>
                                        <label class="flex items-start gap-2.5 cursor-pointer text-xs text-gray-700">
                                            <input type="hidden" name="excluir_quinto_sec" value="0">
                                            <input type="checkbox" name="excluir_quinto_sec" value="1" checked class="mt-0.5 rounded border-gray-300 text-[#1F4E79] focus:ring-[#1F4E79]">
                                            <span><strong>Excluir 5° de Secundaria</strong> al evaluar el año siguiente (estudiantes que egresan).</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-2">
                                    <button type="button" @click="vistaModal = 'menu'" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-100 transition">
                                        <span>← Regresar</span>
                                    </button>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="showConsolidadoModal = false" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                            Cancelar
                                        </button>
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-bold uppercase tracking-wider shadow-sm transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            <span>Descargar Excel</span>
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <!-- VISTA 2: ESTUDIANTES CON ENTREVISTA (GRADO Y SECCIÓN AL QUE PASAN) -->
                            <form x-show="vistaModal === 'con_entrevista'" method="GET" action="{{ route('admin.admision.reporte_con_entrevista') }}"
                                  @submit="setTimeout(() => showConsolidadoModal = false, 400)">
                                <div class="p-6 space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Año de Postulación</label>
                                            <select name="ano_postula" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79] font-semibold">
                                                @foreach($todosLosAnos as $anio)
                                                    <option value="{{ $anio }}" {{ $anoReporteDefault == $anio ? 'selected' : '' }}>Año {{ $anio }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Nivel Educativo</label>
                                            <select name="nivel" x-model="nivelConEntrevista" @change="gradoConEntrevista = 'todos'" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79]">
                                                <option value="todos">Todos los Niveles</option>
                                                <option value="primaria">Solo Primaria</option>
                                                <option value="secundaria">Solo Secundaria</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Grado al que Pasa</label>
                                            <select name="grado" x-model="gradoConEntrevista" class="w-full text-xs rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79]">
                                                <option value="todos">Todos los Grados</option>
                                                <template x-for="g in gradosParaConEntrevista" :key="'rep-' + g.nombre">
                                                    <option :value="g.nombre" x-text="g.nombre"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Estado Ficha</label>
                                            <select name="estado_filtro" class="w-full text-xs rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79]">
                                                <option value="completadas" selected>Solo Completadas</option>
                                                <option value="todas">Completadas + En Progreso</option>
                                                <option value="matriculados">Solo Ya Matriculados</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Conformidad</label>
                                            <select name="conformidad" class="w-full text-xs rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79]">
                                                <option value="todas" selected>Todas</option>
                                                <option value="CONFORME">Solo CONFORME</option>
                                                <option value="NO CONFORME">Solo NO CONFORME</option>
                                                <option value="PENDIENTE">Pendiente</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Separación de Hojas (Libros) en Excel</label>
                                        <select name="agrupacion" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79] font-medium">
                                            <option value="grado_seccion" selected>Separar hojas por Grado y Sección al que pasan (ej. 2do Primaria - B...)</option>
                                            <option value="grado">Separar hojas por Grado al que pasan</option>
                                            <option value="unico">Un solo listado general (sin separar por aula)</option>
                                        </select>
                                    </div>

                                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 leading-relaxed">
                                        <strong>Ubicación automática por promoción:</strong> Los estudiantes de continuidad y las hojas del Excel serán ubicados en el <strong>grado y sección destino al que pasan</strong> (y la hoja 1 mostrará el cuadro numérico por grado general y sección).
                                    </div>
                                </div>

                                <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-2">
                                    <button type="button" @click="vistaModal = 'menu'" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-100 transition">
                                        <span>← Regresar</span>
                                    </button>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="showConsolidadoModal = false" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                            Cancelar
                                        </button>
                                        <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold uppercase tracking-wider shadow-sm transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                            <span>Descargar Excel</span>
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <!-- VISTA 3: CONSOLIDADO ESTADÍSTICO OFICIAL -->
                            <form x-show="vistaModal === 'consolidado'" method="GET" action="{{ route('admin.admision.descargar_consolidado') }}"
                                  @submit="if (gradosSeleccionados.length > 0) { setTimeout(() => showConsolidadoModal = false, 400); } else { $event.preventDefault(); }">

                                <div class="p-6 space-y-5">
                                    <!-- Año de Postulación -->
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Año de Postulación</label>
                                        <select name="ano_postula" class="w-full text-sm rounded-lg border-gray-300 focus:border-[#1F4E79] focus:ring-[#1F4E79] font-semibold">
                                            <option value="todos" {{ $anoPostula === null ? 'selected' : '' }}>Todos los Años</option>
                                            @foreach($todosLosAnos as $anio)
                                                <option value="{{ $anio }}" {{ $anoPostula == $anio ? 'selected' : '' }}>Año {{ $anio }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Nivel -->
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Nivel Educativo</label>
                                        <div class="grid grid-cols-3 gap-2">
                                            <label class="cursor-pointer">
                                                <input type="radio" name="nivel" value="primaria" x-model="nivelConsolidado" @change="onNivelChange()" class="sr-only peer">
                                                <div class="text-center py-2 px-3 rounded-lg border border-gray-200 text-xs font-bold text-gray-700 peer-checked:border-[#1F4E79] peer-checked:bg-[#1F4E79]/10 peer-checked:text-[#1F4E79] transition">
                                                    Primaria
                                                </div>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" name="nivel" value="secundaria" x-model="nivelConsolidado" @change="onNivelChange()" class="sr-only peer">
                                                <div class="text-center py-2 px-3 rounded-lg border border-gray-200 text-xs font-bold text-gray-700 peer-checked:border-[#1F4E79] peer-checked:bg-[#1F4E79]/10 peer-checked:text-[#1F4E79] transition">
                                                    Secundaria
                                                </div>
                                            </label>
                                            <label class="cursor-pointer">
                                                <input type="radio" name="nivel" value="todos" x-model="nivelConsolidado" @change="onNivelChange()" class="sr-only peer">
                                                <div class="text-center py-2 px-3 rounded-lg border border-gray-200 text-xs font-bold text-gray-700 peer-checked:border-[#1F4E79] peer-checked:bg-[#1F4E79]/10 peer-checked:text-[#1F4E79] transition">
                                                    Todos
                                                </div>
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Grados (Múltiple) -->
                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">Grados al que Postulan</label>
                                            <div class="flex flex-wrap gap-1.5">
                                                <button type="button" @click="seleccionarTodos()" class="text-[11px] font-semibold px-2 py-0.5 rounded bg-gray-100 hover:bg-gray-200 text-gray-700 transition">
                                                    Todos
                                                </button>
                                                <button type="button" @click="gradosSeleccionados = ['1°']" class="text-[11px] font-semibold px-2 py-0.5 rounded bg-blue-50 hover:bg-blue-100 text-blue-700 transition">
                                                    Solo 1°
                                                </button>
                                                <button type="button" x-show="nivelConsolidado !== 'secundaria'" @click="gradosSeleccionados = ['2°', '3°', '4°', '5°', '6°']" class="text-[11px] font-semibold px-2 py-0.5 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-700 transition">
                                                    2° a 6°
                                                </button>
                                                <button type="button" x-show="nivelConsolidado === 'secundaria'" @click="gradosSeleccionados = ['2°', '3°', '4°', '5°']" class="text-[11px] font-semibold px-2 py-0.5 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-700 transition">
                                                    2° a 5°
                                                </button>
                                                <button type="button" @click="gradosSeleccionados = []" class="text-[11px] font-semibold px-2 py-0.5 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 transition">
                                                    Limpiar
                                                </button>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                            <template x-for="item in gradosActuales" :key="nivelConsolidado + '-' + item.val">
                                                <label class="flex items-center gap-2 p-2.5 rounded-lg border cursor-pointer transition"
                                                       :class="gradosSeleccionados.includes(item.val) ? 'border-[#1F4E79] bg-blue-50/70 text-[#1F4E79]' : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'">
                                                    <input type="checkbox"
                                                           name="grados[]"
                                                           :value="item.val"
                                                           x-model="gradosSeleccionados"
                                                           class="rounded border-gray-300 text-[#1F4E79] focus:ring-[#1F4E79]">
                                                    <span class="text-xs font-bold" x-text="item.label"></span>
                                                </label>
                                            </template>
                                        </div>

                                        <p x-show="gradosSeleccionados.length === 0" x-cloak class="mt-2 text-xs text-red-600 font-medium">
                                            Selecciona al menos un grado para generar el consolidado.
                                        </p>
                                    </div>
                                </div>

                                <div class="px-6 py-3.5 bg-gray-50 border-t border-gray-100 flex items-center justify-between gap-2">
                                    <button type="button" @click="vistaModal = 'menu'" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-100 transition">
                                        <span>← Regresar</span>
                                    </button>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="showConsolidadoModal = false" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                                            Cancelar
                                        </button>
                                        <button type="submit"
                                                :disabled="gradosSeleccionados.length === 0"
                                                class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#1F4E79] hover:bg-[#163a5c] disabled:bg-gray-300 text-white rounded-lg text-xs font-bold uppercase tracking-wider shadow-sm transition">
                                            <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                            <span>Descargar Excel</span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

