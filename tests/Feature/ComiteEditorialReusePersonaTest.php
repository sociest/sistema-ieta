<?php

use App\Models\Autor;
use App\Models\CargoInstitucional;
use App\Models\CmsComiteEditorial;
use App\Models\GradoAcademico;
use App\Models\Instituciones;
use App\Models\Persona;
use App\Models\TipoAutor;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('puede agregar miembro al comite editorial desde un autor existente enlazando su grado academico sin duplicar', function () {
    Role::firstOrCreate(['name' => 'administrador']);
    $admin = User::factory()->withTwoFactor()->create(['is_active' => true]);
    $admin->assignRole('administrador');

    $cargo = CargoInstitucional::create(['ci_nombre' => 'Editor', 'ci_estado' => true]);
    $institucion = Instituciones::create(['inst_nombre' => 'UMSA', 'inst_pais' => 'Bolivia', 'inst_ciudad' => 'La Paz']);
    $tipoAutor = TipoAutor::create(['ta_nombre' => 'Docente', 'ta_estado' => true]);
    $grado = GradoAcademico::create(['ga_nombre' => 'Maestría', 'ga_abreviatura' => 'M.Sc.', 'ga_estado' => true]);

    $persona = Persona::create([
        'p_nombre' => 'Jaime Tito',
        'p_apellido_paterno' => 'Pinto',
        'p_apellido_materno' => 'Ajhuacho',
        'p_correo' => 'titojaime_pinto@yahoo.com',
    ]);

    Autor::create([
        'persona_id' => $persona->id,
        'tipo_autor_id' => $tipoAutor->id,
        'grado_academico_id' => $grado->id,
        'at_slug' => 'jaime-tito-pinto-ajhuacho-test',
        'at_estado' => true,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.comite-editorial.store'), [
        'persona_id' => $persona->id,
        'grado_academico_id' => $grado->id,
        'p_nombre' => 'Jaime Tito',
        'p_apellido_paterno' => 'Pinto',
        'p_apellido_materno' => 'Ajhuacho',
        'p_correo' => 'titojaime_pinto@yahoo.com',
        'crear_usuario' => false,
        'cargo_id' => $cargo->id,
        'institucion_id' => $institucion->id,
        'ce_tipo' => 'Nacional',
    ]);

    $response->assertRedirect(route('admin.comite-editorial.index'));

    expect(Persona::where('p_correo', 'titojaime_pinto@yahoo.com')->count())->toBe(1);
    expect(CmsComiteEditorial::where('persona_id', $persona->id)->count())->toBe(1);

    // No permite duplicarlo en Comité Editorial
    $dupResponse = $this->actingAs($admin)->post(route('admin.comite-editorial.store'), [
        'persona_id' => $persona->id,
        'p_nombre' => 'Jaime Tito',
        'p_apellido_paterno' => 'Pinto',
        'p_correo' => 'titojaime_pinto@yahoo.com',
        'crear_usuario' => false,
        'cargo_id' => $cargo->id,
        'institucion_id' => $institucion->id,
        'ce_tipo' => 'Nacional',
    ]);
    $dupResponse->assertSessionHasErrors('persona_id');
});
