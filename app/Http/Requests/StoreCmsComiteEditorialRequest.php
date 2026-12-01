<?php

namespace App\Http\Requests;

use App\Models\Persona;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCmsComiteEditorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('crear_usuario')) {
            $this->merge([
                'crear_usuario' => filter_var($this->crear_usuario, FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        if ($this->has('user_is_active')) {
            $this->merge([
                'user_is_active' => filter_var($this->user_is_active, FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        if ($this->has('p_sitio_web')) {
            $sitio = trim((string) $this->p_sitio_web);
            if ($sitio === '') {
                $this->merge(['p_sitio_web' => null]);
            } else {
                if (! preg_match('/^https?:\/\//i', $sitio) && (str_contains($sitio, '.') || str_starts_with($sitio, 'orcid.org'))) {
                    $sitio = 'https://'.$sitio;
                }
                $this->merge(['p_sitio_web' => $sitio]);
            }
        }
    }

    public function rules(): array
    {
        $personaId = $this->filled('persona_id') ? (int) $this->input('persona_id') : null;
        $personaExistente = $personaId ? Persona::find($personaId) : null;
        $crearUsuario = $this->has('crear_usuario')
            ? filter_var($this->input('crear_usuario'), FILTER_VALIDATE_BOOLEAN)
            : false;

        $rules = [
            // Vinculación opcional a Persona existente (ej: Autor/Investigador)
            'persona_id' => [
                'nullable',
                'integer',
                'exists:personas,id',
                Rule::unique('cms_comite_editoriales', 'persona_id'),
            ],
            'grado_academico_id' => 'nullable|integer|exists:grado_academicos,id',

            // Datos de Persona
            'p_nombre' => 'required|string|max:150',
            'p_apellido_paterno' => 'required|string|max:150',
            'p_apellido_materno' => 'nullable|string|max:150',
            'p_celular' => 'nullable|string|max:50',
            'p_sitio_web' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',

            // Datos de Usuario opcional
            'crear_usuario' => 'nullable|boolean',
            'user_is_active' => 'nullable|boolean',

            // Datos de Comité Editorial
            'cargo_id' => 'required|integer|exists:cargo_institucionales,id',
            'institucion_id' => 'required|integer|exists:instituciones,id',
            'ce_tipo' => 'required|in:Nacional,Internacional,Otro',
        ];

        $uniquePersonaCorreo = Rule::unique('personas', 'p_correo')->ignore($personaId);

        if ($crearUsuario && ! $personaExistente?->user_id) {
            $rules['p_correo'] = ['required', 'email', 'max:255', $uniquePersonaCorreo, 'unique:users,email'];
            $rules['password'] = 'required|string|min:8';
            $rules['rol'] = 'nullable|string|exists:roles,name';
        } else {
            $rules['p_correo'] = [$personaId ? 'nullable' : 'required', 'email', 'max:255', $uniquePersonaCorreo];
            $rules['password'] = 'nullable|string';
            $rules['rol'] = 'nullable|string';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'persona_id.exists' => 'La persona seleccionada no existe.',
            'persona_id.unique' => 'Esta persona ya forma parte del Comité Editorial.',
            'p_nombre.required' => 'El nombre de la persona es obligatorio.',
            'p_apellido_paterno.required' => 'El apellido paterno es obligatorio.',
            'p_correo.required' => 'El correo electrónico es obligatorio.',
            'p_correo.email' => 'Debe ingresar un correo electrónico válido.',
            'p_correo.unique' => 'Este correo electrónico ya está registrado en el sistema.',
            'password.required' => 'La contraseña es obligatoria al dar de alta una cuenta.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'rol.exists' => 'El rol seleccionado no es válido.',
            'cargo_id.required' => 'Debes seleccionar un cargo institucional.',
            'cargo_id.exists' => 'El cargo seleccionado no es válido.',
            'institucion_id.required' => 'Debes seleccionar una institución.',
            'institucion_id.exists' => 'La institución seleccionada no es válida.',
            'ce_tipo.required' => 'El tipo de comité es obligatorio (Nacional, Internacional u Otro).',
            'ce_tipo.in' => 'El tipo de comité debe ser Nacional, Internacional u Otro.',
        ];
    }
}
