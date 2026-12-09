<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Historial Académico y Egresados') }}
            </h2>
            <a href="{{ route('admin.estudiantes.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                ← Volver a Estudiantes del Año Activo
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- KPIs Históricos -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Histórico</p>
                        <p class="text-2xl font-black text-gray-900 mt-1">{{ $totalRegistrados }}</p>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Egresados (5to Sec.)</p>
                        <p class="text-2xl font-black text-purple-700 mt-1">{{ $totalEgresados }}</p>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-700 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Activos / Matriculados</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $totalActivos }}</p>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-100 flex items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Retirados</p>
                        <p class="text-2xl font-black text-gray-600 mt-1">{{ $totalRetirados }}</p>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center font-bold">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    </div>
                </div>
            </div>

            <!-- Filtros de Búsqueda Histórica -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200">
                <form method="GET" action="{{ route('admin.historial.index') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                    <div class="lg:col-span-2">
                        <label for="search" class="block text-xs font-bold text-gray-600 uppercase mb-1">Buscar por DNI, Código o Nombres y Apellidos</label>
                        <input type="text" name="search" id="search" value="{{ $search }}"
                               placeholder="Ej. 74839201 o García Nuñez..."
                               class="w-full text-sm rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="estado" class="block text-xs font-bold text-gray-600 uppercase mb-1">Estado</label>
                        <select name="estado" id="estado" class="w-full text-sm rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="" {{ $estado === '' ? 'selected' : '' }}>Todos</option>
                            <option value="egresado" {{ $estado === 'egresado' ? 'selected' : '' }}>Egresados (5to Sec.)</option>
                            <option value="activo" {{ $estado === 'activo' ? 'selected' : '' }}>Activos / Matriculados</option>
                            <option value="retirado" {{ $estado === 'retirado' ? 'selected' : '' }}>Retirados</option>
                        </select>
                    </div>

                    <div>
                        <label for="ano_egreso" class="block text-xs font-bold text-gray-600 uppercase mb-1">Año de Egreso</label>
                        <select name="ano_egreso" id="ano_egreso" class="w-full text-sm rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Cualquier año</option>
                            @foreach($anosLectivos as $al)
                                <option value="{{ $al->anio }}" {{ (string) $anoEgreso === (string) $al->anio ? 'selected' : '' }}>
                                    Egresado {{ $al->anio }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="w-full py-2 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold transition shadow-sm">
                            Buscar
                        </button>
                        <a href="{{ route('admin.historial.index') }}" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold transition" title="Limpiar filtros">
                            ↺
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tabla de Resultados -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                @if($estudiantes->isEmpty())
                    <div class="p-12 text-center text-gray-500">
                        <p class="font-semibold text-base text-gray-700">No se encontraron estudiantes con esos criterios.</p>
                        <p class="text-xs text-gray-500 mt-1">Intenta buscar por DNI, nombres, apellidos o limpia los filtros.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-xs font-bold text-gray-600 uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3 text-left">DNI / Cód.</th>
                                    <th class="px-5 py-3 text-left">Estudiante</th>
                                    <th class="px-5 py-3 text-left">Años Cursados (Trayectoria)</th>
                                    <th class="px-5 py-3 text-center">Estado Actual</th>
                                    <th class="px-5 py-3 text-center">Entrevistas</th>
                                    <th class="px-5 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($estudiantes as $est)
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <div class="font-mono font-bold text-gray-900">{{ $est->dni }}</div>
                                            @if($est->codigo_estudiante)
                                                <div class="text-xs text-gray-500 font-mono">{{ $est->codigo_estudiante }}</div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4">
                                            <div class="font-bold text-gray-900">
                                                {{ $est->apellido_paterno }} {{ $est->apellido_materno }}, {{ $est->nombres }}
                                            </div>
                                            <div class="text-xs text-gray-500 mt-0.5">
                                                {{ $est->apoderado ? 'Apoderado: ' . $est->apoderado->nombres . ' ' . $est->apoderado->apellido_paterno : 'Sin apoderado registrado' }}
                                            </div>
                                        </td>
                                        <td class="px-5 py-4">
                                            @if($est->matriculas->isEmpty())
                                                <span class="text-xs text-gray-400 italic">Sin matrículas registradas</span>
                                            @else
                                                <div class="flex flex-wrap gap-1.5">
                                                    @foreach($est->matriculas as $mat)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium border {{ $mat->estado === 'egresado' ? 'bg-purple-50 text-purple-800 border-purple-200' : ($mat->estado === 'retirado' ? 'bg-gray-100 text-gray-600 border-gray-300' : 'bg-indigo-50 text-indigo-800 border-indigo-200') }}">
                                                            <strong>{{ $mat->anoLectivo?->anio }}:</strong>
                                                            {{ $mat->gradoSeccion?->grado?->nombre }} {{ $mat->gradoSeccion?->seccion?->nombre }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            @if($est->estado === 'egresado')
                                                <span class="px-2.5 py-1 inline-flex text-xs font-bold rounded-full bg-purple-100 text-purple-800 border border-purple-200">
                                                    Egresado
                                                </span>
                                            @elseif($est->estado === 'retirado')
                                                <span class="px-2.5 py-1 inline-flex text-xs font-bold rounded-full bg-gray-200 text-gray-700">
                                                    Retirado
                                                </span>
                                            @else
                                                <span class="px-2.5 py-1 inline-flex text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                                                    Activo / Matriculado
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-4 text-center whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $est->total_entrevistas > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-gray-100 text-gray-500' }}">
                                                {{ $est->total_entrevistas }} ficha(s)
                                            </span>
                                        </td>
                                        <td class="px-5 py-4 text-right whitespace-nowrap">
                                            <a href="{{ route('admin.historial.show', $est) }}"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm transition">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                                Ver Historial y Libretas
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($estudiantes->hasPages())
                        <div class="px-5 py-3 border-t border-gray-200 bg-gray-50">
                            {{ $estudiantes->links() }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
