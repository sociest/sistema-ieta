<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Persona extends Model implements HasMedia
{
    use InteractsWithMedia;
    use SoftDeletes;

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $table = 'personas';

    protected $fillable = [
        'p_nombre',
        'p_apellido_paterno',
        'p_apellido_materno',
        'p_celular',
        'p_correo',
        'p_sitio_web',
        'user_id',
    ];

    protected $appends = [
        'nombre_completo',
        'foto_url',
    ];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('foto_perfil')->singleFile();
    }

    public function getFotoUrlAttribute(): ?string
    {
        $url = $this->getFirstMediaUrl('foto_perfil');

        return $url ? (parse_url($url, PHP_URL_PATH) ?: $url) : null;
    }

    public function getNombreCompletoAttribute(): string
    {
        $nombre = trim($this->p_nombre ?? '');
        $paterno = trim($this->p_apellido_paterno ?? '');
        $materno = trim($this->p_apellido_materno ?? '');

        if ($paterno !== '' && preg_match('/\b'.preg_quote($paterno, '/').'\b/i', $nombre)) {
            return trim("{$nombre} {$materno}");
        }

        return trim("{$nombre} {$paterno} {$materno}");
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Sincroniza los campos descompuestos de Persona desde el nombre completo y correo de User.
     */
    public function syncFromUserAccount(string $fullName, ?string $email = null): void
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        if (count($parts) === 1 && $parts[0] !== '') {
            $this->p_nombre = $parts[0];
            $this->p_apellido_paterno = '';
            $this->p_apellido_materno = null;
        } elseif (count($parts) === 2) {
            $this->p_nombre = $parts[0];
            $this->p_apellido_paterno = $parts[1];
            $this->p_apellido_materno = null;
        } elseif (count($parts) >= 3) {
            $this->p_nombre = implode(' ', array_slice($parts, 0, -2));
            $this->p_apellido_paterno = $parts[count($parts) - 2];
            $this->p_apellido_materno = $parts[count($parts) - 1];
        }

        if ($email !== null) {
            $this->p_correo = $email;
        }

        $this->save();
    }

    public function autor(): HasOne
    {
        return $this->hasOne(Autor::class, 'persona_id');
    }

    public function personal(): HasOne
    {
        return $this->hasOne(Personal::class, 'persona_id');
    }

    public function comitesEditoriales(): HasMany
    {
        return $this->hasMany(CmsComiteEditorial::class, 'persona_id');
    }

    public function noticias(): HasMany
    {
        return $this->hasMany(CmsNoticias::class, 'persona_id');
    }

    /**
     * Listado unificado y sin duplicados por nombre para los buscadores del panel administrativo.
     *
     * @return Collection<int, Persona>
     */
    public static function buscadorListado(): Collection
    {
        $personas = static::with([
            'user.roles',
            'media',
            'autor.gradoAcademico',
            'personal:id,persona_id,pers_estado',
            'comitesEditoriales:id,persona_id',
        ])
            ->orderBy('p_nombre')
            ->get();

        return $personas
            ->groupBy(fn (self $p) => self::claveNormalizadaNombre($p))
            ->map(fn (Collection $grupo) => $grupo->sortByDesc(fn (self $p) => self::puntajeCanonico($p))->first())
            ->values();
    }

    /**
     * Fusiona personas duplicadas (mismo nombre completo normalizado) preservando el registro oficial.
     */
    public static function deduplicarRegistros(): void
    {
        $grupos = static::withTrashed()
            ->with(['media', 'autor', 'personal', 'comitesEditoriales'])
            ->get()
            ->groupBy(fn (self $p) => self::claveNormalizadaNombre($p));

        foreach ($grupos as $clave => $grupo) {
            if ($clave === '' || $grupo->count() <= 1) {
                continue;
            }

            $ordenados = $grupo->sortByDesc(fn (self $p) => self::puntajeCanonico($p))->values();
            /** @var self $canonica */
            $canonica = $ordenados->first();

            if ($canonica->trashed()) {
                $canonica->restore();
            }

            foreach ($ordenados->slice(1) as $duplicada) {
                if (! $canonica->p_apellido_materno && $duplicada->p_apellido_materno) {
                    $canonica->p_apellido_materno = $duplicada->p_apellido_materno;
                }
                if (! $canonica->p_celular && $duplicada->p_celular) {
                    $canonica->p_celular = $duplicada->p_celular;
                }
                if (! $canonica->p_sitio_web && $duplicada->p_sitio_web) {
                    $canonica->p_sitio_web = $duplicada->p_sitio_web;
                }
                if (! $canonica->user_id && $duplicada->user_id) {
                    $canonica->user_id = $duplicada->user_id;
                }
                $canonica->save();

                if (! $canonica->hasMedia('foto_perfil') && $duplicada->hasMedia('foto_perfil')) {
                    $mediaItem = $duplicada->getFirstMedia('foto_perfil');
                    if ($mediaItem && file_exists($mediaItem->getPath())) {
                        $canonica->addMedia($mediaItem->getPath())->preservingOriginal()->toMediaCollection('foto_perfil');
                    }
                }

                // Reasignar cms_autores
                $autorCanonico = DB::table('cms_autores')->where('persona_id', $canonica->id)->first();
                $autoresDup = DB::table('cms_autores')->where('persona_id', $duplicada->id)->get();
                foreach ($autoresDup as $autorDup) {
                    if ($autorCanonico) {
                        foreach (DB::table('cms_autor_especialidad')->where('autor_id', $autorDup->id)->pluck('especialidad_id') as $espId) {
                            DB::table('cms_autor_especialidad')->insertOrIgnore([
                                'autor_id' => $autorCanonico->id,
                                'especialidad_id' => $espId,
                            ]);
                        }
                        DB::table('cms_autor_especialidad')->where('autor_id', $autorDup->id)->delete();

                        foreach (DB::table('articulo_autor')->where('autor_id', $autorDup->id)->get() as $aa) {
                            DB::table('articulo_autor')->insertOrIgnore([
                                'articulo_id' => $aa->articulo_id,
                                'autor_id' => $autorCanonico->id,
                                'tipo_participaciones_id' => $aa->tipo_participaciones_id,
                            ]);
                        }
                        DB::table('articulo_autor')->where('autor_id', $autorDup->id)->delete();

                        DB::table('memorias_investigaciones')->where('autor_id', $autorDup->id)->update(['autor_id' => $autorCanonico->id]);
                        DB::table('cms_autores')->where('id', $autorDup->id)->delete();
                    } else {
                        DB::table('cms_autores')->where('id', $autorDup->id)->update(['persona_id' => $canonica->id]);
                        $autorCanonico = $autorDup;
                    }
                }

                // Reasignar personal
                $personalCanonico = DB::table('personal')->where('persona_id', $canonica->id)->exists();
                if ($personalCanonico) {
                    DB::table('personal')->where('persona_id', $duplicada->id)->delete();
                } else {
                    DB::table('personal')->where('persona_id', $duplicada->id)->update(['persona_id' => $canonica->id]);
                }

                // Reasignar cms_comite_editoriales
                $comiteCanonico = DB::table('cms_comite_editoriales')->where('persona_id', $canonica->id)->exists();
                if ($comiteCanonico) {
                    DB::table('cms_comite_editoriales')->where('persona_id', $duplicada->id)->delete();
                } else {
                    DB::table('cms_comite_editoriales')->where('persona_id', $duplicada->id)->update(['persona_id' => $canonica->id]);
                }

                DB::table('cms_noticias')->where('persona_id', $duplicada->id)->update(['persona_id' => $canonica->id]);
                DB::table('cms_cursos')->where('docente_id', $duplicada->id)->update(['docente_id' => $canonica->id]);

                $dupUserId = $duplicada->user_id;
                $duplicada->forceDelete();

                if ($dupUserId && $dupUserId !== $canonica->user_id) {
                    $enUso = static::withTrashed()->where('user_id', $dupUserId)->exists();
                    if (! $enUso) {
                        $dupUser = User::find($dupUserId);
                        if ($dupUser && preg_match('/\d+@ieta\.umsa\.bo$/i', $dupUser->email)) {
                            $dupUser->delete();
                        }
                    }
                }
            }
        }
    }

    private static function claveNormalizadaNombre(self $persona): string
    {
        $partes = array_filter([
            trim((string) $persona->p_nombre),
            trim((string) $persona->p_apellido_paterno),
            trim((string) ($persona->p_apellido_materno ?? '')),
        ], fn (string $v) => $v !== '');

        return Str::of(implode(' ', $partes))->ascii()->lower()->squish()->toString();
    }

    private static function puntajeCanonico(self $persona): int
    {
        $score = 0;
        if (! $persona->trashed()) {
            $score += 1000;
        }
        if ($persona->hasMedia('foto_perfil')) {
            $score += 200;
        }
        if ($persona->autor) {
            $score += 80;
        }
        if ($persona->personal) {
            $score += 60;
        }
        if ($persona->comitesEditoriales && $persona->comitesEditoriales->isNotEmpty()) {
            $score += 60;
        }
        if ($persona->p_correo && ! preg_match('/\d+@ieta\.umsa\.bo$/i', $persona->p_correo)) {
            $score += 30;
        }

        return $score - (int) $persona->id;
    }
}
