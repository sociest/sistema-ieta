<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthSplitLayout from './AuthSplitLayout.vue';

defineProps({
    status: String,
});

const form = useForm({
    email: '',
});

const translateStatus = (msg) => {
    if (!msg) return '';
    if (msg.includes('emailed your password reset link')) {
        return 'Hemos enviado a tu correo electrónico el enlace para restablecer tu contraseña.';
    }
    return msg;
};

const translateError = (msg) => {
    if (!msg) return '';
    if (msg.includes("can't find a user") || msg.includes('find a user')) {
        return 'No encontramos ningún usuario registrado con ese correo electrónico.';
    }
    if (msg.includes('Please wait before retrying') || msg.includes('throttl')) {
        return 'Por favor, espera unos momentos antes de volver a intentarlo.';
    }
    if (msg.includes('must be a valid email')) {
        return 'Debes ingresar un correo electrónico válido.';
    }
    return msg;
};

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Recuperar Contraseña — Panel Administrativo IETA" />

    <AuthSplitLayout>
        <div>
            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                ¿Olvidaste tu contraseña?
            </h2>
            <p class="text-[14.5px] text-slate-600 font-medium mt-1.5 leading-relaxed">
                No hay problema. Ingresa tu correo electrónico institucional y te enviaremos un enlace para que puedas elegir una nueva contraseña.
            </p>
        </div>

        <div
            v-if="status"
            class="mt-5 rounded-xl bg-emerald-50 border border-emerald-200/80 p-3.5 text-[13.5px] font-semibold text-emerald-800 flex items-center gap-2"
        >
            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ translateStatus(status) }}</span>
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
                    placeholder="tu-correo@ieta.edu.bo"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-[15px] font-medium text-slate-900 placeholder:text-slate-400 focus:border-[#35449F] focus:outline-none focus:ring-4 focus:ring-[#35449F]/10 transition duration-150 shadow-2xs"
                    :class="{ 'border-red-400 focus:border-red-500 focus:ring-red-500/10': form.errors.email }"
                />
                <p v-if="form.errors.email" class="mt-1.5 text-[13.5px] font-semibold text-red-600">
                    {{ translateError(form.errors.email) }}
                </p>
            </div>

            <div class="pt-1">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full h-12 px-4 rounded-xl bg-[#35449F] hover:bg-[#283685] active:scale-[0.99] text-white text-[15px] font-bold shadow-md hover:shadow-lg transition duration-150 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                >
                    <span>{{ form.processing ? 'Enviando enlace...' : 'Enviar enlace de recuperación' }}</span>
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
