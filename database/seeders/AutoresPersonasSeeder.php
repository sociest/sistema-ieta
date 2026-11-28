<?php

namespace Database\Seeders;

use App\Models\Autor;
use App\Models\Especialidades;
use App\Models\GradoAcademico;
use App\Models\Persona;
use App\Models\TipoAutor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AutoresPersonasSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = __DIR__.'/data/autores_personas.json';

        if (! file_exists($jsonPath)) {
            return;
        }

        $autores = json_decode(file_get_contents($jsonPath), true);

        if (! is_array($autores)) {
            return;
        }

        Model::unguard();

        foreach ($autores as $item) {
            $personaId = null;

            if (! empty($item['persona'])) {
                $pData = $item['persona'];
                $persona = Persona::withTrashed()->updateOrCreate(
                    ['id' => $pData['id']],
                    [
                        'p_nombre' => $pData['p_nombre'],
                        'p_apellido_paterno' => $pData['p_apellido_paterno'] ?? null,
                        'p_apellido_materno' => $pData['p_apellido_materno'] ?? null,
                        'p_correo' => $pData['p_correo'] ?? null,
                        'p_celular' => $pData['p_celular'] ?? $pData['p_telefono'] ?? null,
                        'p_sitio_web' => $pData['p_sitio_web'] ?? null,
                        'deleted_at' => null,
                    ]
                );
                $personaId = $persona->id;
            }

            $slug = $item['at_slug'] ?? Str::slug(($item['persona']['p_nombre'] ?? 'autor').' '.($item['persona']['p_apellido_paterno'] ?? $item['id']));

            $slugBase = $slug;
            $counter = 1;
            while (Autor::withTrashed()->where('at_slug', $slug)->where('id', '!=', $item['id'])->exists()) {
                $slug = $slugBase.'-'.$counter;
                $counter++;
            }

            $tipoAutorId = ($item['tipo_autor_id'] ?? null) && TipoAutor::where('id', $item['tipo_autor_id'])->exists()
                ? $item['tipo_autor_id']
                : (TipoAutor::where('ta_nombre', 'Docente')->value('id') ?? 6);

            $gradoId = ($item['grado_academico_id'] ?? null) && GradoAcademico::where('id', $item['grado_academico_id'])->exists()
                ? $item['grado_academico_id']
                : (GradoAcademico::first()?->id ?? 1);

            $autor = Autor::withTrashed()->updateOrCreate(
                ['id' => $item['id']],
                [
                    'persona_id' => $personaId,
                    'tipo_autor_id' => $tipoAutorId,
                    'grado_academico_id' => $gradoId,
                    'at_slug' => $slug,
                    'at_biografia' => $item['at_biografia'] ?? null,
                    'at_intereses_cientificos' => $item['at_intereses_cientificos'] ?? null,
                    'at_estado' => (bool) ($item['at_estado'] ?? true),
                    'deleted_at' => null,
                ]
            );

            if (! empty($item['especialidades_ids']) && is_array($item['especialidades_ids'])) {
                $validEspecialidades = Especialidades::whereIn('id', $item['especialidades_ids'])->pluck('id')->toArray();
                if (! empty($validEspecialidades)) {
                    $autor->especialidades()->syncWithoutDetaching($validEspecialidades);
                }
            }
        }

        $this->limpiarAutoresDuplicados();

        Model::reguard();

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('personas', 'id'), COALESCE(MAX(id), 1)) FROM personas;");
            DB::statement("SELECT setval(pg_get_serial_sequence('cms_autores', 'id'), COALESCE(MAX(id), 1)) FROM cms_autores;");
        }
    }

    /**
     * Fusiona y elimina registros duplicados heredados de importaciones previas,
     * conservando siempre el registro con fotografía y nombre completo.
     */
    private function limpiarAutoresDuplicados(): void
    {
        $dupMap = [
            57 => 18, 187 => 18, 227 => 18,
            58 => 26, 191 => 26, 195 => 26, 231 => 26, 241 => 26,
            173 => 48,
            174 => 54,
            175 => 13,
            177 => 24,
            178 => 21, 185 => 21, 197 => 21, 198 => 21, 200 => 21, 201 => 21, 206 => 21,
            209 => 21, 212 => 21, 214 => 21, 221 => 21, 230 => 21, 236 => 21, 240 => 21,
            179 => 22, 211 => 22, 215 => 22, 223 => 22, 238 => 22,
            182 => 27, 218 => 27,
            183 => 53, 219 => 53,
            184 => 181, 205 => 181, 217 => 181, 220 => 181, 226 => 181,
            186 => 36, 199 => 36, 202 => 36, 210 => 36, 222 => 36, 237 => 36,
            190 => 19, 229 => 19,
            193 => 55, 208 => 55, 233 => 55, 235 => 55,
            194 => 51, 213 => 51, 239 => 51, 243 => 51,
            196 => 46, 242 => 46,
            203 => 180, 216 => 180, 225 => 180,
            207 => 50, 232 => 50,
            224 => 32,
            228 => 188,
            234 => 192,
        ];

        foreach ($dupMap as $dupId => $keepId) {
            $dup = Autor::withTrashed()->find($dupId);
            if (! $dup || ! Autor::withTrashed()->where('id', $keepId)->exists()) {
                continue;
            }

            foreach (DB::table('cms_autor_especialidad')->where('autor_id', $dupId)->pluck('especialidad_id') as $espId) {
                DB::table('cms_autor_especialidad')->insertOrIgnore([
                    'autor_id' => $keepId,
                    'especialidad_id' => $espId,
                ]);
            }
            DB::table('cms_autor_especialidad')->where('autor_id', $dupId)->delete();

            foreach (DB::table('articulo_autor')->where('autor_id', $dupId)->get() as $ar) {
                DB::table('articulo_autor')->insertOrIgnore([
                    'articulo_id' => $ar->articulo_id,
                    'autor_id' => $keepId,
                    'tipo_participaciones_id' => $ar->tipo_participaciones_id,
                ]);
            }
            DB::table('articulo_autor')->where('autor_id', $dupId)->delete();

            DB::table('memorias_investigaciones')->where('autor_id', $dupId)->update(['autor_id' => $keepId]);

            $personaId = $dup->persona_id;
            $dup->forceDelete();

            if ($personaId) {
                $inUse = DB::table('cms_autores')->where('persona_id', $personaId)->exists()
                    || DB::table('personal')->where('persona_id', $personaId)->exists()
                    || DB::table('cms_comite_editoriales')->where('persona_id', $personaId)->exists()
                    || DB::table('cms_noticias')->where('persona_id', $personaId)->exists()
                    || DB::table('cms_cursos')->where('docente_id', $personaId)->exists();

                if (! $inUse) {
                    Persona::withTrashed()->where('id', $personaId)->forceDelete();
                }
            }
        }
    }
}
