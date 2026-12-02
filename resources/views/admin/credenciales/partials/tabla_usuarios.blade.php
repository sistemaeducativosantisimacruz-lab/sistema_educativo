{{-- Tabla reutilizable de credenciales para Docentes, Directivos y Estudiantes --}}
<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200 mb-4">
    <div class="p-4">
        <form action="{{ route('admin.credenciales.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3 items-end">
            <input type="hidden" name="tab" value="{{ $tabKey }}">
            <div class="flex-1 w-full">
                <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Buscar en {{ $titulo }}</label>
                <input type="text"
                       name="{{ $searchParam }}"
                       value="{{ request($searchParam) }}"
                       placeholder="Buscar por DNI o apellidos y nombres..."
                       class="w-full text-sm border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <div class="flex gap-2 w-full sm:w-auto">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded text-sm transition flex-1 sm:flex-none">
                    Buscar
                </button>
                <a href="{{ route('admin.credenciales.index', ['tab' => $tabKey]) }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold py-2 px-3 rounded text-sm transition text-center">
                    Limpiar
                </a>
            </div>
        </form>
    </div>
</div>

<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg border border-gray-200">
    @if($registros->isEmpty())
        <div class="text-center py-12 text-gray-500 bg-gray-50">
            <p class="font-bold text-gray-700 text-base">No se encontraron registros en {{ $titulo }}</p>
            <p class="text-xs text-gray-500 mt-1">Intenta ajustar o limpiar el filtro de búsqueda.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">DNI</th>
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nombres y Apellidos</th>
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Usuario</th>
                        <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Contraseña</th>
                        <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($registros as $item)
                        @php
                            $u = $item->user;
                            $dniVal = $item->dni ?? $u?->dni ?? '—';
                            $nombreCompleto = $tabKey === 'directivos'
                                ? trim(($item->apellidos ?? '') . ', ' . ($item->nombres ?? ''))
                                : trim(($item->apellido_paterno ?? '') . ' ' . ($item->apellido_materno ?? '') . ', ' . ($item->nombres ?? ''));
                            $detalleExtra = match ($tabKey) {
                                'docentes' => ucfirst($item->nivel ?? '—') . ' · ' . ucfirst($item->tipo ?? '—'),
                                'directivos' => $item->cargo ?? 'Directivo',
                                'personal' => (\App\Models\PersonalApoyo::CARGOS[$item->cargo] ?? $item->cargo ?? 'Personal de Apoyo') . ($item->activo ? '' : ' · Retirado'),
                                'estudiantes' => $item->codigo_estudiante ? 'Código: ' . $item->codigo_estudiante : 'Estudiante',
                                default => '',
                            };
                            $tieneCorreo = $u ? \App\Http\Controllers\Admin\CredencialesController::esCorreoReal($u->email, $u->dni ?? $dniVal) : false;
                            $tieneClaveInicial = $u && $u->must_change_password && !empty($u->dni ?? $item->dni);
                            $claveVisible = $u?->dni ?? $item->dni ?? '';
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap font-mono font-semibold text-gray-800">
                                {{ $dniVal }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-gray-900">{{ $nombreCompleto }}</div>
                                <div class="text-xs text-gray-500">{{ $detalleExtra }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($u)
                                    <div class="font-mono text-gray-800 font-semibold">{{ $u->dni ?: $u->email }}</div>
                                    @if($tieneCorreo)
                                        <div class="text-xs text-emerald-700 flex items-center gap-1 mt-0.5">
                                            <span>{{ $u->email }}</span>
                                            @if($u->hasVerifiedEmail())
                                                <span class="px-1.5 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800 rounded">Verificado</span>
                                            @else
                                                <span class="px-1.5 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-800 rounded">Sin verificar</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="inline-block mt-0.5 px-2 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 rounded">
                                            Sin correo registrado
                                        </span>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400 italic">Sin usuario vinculado</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if(!$u)
                                    <span class="text-xs text-gray-400 italic">—</span>
                                @elseif($tieneClaveInicial)
                                    <div x-data="{ reveal: false }" class="flex items-center gap-2">
                                        <span class="font-mono text-sm font-semibold text-gray-800"
                                              x-text="reveal ? @js($claveVisible) : '••••••••'"></span>
                                        <button type="button"
                                                @click="reveal = !reveal"
                                                class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 bg-indigo-50 hover:bg-indigo-100 px-2 py-0.5 rounded border border-indigo-200 transition"
                                                x-text="reveal ? 'Ocultar' : 'Ver'"></button>
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-sky-50 text-sky-700 border border-sky-200">
                                            Inicial (DNI)
                                        </span>
                                    </div>
                                @else
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-sm text-gray-500">••••••••</span>
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-gray-100 text-gray-600 border border-gray-200"
                                              title="La contraseña ya fue cambiada por el usuario y está cifrada por seguridad.">
                                            Personalizada (cifrada)
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                @if($u)
                                    <button type="button"
                                            @click="abrirModalPassword(@js([
                                                'id' => $u->id,
                                                'name' => $nombreCompleto,
                                                'dni' => $dniVal,
                                                'email' => $tieneCorreo ? $u->email : 'Sin correo registrado',
                                                'has_email' => $tieneCorreo,
                                                'tab' => $tabKey,
                                            ]))"
                                            class="inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold px-3 py-1.5 rounded border border-amber-300 transition shadow-sm text-xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                        Cambiar Contraseña
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400 italic">No disponible</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t">
            {{ $registros->links() }}
        </div>
    @endif
</div>
