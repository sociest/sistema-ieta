<?php

use App\Models\CargoInstitucional;
use App\Models\Persona;
use App\Models\Personal;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('puede registrar personal vinculando una persona existente sin duplicarla', function () {
    Role::firstOrCreate(['name' => 'administrador']);
    $admin = User::factory()->withTwoFactor()->create([
        'is_active' => true,
    ]);
    $admin->assignRole('administrador');

    $cargo = CargoInstitucional::create([
        'ci_nombre' => 'Investigador Titular',
        'ci_estado' => true,
    ]);

    $personaExistente = Persona::create([
        'p_nombre' => 'Dindo',
        'p_apellido_paterno' => 'Valdez',
        'p_apellido_materno' => 'Blanco',
        'p_correo' => 'dindovaldez@hotmail.com',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.personal.store'), [
        'persona_id' => $personaExistente->id,
        'p_nombre' => 'Dindo',
        'p_apellido_paterno' => 'Valdez',
        'p_apellido_materno' => 'Blanco',
        'p_correo' => 'dindovaldez@hotmail.com',
        'crear_usuario' => false,
        'cargo_id' => $cargo->id,
        'pers_estado' => true,
    ]);

    $response->assertRedirect(route('admin.personal.index'));

    expect(Persona::where('p_correo', 'dindovaldez@hotmail.com')->count())->toBe(1);
    expect(Personal::where('persona_id', $personaExistente->id)->count())->toBe(1);
});

test('no permite registrar dos veces como personal activo a la misma persona', function () {
    Role::firstOrCreate(['name' => 'administrador']);
    $admin = User::factory()->withTwoFactor()->create([
        'is_active' => true,
    ]);
    $admin->assignRole('administrador');

    $cargo = CargoInstitucional::create([
        'ci_nombre' => 'Director',
        'ci_estado' => true,
    ]);

    $persona = Persona::create([
        'p_nombre' => 'Ramiro',
        'p_apellido_paterno' => 'Coa',
        'p_apellido_materno' => 'Clemente',
        'p_correo' => 'clementecoa@gmail.com',
    ]);

    Personal::create([
        'persona_id' => $persona->id,
        'cargo_id' => $cargo->id,
        'pers_estado' => true,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.personal.store'), [
        'persona_id' => $persona->id,
        'p_nombre' => 'Ramiro',
        'p_apellido_paterno' => 'Coa',
        'p_apellido_materno' => 'Clemente',
        'p_correo' => 'clementecoa@gmail.com',
        'crear_usuario' => false,
        'cargo_id' => $cargo->id,
        'pers_estado' => true,
    ]);

    $response->assertSessionHasErrors('persona_id');
});
