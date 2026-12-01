<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthSplitLayout from './AuthSplitLayout.vue';

const props = defineProps({
    email: String,
    token: String,
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const showPassword = ref(false);
const showPasswordConfirm = ref(false);

const translateError = (msg) => {
    if (!msg) return '';
    if (msg.includes('token is invalid')) {
        return 'El enlace de restablecimiento es inválido o ha expirado. Solicita uno nuevo.';
    }
    if (msg.includes("can't find a user")) {
        return 'No encontramos ningún usuario registrado con ese correo electrónico.';
    }
    if (msg.includes('confirmation does not match')) {
        return 'La confirmación de la contraseña no coincide.';
    }
    if (msg.includes('at least 8 characters')) {
        return 'La contraseña debe tener al menos 8 caracteres.';
    }
    return msg;
};

const submit = () => {
    form.post(route('password.update'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Restablecer Contraseña — Panel Administrativo IETA" />

    <AuthSplitLayout>
        <div>
            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                Restablecer Contraseña
            </h2>
            <p class="text-[14.5px] text-slate-600 font-medium mt-1.5">
                Ingresa tu nueva contraseña para recuperar el acceso a tu cuenta.
            </p>
        </div>

        <div class="mt-4 rounded-xl bg-indigo-50/80 border border-indigo-200/70 p-3.5 text-[13px] text-slate-700 space-y-1">
            <p class="font-bold text-[#35449F]">Requisitos de la nueva contraseña:</p>
            <ul class="list-disc list-inside space-y-0.5 font-medium">
                <li>Debe tener al menos <b>8 caracteres</b>.</li>
                <li>Se recomienda combinar letras mayúsculas, minúsculas y números.</li>
                <li>Ambos campos de contraseña deben coincidir exactamente.</li>
            </ul>
        </div>

        <form class="mt-6 space-y-5" @submit.prevent="submit">
            <div>
                <label for="email" class="block text-[15px] font-bold text-slate-900 mb-1.5">
                    Correo Electrónico
                </label>
                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    required
                    autofocus
                    autocomplete="username"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] font-medium text-slate-900 focus:border-[#35449F] focus:outline-none focus:ring-4 focus:ring-[#35449F]/10 transition duration-150 shadow-2xs"
                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/10': form.errors.email }"
                />
                <p v-if="form.errors.email" class="mt-1.5 text-[13.5px] font-semibold text-red-600">
                    {{ translateError(form.errors.email) }}
                </p>
            </div>

            <div>
                <label for="password" class="block text-[15px] font-bold text-slate-900 mb-1.5">
                    Nueva Contraseña
                </label>
                <div class="relative">
                    <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="Mínimo 8 caracteres"
                        class="w-full rounded-xl border border-slate-300 bg-white pl-4 pr-11 py-3 text-[15px] font-medium text-slate-900 focus:border-[#35449F] focus:outline-none focus:ring-4 focus:ring-[#35449F]/10 transition duration-150 shadow-2xs"
                        :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/10': form.errors.password }"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 focus:outline-none transition cursor-pointer"
                        title="Mostrar u ocultar contraseña"
                    >
                        <svg v-if="!showPassword" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                        </svg>
                        <svg v-else class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
                <p v-if="form.errors.password" class="mt-1.5 text-[13.5px] font-semibold text-red-600">
                    {{ translateError(form.errors.password) }}
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-[15px] font-bold text-slate-900 mb-1.5">
                    Confirmar Nueva Contraseña
                </label>
                <div class="relative">
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        :type="showPasswordConfirm ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="Repite la nueva contraseña"
                        class="w-full rounded-xl border border-slate-300 bg-white pl-4 pr-11 py-3 text-[15px] font-medium text-slate-900 focus:border-[#35449F] focus:outline-none focus:ring-4 focus:ring-[#35449F]/10 transition duration-150 shadow-2xs"
                        :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/10': form.errors.password_confirmation }"
                    />
                    <button
                        type="button"
                        @click="showPasswordConfirm = !showPasswordConfirm"
                        class="absolute right-3 top-1/2 -translate-y-1/2 p-1 text-slate-400 hover:text-slate-600 focus:outline-none transition cursor-pointer"
                        title="Mostrar u ocultar contraseña"
                    >
                        <svg v-if="!showPasswordConfirm" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                        </svg>
                        <svg v-else class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
                <p v-if="form.errors.password_confirmation" class="mt-1.5 text-[13.5px] font-semibold text-red-600">
                    {{ translateError(form.errors.password_confirmation) }}
                </p>
            </div>

            <div class="pt-1">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full h-12 px-4 rounded-xl bg-[#35449F] hover:bg-[#283685] active:scale-[0.99] text-white text-[15px] font-bold shadow-md hover:shadow-lg transition duration-150 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                >
                    <span>{{ form.processing ? 'Restableciendo...' : 'Guardar Nueva Contraseña' }}</span>
                </button>
            </div>
        </form>

        <template #footer>
            <div class="flex items-center justify-center gap-4 text-[13.5px] font-semibold text-slate-600">
                <Link :href="route('login')" class="hover:text-[#35449F] transition">
                    ← Volver a Iniciar Sesión
                </Link>
                <span>•</span>
                <span class="text-slate-500">IETA UMSA © 2026</span>
            </div>
        </template>
    </AuthSplitLayout>
</template>
