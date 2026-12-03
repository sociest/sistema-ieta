<?php

use App\Models\Articulo;
use App\Models\Autor;
use App\Models\CargoInstitucional;
use App\Models\CmsComiteEditorial;
use App\Models\EdicionVarianza;
use App\Models\GradoAcademico;
use App\Models\Instituciones;
use App\Models\Persona;
use App\Models\Role;
use App\Models\TipoArticulo;
use App\Models\TipoAutor;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('seeder crea rol comite-editorial de forma idempotente sin alterar rol autor', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Role::where('name', 'comite-editorial')->count())->toBe(1);

    $comiteRole = Role::findByName('comite-editorial', 'web');
    expect($comiteRole->isProtected())->toBeTrue();
    expect($comiteRole->permissions->pluck('name')->sort()->values()->all())->toBe([
        'articulos.crear',
        'articulos.revisar',
        'articulos.ver-todos',
        'autores.ver',
        'ediciones.ver',
        'perfil.editar-propio',
    ]);

    $autorRole = Role::findByName('autor', 'web');
    expect($autorRole->permissions->pluck('name')->sort()->values()->all())->toBe([
        'articulos.crear',
        'articulos.editar-propios',
        'articulos.ver-propios',
        'perfil.editar-propio',
    ]);
});

test('comite editorial puede ver ediciones varianza, autores y articulos en solo lectura, y crear, aprobar y rechazar articulos', function () {
    $comite = User::factory()->withTwoFactor()->create(['is_active' => true]);
    $comite->assignRole('comite-editorial');

    $autorUser = User::factory()->withTwoFactor()->create(['is_active' => true]);
    $autorUser->assignRole('autor');

    $tipo = TipoArticulo::firstOrCreate(
        ['tar_nombre' => 'Artículo Original'],
        ['tar_descripcion' => 'Original', 'tar_estado' => true]
    );

    $edicion = EdicionVarianza::create([
        'ev_titulo' => 'Revista Varianza Ed. 28',
        'ev_numero' => '28',
        'ev_anio' => 2026,
        'ev_slug' => 'revista-varianza-ed-28',
        'ev_estado' => true,
    ]);

    $personaAutor = Persona::create([
        'p_nombre' => 'Ana',
        'p_apellido_paterno' => 'Torrez',
        'p_correo' => 'ana.torrez@ieta.bo',
    ]);
    $tipoAutor = TipoAutor::firstOrCreate(['ta_nombre' => 'Principal'], ['ta_estado' => true]);
    $grado = GradoAcademico::firstOrCreate(['ga_nombre' => 'Doctorado'], ['ga_abreviatura' => 'Ph.D.', 'ga_estado' => true]);
    $autor = Autor::create([
        'persona_id' => $personaAutor->id,
        'tipo_autor_id' => $tipoAutor->id,
        'grado_academico_id' => $grado->id,
        'at_slug' => 'ana-torrez-test',
        'at_estado' => true,
    ]);

    $articuloAjeno = Articulo::create([
        'tipo_articulo_id' => $tipo->id,
        'art_titulo' => 'Artículo Pendiente de Autor',
        'art_slug' => 'articulo-pendiente-de-autor-test',
        'art_fecha_recepcion' => now()->toDateString(),
        'estado_revision' => 'pendiente',
        'art_estado' => false,
        'created_by_user_id' => $autorUser->id,
    ]);

    // Lectura permitida
    $this->actingAs($comite)->get(route('dashboard'))->assertStatus(200);
    $this->actingAs($comite)->get(route('admin.ediciones-varianza.index'))->assertStatus(200);
    $this->actingAs($comite)->get(route('admin.ediciones-varianza.show', $edicion->id))->assertStatus(200);
    $this->actingAs($comite)->get(route('admin.autores.index'))->assertStatus(200);
    $this->actingAs($comite)->get(route('admin.autores.show', $autor->id))->assertStatus(200);
    $this->actingAs($comite)->get(route('admin.articulos.index'))->assertStatus(200);
    $this->actingAs($comite)->get(route('admin.articulos.show', $articuloAjeno->id))->assertStatus(200);
    $this->actingAs($comite)->get(route('admin.articulos.create'))->assertStatus(200);

    // Crear artículo permitido
    $this->actingAs($comite)->post(route('admin.articulos.store'), [
        'tipo_articulo_id' => $tipo->id,
        'art_titulo' => 'Artículo Registrado por Comité Editorial',
        'art_slug' => 'articulo-registrado-comite-editorial',
        'art_resumen' => 'Resumen del artículo.',
        'art_fecha_recepcion' => now()->toDateString(),
    ])->assertRedirect(route('admin.articulos.index'));

    $articuloPropio = Articulo::where('art_slug', 'articulo-registrado-comite-editorial')->firstOrFail();

    // Aprobar y rechazar artículos permitido
    $this->actingAs($comite)->post(route('admin.articulos.aprobar', $articuloAjeno->id), [
        'motivo' => 'Cumple criterios metodológicos.',
    ])->assertRedirect();

    $articuloAjeno->refresh();
    expect($articuloAjeno->estado_revision)->toBe('aprobado');
    expect($articuloAjeno->revisado_por_user_id)->toBe($comite->id);

    $this->actingAs($comite)->post(route('admin.articulos.rechazar', $articuloAjeno->id), [
        'motivo' => 'Requiere revisar bibliografía.',
    ])->assertRedirect();

    $articuloAjeno->refresh();
    expect($articuloAjeno->estado_revision)->toBe('rechazado');

    // Acciones denegadas (403): editar, eliminar, importar, administración
    $this->actingAs($comite)->get(route('admin.articulos.edit', $articuloAjeno->id))->assertStatus(403);
    $this->actingAs($comite)->put(route('admin.articulos.update', $articuloAjeno->id), [
        'art_titulo' => 'Intento de edición',
        'art_fecha_recepcion' => now()->toDateString(),
    ])->assertStatus(403);
    $this->actingAs($comite)->get(route('admin.articulos.edit', $articuloPropio->id))->assertStatus(403);
    $this->actingAs($comite)->delete(route('admin.articulos.destroy', $articuloAjeno->id))->assertStatus(403);
    $this->actingAs($comite)->delete(route('admin.articulos.destroy', $articuloPropio->id))->assertStatus(403);
    $this->actingAs($comite)->get(route('admin.articulos.plantilla'))->assertStatus(403);
    $this->actingAs($comite)->post(route('admin.articulos.import'))->assertStatus(403);

    $this->actingAs($comite)->get(route('admin.ediciones-varianza.create'))->assertStatus(403);
    $this->actingAs($comite)->post(route('admin.ediciones-varianza.store'), ['ev_titulo' => 'No'])->assertStatus(403);
    $this->actingAs($comite)->get(route('admin.ediciones-varianza.edit', $edicion->id))->assertStatus(403);
    $this->actingAs($comite)->put(route('admin.ediciones-varianza.update', $edicion->id), ['ev_titulo' => 'No'])->assertStatus(403);
    $this->actingAs($comite)->delete(route('admin.ediciones-varianza.destroy', $edicion->id))->assertStatus(403);

    $this->actingAs($comite)->get(route('admin.autores.create'))->assertStatus(403);
    $this->actingAs($comite)->post(route('admin.autores.store'), ['p_nombre' => 'No'])->assertStatus(403);
    $this->actingAs($comite)->get(route('admin.autores.edit', $autor->id))->assertStatus(403);
    $this->actingAs($comite)->put(route('admin.autores.update', $autor->id), ['p_nombre' => 'No'])->assertStatus(403);
    $this->actingAs($comite)->delete(route('admin.autores.destroy', $autor->id))->assertStatus(403);

    $this->actingAs($comite)->get(route('admin.usuarios.index'))->assertStatus(403);
    $this->actingAs($comite)->get(route('admin.roles.index'))->assertStatus(403);
    $this->actingAs($comite)->get(route('admin.revista-varianza.edit'))->assertStatus(403);
    $this->actingAs($comite)->get(route('admin.revistas-varias.index'))->assertStatus(403);
});

