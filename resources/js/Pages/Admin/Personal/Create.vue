<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import AccountAccessSection from '@/Components/AccountAccessSection.vue';

const props = defineProps({
    personas: {
        type: Array,
        default: () => [],
    },
    cargos: {
        type: Array,
        default: () => [],
    },
    roles: {
        type: Array,
        default: () => ['administrador', 'autor'],
    },
});

const form = useForm({
    // Vinculación opcional a Persona existente
    persona_id: null,

    // Datos de Persona
    p_nombre: '',
    p_apellido_paterno: '',
    p_apellido_materno: '',
    p_correo: '',
    p_celular: '',
    p_sitio_web: '',
    foto: null,

    // Cuenta de Usuario opcional
    crear_usuario: true,
    password: '',
    rol: 'administrador',
    user_is_active: true,

    // Datos de Personal
    cargo_id: '',
    pers_descripcion: '',
    pers_fecha_ingreso: new Date().toISOString().slice(0, 10),
    pers_fecha_retiro: '',
    pers_estado: true,
});

const personSearch = ref('');
const selectedPersona = ref(null);
const photoInput = ref(null);
const photoPreview = ref(null);

const filteredPersonas = computed(() => {
    const q = personSearch.value.trim().toLowerCase();
    if (!q) return [];
    return props.personas
        .filter((p) => {
            const full = `${p.nombre_completo || ''} ${p.p_nombre || ''} ${p.p_apellido_paterno || ''} ${p.p_apellido_materno || ''} ${p.p_correo || ''}`.toLowerCase();
            return full.includes(q);
        })
        .slice(0, 12);
});

const selectExistingPersona = (persona) => {
    if (persona.personal) return;
    selectedPersona.value = persona;
    form.persona_id = persona.id;
    form.p_nombre = persona.p_nombre || '';
    form.p_apellido_paterno = persona.p_apellido_paterno || '';
    form.p_apellido_materno = persona.p_apellido_materno || '';
    form.p_correo = persona.p_correo || '';
    form.p_celular = persona.p_celular || '';
    form.p_sitio_web = persona.p_sitio_web || '';
    form.foto = null;
    photoPreview.value = persona.foto_url || null;
    personSearch.value = '';

    if (persona.user) {
        form.crear_usuario = false;
        form.password = '';
    }
};

const clearSelectedPersona = () => {
    selectedPersona.value = null;
    form.persona_id = null;
    form.p_nombre = '';
    form.p_apellido_paterno = '';
    form.p_apellido_materno = '';
    form.p_correo = '';
    form.p_celular = '';
    form.p_sitio_web = '';
    form.foto = null;
    photoPreview.value = null;
    form.crear_usuario = true;
};

const selectNewPhoto = () => {
    photoInput.value?.click();
};

const handlePhotoChange = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.foto = file;
    const reader = new FileReader();
    reader.onload = (event) => {
        photoPreview.value = event.target.result;
    };
    reader.readAsDataURL(file);
};

const removePhoto = () => {
    if (photoInput.value) {
        photoInput.value.value = null;
    }
    form.foto = null;
    photoPreview.value = null;
};

