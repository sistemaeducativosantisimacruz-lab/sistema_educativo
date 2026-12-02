<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Configuración - Credenciales de Usuarios') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{
        activeTab: @js($activeTab),
        showPasswordModal: false,
        sendingCode: false,
        codeSent: false,
        showPass: false,
        showPassConfirm: false,
        targetUser: { id: null, name: '', dni: '', email: '', has_email: false, tab: @js($activeTab) },
        newPassword: '',
        newPasswordConfirm: '',
        mustChangePassword: false,
        abrirModalPassword(user) {
            this.targetUser = user;
            this.codeSent = false;
            this.sendingCode = false;
            this.showPass = false;
            this.showPassConfirm = false;
            this.newPassword = '';
            this.newPasswordConfirm = '';
            this.mustChangePassword = false;
            this.showPasswordModal = true;
        },
        usarDniComoClave() {
            if (!this.targetUser.dni || this.targetUser.dni === '—') return;
            this.newPassword = this.targetUser.dni;
            this.newPasswordConfirm = this.targetUser.dni;
            this.mustChangePassword = true;
        },
        async enviarCodigoAdmin() {
            if (!this.targetUser.id || this.sendingCode) return;
            this.sendingCode = true;
            try {
                const res = await fetch('{{ route('admin.credenciales.enviar-codigo') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ user_id: this.targetUser.id })
                });
                const data = await res.json();
                if (res.ok && data.message) {
                    this.codeSent = true;
                    Swal.fire({
                        icon: 'success',
                        title: '¡Código Enviado!',
                        text: data.message,
                        confirmButtonColor: '#4f46e5'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo enviar',
                        text: data.error || data.message || 'Ocurrió un error al enviar el código.',
                        confirmButtonColor: '#d33'
                    });
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error de red',
                    text: 'No se pudo conectar con el servidor.',
                    confirmButtonColor: '#d33'
                });
            } finally {
                this.sendingCode = false;
            }
        }
    }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="mb-6">
                <h3 class="text-2xl font-bold text-gray-800">Credenciales de Acceso</h3>
                <p class="text-gray-600 text-sm">Consulta DNI, nombres, usuario y contraseña de acceso por tipo de integrante. Para restablecer la contraseña de cualquier usuario se enviará un código de autorización a tu correo de administrador.</p>
            </div>

            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative shadow-sm" role="alert">
                    <span class="block sm:inline font-medium">{{ session('success') }}</span>
                </div>
            @endif

            @if(!$adminCorreoValido)
                <div class="mb-6 bg-amber-50 border border-amber-300 text-amber-900 px-4 py-3 rounded-lg shadow-sm text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <strong class="font-bold">Correo de administrador no verificado:</strong>
                        Para poder recibir códigos de verificación y cambiar contraseñas de usuarios, debes configurar y verificar un correo electrónico real en tu perfil.
                    </div>
                    <a href="{{ route('profile.edit') }}" class="shrink-0 bg-amber-600 hover:bg-amber-700 text-white font-bold px-4 py-2 rounded-md text-xs transition text-center">
                        Ir a Mi Perfil
                    </a>
                </div>
            @endif

            {{-- ─── Pestañas de Navegación (4 Secciones) ─────────────────────────────── --}}
            <div class="flex flex-wrap border-b border-gray-200 mb-6 bg-white rounded-t-lg shadow-sm px-4 pt-2 gap-1">
                <button type="button"
                    @click="activeTab = 'docentes'"
                    :class="activeTab === 'docentes' ? 'border-yellow-600 text-yellow-700 font-bold bg-yellow-50/50' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium'"
                    class="flex items-center gap-2 py-3 px-5 border-b-2 text-sm transition rounded-t-md">
                    <span>Plana Docente</span>
                    <span class="px-2 py-0.5 text-xs rounded-full bg-gray-100 text-gray-700 font-semibold">{{ $docentes->total() }}</span>
                </button>
                <button type="button"
                    @click="activeTab = 'directivos'"
                    :class="activeTab === 'directivos' ? 'border-indigo-600 text-indigo-700 font-bold bg-indigo-50/50' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium'"
                    class="flex items-center gap-2 py-3 px-5 border-b-2 text-sm transition rounded-t-md">
                    <span>Equipo Directivo</span>
                    <span class="px-2 py-0.5 text-xs rounded-full bg-indigo-100 text-indigo-800 font-semibold">{{ $directivos->total() }}</span>
                </button>
                <button type="button"
                    @click="activeTab = 'personal'"
                    :class="activeTab === 'personal' ? 'border-teal-600 text-teal-700 font-bold bg-teal-50/50' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium'"
                    class="flex items-center gap-2 py-3 px-5 border-b-2 text-sm transition rounded-t-md">
                    <span>Otro Personal</span>
                    <span class="px-2 py-0.5 text-xs rounded-full bg-teal-100 text-teal-800 font-semibold">{{ $personalApoyo->total() }}</span>
                </button>
                <button type="button"
                    @click="activeTab = 'estudiantes'"
                    :class="activeTab === 'estudiantes' ? 'border-sky-600 text-sky-700 font-bold bg-sky-50/50' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 font-medium'"
                    class="flex items-center gap-2 py-3 px-5 border-b-2 text-sm transition rounded-t-md">
                    <span>Estudiantes</span>
                    <span class="px-2 py-0.5 text-xs rounded-full bg-sky-100 text-sky-800 font-semibold">{{ $estudiantes->total() }}</span>
                </button>
            </div>

            {{-- ─── Tab 1: Plana Docente ─────────────────────────────── --}}
            <div x-show="activeTab === 'docentes'" x-cloak>
                @include('admin.credenciales.partials.tabla_usuarios', [
                    'tabKey' => 'docentes',
                    'titulo' => 'Plana Docente',
                    'searchParam' => 'search_docentes',
                    'registros' => $docentes,
                ])
            </div>

            {{-- ─── Tab 2: Equipo Directivo ──────────────────────────── --}}
            <div x-show="activeTab === 'directivos'" x-cloak>
                @include('admin.credenciales.partials.tabla_usuarios', [
                    'tabKey' => 'directivos',
                    'titulo' => 'Equipo Directivo',
                    'searchParam' => 'search_directivos',
                    'registros' => $directivos,
                ])
            </div>

            {{-- ─── Tab 3: Otro Personal (Personal de Apoyo) ─────────── --}}
            <div x-show="activeTab === 'personal'" x-cloak>
                @include('admin.credenciales.partials.tabla_usuarios', [
                    'tabKey' => 'personal',
                    'titulo' => 'Otro Personal',
                    'searchParam' => 'search_personal',
                    'registros' => $personalApoyo,
                ])
            </div>

            {{-- ─── Tab 4: Estudiantes ───────────────────────────────── --}}
            <div x-show="activeTab === 'estudiantes'" x-cloak>
                @include('admin.credenciales.partials.tabla_usuarios', [
                    'tabKey' => 'estudiantes',
                    'titulo' => 'Estudiantes',
                    'searchParam' => 'search_estudiantes',
                    'registros' => $estudiantes,
                ])
            </div>
        </div>

        {{-- ─── Modal: Cambiar Contraseña con Código al Correo del Administrador ─── --}}
        <div x-show="showPasswordModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-cred-password" role="dialog" aria-modal="true" x-cloak>
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="showPasswordModal"
                     x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="showPasswordModal = false" aria-hidden="true"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div x-show="showPasswordModal"
                     x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">

                    <div class="bg-white px-5 pt-5 pb-4 sm:p-6 border-b">
                        <div class="flex items-center gap-3 mb-3">
                            <div class="p-2 bg-amber-100 text-amber-700 rounded-lg">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900" id="modal-cred-password">Cambiar Contraseña de Usuario</h3>
                                <p class="text-xs text-gray-500">Autorización mediante código enviado al correo del administrador.</p>
                            </div>
                        </div>

                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 mb-4 text-xs">
                            <div class="font-bold text-gray-800 text-sm" x-text="targetUser.name"></div>
                            <div class="text-gray-600 mt-0.5">DNI / Usuario: <span class="font-mono font-semibold" x-text="targetUser.dni"></span></div>
                            <div class="text-gray-600 mt-0.5">Correo de la cuenta: <span :class="targetUser.has_email ? 'text-emerald-700 font-semibold' : 'text-amber-700 font-semibold'" x-text="targetUser.email"></span></div>
                        </div>

                        <form :action="'{{ url('admin/credenciales') }}/' + targetUser.id + '/password'" method="POST" id="credencialesPasswordForm" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="tab" :value="targetUser.tab">
                            <input type="hidden" name="_target_user_id" :value="targetUser.id">
                            <input type="hidden" name="_target_user_name" :value="targetUser.name">
                            <input type="hidden" name="_target_user_dni" :value="targetUser.dni">
                            <input type="hidden" name="_target_user_email" :value="targetUser.email">
                            <input type="hidden" name="_target_user_has_email" :value="targetUser.has_email ? '1' : '0'">

                            <div>
                                <label for="cred_codigo" class="block text-sm font-bold text-gray-700">
                                    Código de Verificación (Correo del Administrador) *
                                </label>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Se enviará a: <strong class="text-gray-700">{{ $admin->email }}</strong>
                                </p>
                                <div class="flex mt-1.5 gap-2">
                                    <input type="text"
                                           id="cred_codigo"
                                           name="codigo"
                                           value="{{ old('codigo') }}"
                                           required
                                           maxlength="6"
                                           placeholder="Ej. 123456"
                                           class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono">
                                    <button type="button"
                                            @click="enviarCodigoAdmin()"
                                            :disabled="sendingCode || {{ $adminCorreoValido ? 'false' : 'true' }}"
                                            class="shrink-0 inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-300 text-white font-bold text-xs uppercase rounded-md shadow-sm transition">
                                        <span x-show="!sendingCode && !codeSent">Enviar Código</span>
                                        <span x-show="sendingCode" x-cloak>Enviando...</span>
                                        <span x-show="!sendingCode && codeSent" x-cloak>Reenviar</span>
                                    </button>
                                </div>
                                @if($errors->credencialesPassword->has('codigo'))
                                    <p class="text-red-600 text-xs mt-1 font-medium">{{ $errors->credencialesPassword->first('codigo') }}</p>
                                @endif
                                <p x-show="codeSent" x-cloak class="text-xs text-emerald-700 mt-1 font-medium">
                                    Código enviado. Ingresa los 6 dígitos recibidos para autorizar el cambio.
                                </p>
                            </div>

                            <div>
                                <div class="flex items-center justify-between">
                                    <label for="cred_password" class="block text-sm font-bold text-gray-700">Nueva Contraseña *</label>
                                    <button type="button"
                                            @click="usarDniComoClave()"
                                            x-show="targetUser.dni && targetUser.dni.length >= 8"
                                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 underline">
                                        Usar DNI (<span x-text="targetUser.dni"></span>)
                                    </button>
                                </div>
                                <div class="relative mt-1">
                                    <input :type="showPass ? 'text' : 'password'"
                                           id="cred_password"
                                           name="password"
                                           x-model="newPassword"
                                           required
                                           minlength="8"
                                           autocomplete="new-password"
                                           placeholder="Mínimo 8 caracteres"
                                           class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 pr-16">
                                    <button type="button" @click="showPass = !showPass"
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs font-semibold text-gray-500 hover:text-gray-700">
                                        <span x-text="showPass ? 'Ocultar' : 'Ver'"></span>
                                    </button>
                                </div>
                                @if($errors->credencialesPassword->has('password'))
                                    <p class="text-red-600 text-xs mt-1 font-medium">{{ $errors->credencialesPassword->first('password') }}</p>
                                @endif
                            </div>

                            <div>
                                <label for="cred_password_confirmation" class="block text-sm font-bold text-gray-700">Confirmar Nueva Contraseña *</label>
                                <div class="relative mt-1">
                                    <input :type="showPassConfirm ? 'text' : 'password'"
                                           id="cred_password_confirmation"
                                           name="password_confirmation"
                                           x-model="newPasswordConfirm"
                                           required
                                           minlength="8"
                                           autocomplete="new-password"
                                           class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 pr-16">
                                    <button type="button" @click="showPassConfirm = !showPassConfirm"
                                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs font-semibold text-gray-500 hover:text-gray-700">
                                        <span x-text="showPassConfirm ? 'Ocultar' : 'Ver'"></span>
                                    </button>
                                </div>
                            </div>

                            <label class="inline-flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                                <input type="checkbox"
                                       name="must_change_password"
                                       value="1"
                                       x-model="mustChangePassword"
                                       class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span>Solicitar al usuario cambiar su contraseña en su próximo inicio de sesión</span>
                            </label>
                        </form>
                    </div>

                    <div class="bg-gray-50 px-5 py-3 sm:flex sm:flex-row-reverse gap-2">
                        <button type="submit" form="credencialesPasswordForm"
                                class="w-full sm:w-auto inline-flex justify-center rounded-md border border-transparent shadow-sm px-5 py-2 bg-amber-600 hover:bg-amber-700 text-sm font-bold text-white transition">
                            Confirmar Cambio de Contraseña
                        </button>
                        <button type="button" @click="showPasswordModal = false"
                                class="mt-2 sm:mt-0 w-full sm:w-auto inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                            Cancelar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($errors->credencialesPassword->any() && old('_target_user_id'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const root = document.querySelector('[x-data]');
                if (root && root._x_dataStack) {
                    const st = root._x_dataStack[0];
                    st.abrirModalPassword(@js([
                        'id' => old('_target_user_id'),
                        'name' => old('_target_user_name', ''),
                        'dni' => old('_target_user_dni', ''),
                        'email' => old('_target_user_email', 'Sin correo registrado'),
                        'has_email' => old('_target_user_has_email') === '1',
                        'tab' => old('tab', $activeTab),
                    ]));
                    st.codeSent = true;
                }
            });
        </script>
    @endif
</x-app-layout>