test('autor mantiene restricciones existentes y no accede a ediciones ni autores', function () {
    $autor = User::factory()->withTwoFactor()->create(['is_active' => true]);
    $autor->assignRole('autor');

    $this->actingAs($autor)->get(route('admin.ediciones-varianza.index'))->assertStatus(403);
    $this->actingAs($autor)->get(route('admin.autores.index'))->assertStatus(403);
});

test('comite editorial puede actualizar su propio nombre y contrasena sincronizandose con persona y admin', function () {
    $user = User::factory()->withTwoFactor()->create([
        'name' => 'María Elena Quispe',
        'email' => 'comite.test@ieta.bo',
        'password' => Hash::make('PasswordInicial123!'),
        'is_active' => true,
    ]);
    $user->assignRole('comite-editorial');

    $persona = Persona::create([
        'p_nombre' => 'María',
        'p_apellido_paterno' => 'Elena',
        'p_apellido_materno' => 'Quispe',
        'p_correo' => 'comite.test@ieta.bo',
        'user_id' => $user->id,
    ]);

    $cargo = CargoInstitucional::create(['ci_nombre' => 'Revisor', 'ci_estado' => true]);
    $institucion = Instituciones::create(['inst_nombre' => 'UMSA', 'inst_pais' => 'Bolivia', 'inst_ciudad' => 'La Paz']);
    $comite = CmsComiteEditorial::create([
        'persona_id' => $persona->id,
        'cargo_id' => $cargo->id,
        'institucion_id' => $institucion->id,
        'ce_tipo' => 'Nacional',
    ]);

    $this->actingAs($user)->put('/user/profile-information', [
        'name' => 'Elena Mamani',
        'email' => 'comite.test@ieta.bo',
    ])->assertSessionHasNoErrors();

    $this->actingAs($user)->put('/user/password', [
        'current_password' => 'PasswordInicial123!',
        'password' => 'NuevaPassword456!',
        'password_confirmation' => 'NuevaPassword456!',
    ])->assertSessionHasNoErrors();

    $user->refresh();
    $persona->refresh();
    $comite->load('persona');

    expect($user->name)->toBe('Elena Mamani');
    expect(Hash::check('NuevaPassword456!', $user->password))->toBeTrue();
    expect($persona->p_nombre)->toBe('Elena');
    expect($persona->p_apellido_paterno)->toBe('Mamani');
    expect($persona->p_apellido_materno)->toBeNull();
    expect($comite->persona->nombre_completo)->toBe('Elena Mamani');
});