const submit = () => {
    form.post(route('admin.personal.store'), {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <AppLayout title="Nuevo Personal">
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4 w-full">
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('admin.personal.index')"
                        class="size-10 rounded-xl bg-white border border-gray-200 flex items-center justify-center text-gray-600 hover:text-gray-900 hover:border-gray-300 transition shadow-2xs shrink-0"
                        title="Volver"
                    >
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                    </Link>
                    <div>
                        <h1 class="font-black text-xl sm:text-2xl text-slate-900 tracking-tight">
                            Registrar Nuevo Personal
                        </h1>
                        <p class="text-[13.5px] sm:text-[15px] text-slate-600 font-medium mt-0.5">
                            Crea el registro del personal con credenciales de usuario y foto Spatie Media
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                    <Link :href="route('admin.personal.index')">
                        <SecondaryButton class="cursor-pointer text-[14px] sm:text-[15px] font-bold px-4 sm:px-5 py-2 sm:py-2.5">Descartar</SecondaryButton>
                    </Link>
                    <PrimaryButton :disabled="form.processing" @click="submit" class="cursor-pointer text-[14px] sm:text-[15.5px] font-bold px-4 sm:px-5 py-2 sm:py-2.5">
                        {{ form.processing ? 'Guardando...' : 'Guardar Personal' }}
                    </PrimaryButton>
                </div>
            </div>
        </template>

        <div class="max-w-7xl mx-auto pb-12">
            <form @submit.prevent="submit">
                <!-- GRID INSPIRADO EN SHOPIFY -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- COLUMNA PRINCIPAL (8 COLUMNAS) -->
                    <div class="lg:col-span-8 space-y-6">
                        <!-- BUSCADOR DE PERSONA EXISTENTE (AUTOR / INVESTIGADOR) -->
                        <div class="bg-white rounded-2xl p-6 border border-indigo-200/80 shadow-2xs">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-gray-100 pb-3 mb-4">
                                <div>
                                    <h2 class="text-[17px] font-black text-gray-900 tracking-tight">
                                        Verificar si la persona ya existe
                                    </h2>
                                    <p class="text-[13.5px] text-gray-600 font-medium mt-0.5">
                                        Si el colaborador ya está registrado como Autor o Investigador, selecciónalo aquí para vincularlo sin duplicar sus datos ni su foto.
                                    </p>
                                </div>
                                <button
                                    v-if="selectedPersona"
                                    type="button"
                                    @click="clearSelectedPersona"
                                    class="shrink-0 text-[13px] font-bold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 px-3 py-1.5 rounded-lg transition cursor-pointer"
                                >
                                    Desvincular y crear nueva
                                </button>
                            </div>

                            <div v-if="selectedPersona" class="flex items-center gap-3.5 p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-200">
                                <img
                                    v-if="selectedPersona.foto_url"
                                    :src="selectedPersona.foto_url"
                                    :alt="selectedPersona.nombre_completo"
                                    class="size-11 rounded-full object-cover border border-indigo-200 shrink-0"
                                />
                                <div v-else class="size-11 rounded-full bg-indigo-600 text-white font-bold flex items-center justify-center shrink-0">
                                    {{ (selectedPersona.p_nombre || 'P').charAt(0).toUpperCase() }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-[15px] font-bold text-gray-900 truncate">{{ selectedPersona.nombre_completo }}</span>
                                        <span v-if="selectedPersona.autor" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Autor</span>
                                        <span v-if="selectedPersona.user" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Con cuenta</span>
                                    </div>
                                    <p class="text-[13px] text-gray-600 truncate">{{ selectedPersona.p_correo || 'Sin correo registrado' }}</p>
                                </div>
                            </div>

                            <div v-else class="relative">
                                <TextInput
                                    v-model="personSearch"
                                    type="text"
                                    class="block w-full text-[15px] font-medium"
                                    placeholder="Buscar por nombre, apellido o correo (ej: Dindo, Chirino, ronal...)..."
                                />
                                <div
                                    v-if="personSearch.trim().length > 0"
                                    class="mt-2 border border-gray-200 rounded-xl divide-y divide-gray-100 max-h-64 overflow-y-auto bg-white shadow-sm"
                                >
                                    <div v-if="filteredPersonas.length === 0" class="px-4 py-3 text-[13.5px] text-gray-500">
                                        No se encontró ninguna persona registrada con "{{ personSearch }}". Puedes llenar el formulario abajo para crearla.
                                    </div>
                                    <button
                                        v-for="persona in filteredPersonas"
                                        :key="persona.id"
                                        type="button"
                                        :disabled="Boolean(persona.personal)"
                                        @click="selectExistingPersona(persona)"
                                        class="w-full px-4 py-2.5 flex items-center justify-between gap-3 text-left transition"
                                        :class="persona.personal ? 'bg-gray-50 opacity-60 cursor-not-allowed' : 'hover:bg-indigo-50/70 cursor-pointer'"
                                    >
                                        <div class="flex items-center gap-3 min-w-0">
                                            <img
                                                v-if="persona.foto_url"
                                                :src="persona.foto_url"
                                                :alt="persona.nombre_completo"
                                                class="size-9 rounded-full object-cover border border-gray-200 shrink-0"
                                            />
                                            <div v-else class="size-9 rounded-full bg-slate-200 text-slate-700 font-bold text-[13px] flex items-center justify-center shrink-0">
                                                {{ (persona.p_nombre || 'P').charAt(0).toUpperCase() }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-[14px] font-bold text-gray-900 truncate">{{ persona.nombre_completo }}</div>
                                                <div class="text-[12.5px] text-gray-500 truncate">{{ persona.p_correo || 'Sin correo' }}</div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span v-if="persona.autor" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Autor</span>
                                            <span v-if="persona.personal" class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Ya es Personal</span>
                                            <span v-else class="text-[12px] font-bold text-indigo-600">Seleccionar →</span>
                                        </div>
                                    </button>
                                </div>
                            </div>
                            <InputError :message="form.errors.persona_id" class="mt-2" />
                        </div>

                        <!-- CARD 1: DATOS PERSONALES Y USUARIO -->
                        <div class="bg-white rounded-2xl p-6 border border-gray-200/90 shadow-2xs">
                            <div class="border-b border-gray-100 pb-3 mb-5">
                                <h2 class="text-[17px] font-black text-gray-900 tracking-tight">
                                    Información Personal & Credenciales
                                </h2>
                                <p class="text-[14px] text-gray-600 font-medium mt-0.5">
                                    Identificación oficial del colaborador y acceso al panel administrativo
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                                <div>
                                    <InputLabel for="p_nombre" value="Nombres *" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="p_nombre"
                                        v-model="form.p_nombre"
                                        type="text"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                        placeholder="Ej: Fernando"
                                        required
                                    />
                                    <InputError :message="form.errors.p_nombre" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="p_apellido_paterno" value="Apellido Paterno *" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="p_apellido_paterno"
                                        v-model="form.p_apellido_paterno"
                                        type="text"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                        placeholder="Ej: Quispe"
                                        required
                                    />
                                    <InputError :message="form.errors.p_apellido_paterno" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="p_apellido_materno" value="Apellido Materno" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="p_apellido_materno"
                                        v-model="form.p_apellido_materno"
                                        type="text"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                        placeholder="Ej: Mamani"
                                    />
                                    <InputError :message="form.errors.p_apellido_materno" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="p_correo" value="Correo Electrónico *" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="p_correo"
                                        v-model="form.p_correo"
                                        type="email"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                        placeholder="fquispe@ieta.edu.bo"
                                        required
                                    />
                                    <InputError :message="form.errors.p_correo" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="p_celular" value="Teléfono / Celular (Opcional)" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="p_celular"
                                        v-model="form.p_celular"
                                        type="text"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                        placeholder="+591 70000000"
                                    />
                                    <InputError :message="form.errors.p_celular" class="mt-1" />
                                </div>

                                <div class="sm:col-span-2">
                                    <InputLabel for="p_sitio_web" value="Sitio Web / Perfil Profesional (Opcional)" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="p_sitio_web"
                                        v-model="form.p_sitio_web"
                                        type="text"
                                        inputmode="url"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                        placeholder="ej: https://linkedin.com/in/... o sitio web personal (Opcional)"
                                    />
                                    <p class="text-[13.5px] text-gray-600 font-medium mt-1">
                                        Campo 100% opcional. Puedes dejarlo vacío o ingresar un enlace de LinkedIn, ORCID o sitio personal.
                                    </p>
                                    <InputError :message="form.errors.p_sitio_web" class="mt-1" />
                                </div>
                            </div>
                        </div>

                        <!-- CARD: CUENTA DE USUARIO Y ACCESO AL SISTEMA -->
                        <AccountAccessSection
                            :form="form"
                            :roles="roles"
                            :user="selectedPersona?.user || null"
                            default-role="administrador"
                            entity-label="Personal"
                        />

                        <!-- CARD 2: FOTO DE PERFIL (SPATIE MEDIA LIBRARY) -->
                        <div class="bg-white rounded-2xl p-6 border border-gray-200/90 shadow-2xs">
                            <div class="flex items-center justify-between border-b border-gray-100 pb-3 mb-4">
                                <div>
                                    <h2 class="text-[17px] font-black text-gray-900 tracking-tight flex items-center gap-2">
                                        <span>Foto de Perfil</span>
                                        <span class="text-[12.5px] font-bold text-gray-600 bg-gray-100 px-3 py-0.5 rounded-full">
                                            Opcional • Spatie Media
                                        </span>
                                    </h2>
                                    <p class="text-[14px] text-gray-600 font-medium mt-0.5">
                                        Fotografía institucional del colaborador
                                    </p>
                                </div>
                                <button
                                    v-if="photoPreview"
                                    type="button"
                                    @click="removePhoto"
                                    class="text-[13px] font-bold text-red-600 hover:text-red-700 cursor-pointer"
                                >
                                    Quitar foto
                                </button>
                            </div>

                            <input
                                ref="photoInput"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="hidden"
                                @change="handlePhotoChange"
                            />

                            <!-- Con Preview -->
                            <div v-if="photoPreview" class="flex items-center gap-5 p-4 rounded-xl bg-gray-50/70 border border-gray-200">
                                <img
                                    :src="photoPreview"
                                    alt="Preview Foto"
                                    class="size-20 rounded-full object-cover shadow-xs border-2 border-white ring-2 ring-[#35449F]/20"
                                />
                                <div>
                                    <p class="text-[15px] font-bold text-gray-900">Fotografía seleccionada</p>
                                    <p class="text-[13px] text-gray-600 font-medium mt-0.5">Se procesará mediante Laravel Spatie Media Library</p>
                                    <div class="mt-3 flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="selectNewPhoto"
                                            class="px-3.5 py-1.5 text-[13px] font-bold rounded-lg bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 transition cursor-pointer"
                                        >
                                            Cambiar imagen
                                        </button>
                                        <button
                                            type="button"
                                            @click="removePhoto"
                                            class="px-3.5 py-1.5 text-[13px] font-bold rounded-lg text-red-600 hover:bg-red-50 transition cursor-pointer"
                                        >
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Dropzone vacía -->
                            <div
                                v-else
                                @click="selectNewPhoto"
                                class="border-2 border-dashed border-gray-200 hover:border-[#35449F] rounded-xl p-7 text-center cursor-pointer transition bg-gray-50/40 hover:bg-indigo-50/20"
                            >
                                <div class="size-11 rounded-full bg-indigo-50 text-[#35449F] flex items-center justify-center mx-auto mb-2.5">
                                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <p class="text-[15px] font-bold text-gray-900">Subir foto institucional</p>
                                <p class="text-[13.5px] text-gray-600 font-medium mt-0.5">Haz clic o arrastra una imagen JPG, PNG o WEBP (máx. 5MB)</p>
                            </div>
                            <InputError :message="form.errors.foto" class="mt-2" />
                        </div>

                        <!-- CARD 3: FUNCIONES Y RESPONSABILIDADES -->
                        <div class="bg-white rounded-2xl p-6 border border-gray-200/90 shadow-2xs">
                            <div class="border-b border-gray-100 pb-3 mb-5">
                                <h2 class="text-[17px] font-black text-gray-900 tracking-tight">
                                    Funciones & Responsabilidades
                                </h2>
                                <p class="text-[14px] text-gray-600 font-medium mt-0.5">
                                    Descripción de las tareas asignadas dentro de la institución
                                </p>
                            </div>

                            <div>
                                <InputLabel for="pers_descripcion" value="Descripción / Responsabilidades del Puesto" class="text-[15.5px] font-bold text-gray-900" />
                                <textarea
                                    id="pers_descripcion"
                                    v-model="form.pers_descripcion"
                                    rows="4"
                                    class="mt-1.5 block w-full rounded-xl border border-gray-300 p-3.5 text-[15.5px] font-medium text-slate-900 focus:border-[#35449F] focus:ring-2 focus:ring-[#35449F]/10 bg-white shadow-2xs"
                                    placeholder="Describe las funciones principales desempeñadas en el instituto..."
                                ></textarea>
                                <InputError :message="form.errors.pers_descripcion" class="mt-1" />
                            </div>
                        </div>
                    </div>

                    <!-- COLUMNA LATERAL (4 COLUMNAS) -->
                    <div class="lg:col-span-4 space-y-6">
                        <!-- CARD 1: ESTADO DEL PERSONAL -->
                        <div class="bg-white rounded-2xl p-6 border border-gray-200/90 shadow-2xs">
                            <h2 class="text-[17px] font-black text-gray-900 tracking-tight border-b border-gray-100 pb-3 mb-4">
                                Estado del Personal
                            </h2>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[15px] font-bold text-gray-900">
                                        {{ form.pers_estado ? 'Personal Activo' : 'Personal Inactivo' }}
                                    </p>
                                    <p class="text-[13px] text-gray-600 font-medium mt-0.5">
                                        {{ form.pers_estado ? 'Actualmente en funciones dentro del instituto.' : 'En baja o desvinculado.' }}
                                    </p>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input
                                        type="checkbox"
                                        v-model="form.pers_estado"
                                        class="sr-only peer"
                                    />
                                    <div class="w-12 h-6.5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[3px] after:left-[3px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#35449F]"></div>
                                </label>
                            </div>
                        </div>

                        <!-- CARD 2: CARGO INSTITUCIONAL -->
                        <div class="bg-white rounded-2xl p-6 border border-gray-200/90 shadow-2xs">
                            <h2 class="text-[17px] font-black text-gray-900 tracking-tight border-b border-gray-100 pb-3 mb-4">
                                Cargo Institucional
                            </h2>

                            <div>
                                <InputLabel for="cargo_id" value="Cargo Designado *" class="text-[15.5px] font-bold text-gray-900" />
                                <select
                                    id="cargo_id"
                                    v-model="form.cargo_id"
                                    class="mt-1.5 block w-full rounded-xl border border-gray-300 py-3 px-3.5 text-[15.5px] font-medium text-slate-900 focus:border-[#35449F] focus:ring-2 focus:ring-[#35449F]/10 bg-white shadow-2xs"
                                    required
                                >
                                    <option value="" disabled>Selecciona el cargo institucional...</option>
                                    <option v-for="c in cargos" :key="c.id" :value="c.id">{{ c.ci_nombre }}</option>
                                </select>
                                <InputError :message="form.errors.cargo_id" class="mt-1" />
                            </div>
                        </div>

                        <!-- CARD 3: PERÍODO INSTITUCIONAL (MOVIDO AQUÍ EN VERTICAL ANTES DE GUÍA) -->
                        <div class="bg-white rounded-2xl p-6 border border-gray-200/90 shadow-2xs">
                            <h2 class="text-[17px] font-black text-gray-900 tracking-tight border-b border-gray-100 pb-3 mb-4">
                                Período Institucional
                            </h2>

                            <div class="space-y-4">
                                <div>
                                    <InputLabel for="pers_fecha_ingreso" value="Fecha de Ingreso (Opcional)" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="pers_fecha_ingreso"
                                        v-model="form.pers_fecha_ingreso"
                                        type="date"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                    />
                                    <InputError :message="form.errors.pers_fecha_ingreso" class="mt-1" />
                                </div>

                                <div>
                                    <InputLabel for="pers_fecha_retiro" value="Fecha de Retiro (Opcional)" class="text-[15.5px] font-bold text-gray-900" />
                                    <TextInput
                                        id="pers_fecha_retiro"
                                        v-model="form.pers_fecha_retiro"
                                        type="date"
                                        class="mt-1.5 block w-full text-[15.5px] font-medium"
                                    />
                                    <InputError :message="form.errors.pers_fecha_retiro" class="mt-1" />
                                </div>
                            </div>
                        </div>

                        <!-- CARD 4: GUÍA DE REGISTRO -->
                        <div class="bg-white rounded-2xl p-6 border border-gray-200/90 shadow-2xs">
                            <h2 class="text-[17px] font-black text-gray-900 tracking-tight flex items-center justify-between border-b border-gray-100 pb-3 mb-3">
                                <span>Guía de Registro</span>
                                <span class="text-[12.5px] font-extrabold text-emerald-700 bg-emerald-50 px-3 py-1 rounded-full">
                                    Colaborador
                                </span>
                            </h2>
                            <ul class="text-[13.5px] text-gray-700 font-medium space-y-2.5">
                                <li class="flex items-start gap-2">
                                    <span class="size-2 rounded-full bg-[#35449F] mt-1.5 shrink-0"></span>
                                    <span>Se registra automáticamente en la tabla personas y genera su usuario.</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="size-2 rounded-full bg-[#35449F] mt-1.5 shrink-0"></span>
                                    <span>El sitio profesional es opcional según la disponibilidad del funcionario.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- BARRA INFERIOR DE ACCIONES -->
                <div class="mt-8 flex items-center justify-end gap-3 pt-4 border-t border-gray-200">
                    <Link :href="route('admin.personal.index')">
                        <SecondaryButton class="cursor-pointer text-[15px] font-bold px-5 py-2.5">Cancelar</SecondaryButton>
                    </Link>
                    <PrimaryButton :disabled="form.processing" class="cursor-pointer text-[15.5px] font-bold px-6 py-2.5">
                        {{ form.processing ? 'Guardando Registro...' : 'Guardar Personal' }}
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
