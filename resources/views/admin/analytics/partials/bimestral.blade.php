<div class="space-y-6">

    <!-- Encabezado de la Sección Frecuencias de Logro por Competencia (Captura 4) -->
    <div>
        <h3 class="text-2xl font-bold text-slate-900 tracking-tight">Frecuencias de logro por competencia</h3>
        <p class="text-sm text-slate-500 mt-1">
            {{ $secciones->firstWhere('id', $gradoSeccionId)?->grado?->nombre ?? '' }} {{ $secciones->firstWhere('id', $gradoSeccionId)?->seccion?->nombre ?? '' }} 
            · {{ $cursos->firstWhere('id', $cursoId)?->nombre ?? 'Matemática' }} 
            · Bimestre {{ $bimestres->firstWhere('id', $bimestreId)?->numero ?? 1 }} 
            · Niveles oficiales de logro CNEB
        </p>
    </div>

    <!-- 4 Tarjetas Resumen con Fondo a Color Sólido (Captura 4) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Tarjeta C: En Inicio -->
        <div class="bg-[#b91c1c] text-white rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="text-3xl font-black tracking-tight">
                    {{ $resumenGlobal['C']['cantidad'] ?? 0 }} · {{ $resumenGlobal['C']['porcentaje'] ?? 0 }} %
                </div>
                <div class="text-xs font-semibold text-red-100 mt-1">
                    C · En inicio
                </div>
            </div>
        </div>

        <!-- Tarjeta B: En Proceso -->
        <div class="bg-[#f59e0b] text-gray-900 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="text-3xl font-black tracking-tight text-gray-900">
                    {{ $resumenGlobal['B']['cantidad'] ?? 0 }} · {{ $resumenGlobal['B']['porcentaje'] ?? 0 }} %
                </div>
                <div class="text-xs font-bold text-gray-800 mt-1">
                    B · En proceso
                </div>
            </div>
        </div>

        <!-- Tarjeta A: Logro Esperado -->
        <div class="bg-[#0f766e] text-white rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="text-3xl font-black tracking-tight">
                    {{ $resumenGlobal['A']['cantidad'] ?? 0 }} · {{ $resumenGlobal['A']['porcentaje'] ?? 0 }} %
                </div>
                <div class="text-xs font-semibold text-teal-100 mt-1">
                    A · Logro esperado
                </div>
            </div>
        </div>

        <!-- Tarjeta AD: Logro Destacado -->
        <div class="bg-[#1e40af] text-white rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div>
                <div class="text-3xl font-black tracking-tight">
                    {{ $resumenGlobal['AD']['cantidad'] ?? 0 }} · {{ $resumenGlobal['AD']['porcentaje'] ?? 0 }} %
                </div>
                <div class="text-xs font-semibold text-blue-100 mt-1">
                    AD · Logro destacado
                </div>
            </div>
        </div>

    </div>

    <!-- Tabla Consolidada de Competencias (Captura 4) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 md:p-8">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead>
                    <tr class="text-xs font-semibold text-slate-400">
                        <th scope="col" class="pb-3 text-left font-medium text-slate-500">Competencia</th>
                        <th scope="col" class="pb-3 text-center font-medium text-slate-500 px-3 w-28">C (f · %)</th>
                        <th scope="col" class="pb-3 text-center font-medium text-slate-500 px-3 w-28">B (f · %)</th>
                        <th scope="col" class="pb-3 text-center font-medium text-slate-500 px-3 w-28">A (f · %)</th>
                        <th scope="col" class="pb-3 text-center font-medium text-slate-500 px-3 w-28">AD (f · %)</th>
                        <th scope="col" class="pb-3 text-center font-medium text-slate-500 px-3 w-20">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @php
                        $umbral = config('analitica.umbral_alerta_riesgo', 40.0);
                        $hayDatosReales = !empty($datos);
                    @endphp

                    @if($hayDatosReales)
                        @foreach($datos as $cId => $area)
                            @foreach($area['competencias'] as $compNombre => $compData)
                                @php
                                    $riesgo = ($compData['porcentajes']['C'] ?? 0) + ($compData['porcentajes']['B'] ?? 0);
                                    $esAlerta = $riesgo > $umbral;
                                @endphp
                                <tr class="{{ $esAlerta ? 'bg-[#fef3c7] font-bold text-slate-900' : 'hover:bg-slate-50' }} transition-colors">
                                    <td class="py-3.5 pr-4 text-slate-800 {{ $esAlerta ? 'font-bold' : 'font-normal' }}">
                                        {{ $compNombre }}
                                    </td>
                                    <td class="py-3.5 px-3 text-center font-mono">
                                        {{ $compData['C'] }} · {{ $compData['porcentajes']['C'] }}
                                    </td>
                                    <td class="py-3.5 px-3 text-center font-mono">
                                        {{ $compData['B'] }} · {{ $compData['porcentajes']['B'] }}
                                    </td>
                                    <td class="py-3.5 px-3 text-center font-mono">
                                        {{ $compData['A'] }} · {{ $compData['porcentajes']['A'] }}
                                    </td>
                                    <td class="py-3.5 px-3 text-center font-mono">
                                        {{ $compData['AD'] }} · {{ $compData['porcentajes']['AD'] }}
                                    </td>
                                    <td class="py-3.5 px-3 text-center font-mono font-medium">
                                        {{ $compData['total'] }}
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center text-slate-500">
                                <svg class="w-10 h-10 text-slate-300 mx-auto mb-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                <p class="text-sm font-semibold text-slate-700">Sin calificaciones registradas</p>
                                <p class="text-xs text-slate-400 mt-1">
                                    Aún no existen notas en el {{ $bimestres->firstWhere('id', $bimestreId)?->numero ?? 1 }}° Bimestre para el área y sección seleccionados.
                                </p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <!-- Nota al pie exacta a la Captura 4 -->
        <p class="text-xs text-slate-500 mt-5 pt-3 border-t border-slate-100">
            Fila resaltada: C + B superan el {{ $umbral ?? 40 }} % de la sección.
        </p>
    </div>

</div>
