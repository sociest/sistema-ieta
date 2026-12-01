<script setup>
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

        <form class="mt-7 space-y-5" @submit.prevent="submit">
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
                <input
                    id="password"
                    v-model="form.password"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Mínimo 8 caracteres"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] font-medium text-slate-900 focus:border-[#35449F] focus:outline-none focus:ring-4 focus:ring-[#35449F]/10 transition duration-150 shadow-2xs"
                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/10': form.errors.password }"
                />
                <p v-if="form.errors.password" class="mt-1.5 text-[13.5px] font-semibold text-red-600">
                    {{ translateError(form.errors.password) }}
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-[15px] font-bold text-slate-900 mb-1.5">
                    Confirmar Nueva Contraseña
                </label>
                <input
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    autocomplete="new-password"
                    placeholder="Repite la nueva contraseña"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] font-medium text-slate-900 focus:border-[#35449F] focus:outline-none focus:ring-4 focus:ring-[#35449F]/10 transition duration-150 shadow-2xs"
                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/10': form.errors.password_confirmation }"
                />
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
