<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\Kelompok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementScopeTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->setRole($role);
        $user->setIsActive(true);
        $user->save();

        return $user;
    }

    public function test_admin_desa_can_create_admin_kelompok_in_own_desa(): void
    {
        $desa = Desa::create(['nama_desa' => 'Desa A', 'kode_desa' => 'A']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok A']);
        $adminDesa = $this->makeUser(User::ROLE_ADMIN_DESA, ['desa_id' => $desa->id]);

        $this->actingAs($adminDesa)->post(route('admin.store'), [
            'name' => 'Admin Kelompok',
            'username' => 'admin-kelompok-a',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => User::ROLE_ADMIN_KELOMPOK,
            'desa_id' => $desa->id,
            'kelompok_id' => $kelompok->id,
        ]);

        $this->assertDatabaseHas('users', [
            'username' => 'admin-kelompok-a',
            'role' => User::ROLE_ADMIN_KELOMPOK,
            'desa_id' => $desa->id,
            'kelompok_id' => $kelompok->id,
        ]);
    }

    public function test_admin_desa_cannot_create_admin_kelompok_in_another_desa(): void
    {
        $desaA = Desa::create(['nama_desa' => 'Desa A', 'kode_desa' => 'A']);
        $desaB = Desa::create(['nama_desa' => 'Desa B', 'kode_desa' => 'B']);
        $kelompokB = Kelompok::create(['desa_id' => $desaB->id, 'nama_kelompok' => 'Kelompok B']);
        $adminDesa = $this->makeUser(User::ROLE_ADMIN_DESA, ['desa_id' => $desaA->id]);

        $response = $this->actingAs($adminDesa)->from(route('admin.index'))->post(route('admin.store'), [
            'name' => 'Admin Kelompok B',
            'username' => 'admin-kelompok-b',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role' => User::ROLE_ADMIN_KELOMPOK,
            'desa_id' => $desaA->id,
            'kelompok_id' => $kelompokB->id,
        ]);

        $response->assertRedirect(route('admin.index'));
        $response->assertSessionHasErrors('kelompok_id');
        $this->assertDatabaseMissing('users', ['username' => 'admin-kelompok-b']);
    }

    public function test_admin_kelompok_desa_scope_is_derived_from_selected_kelompok(): void
    {
        $desaA = Desa::create(['nama_desa' => 'Desa A', 'kode_desa' => 'A']);
        $desaB = Desa::create(['nama_desa' => 'Desa B', 'kode_desa' => 'B']);
        $kelompokB = Kelompok::create(['desa_id' => $desaB->id, 'nama_kelompok' => 'Kelompok B']);
        $superAdmin = $this->makeUser(User::ROLE_SUPER_ADMIN);
        $admin = $this->makeUser(User::ROLE_ADMIN_KELOMPOK, [
            'desa_id' => $desaA->id,
            'kelompok_id' => Kelompok::create(['desa_id' => $desaA->id, 'nama_kelompok' => 'Kelompok A'])->id,
        ]);

        $this->actingAs($superAdmin)->put(route('admin.update', $admin), [
            'kelompok_id' => $kelompokB->id,
            'desa_id' => $desaA->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'desa_id' => $desaB->id,
            'kelompok_id' => $kelompokB->id,
        ]);
    }
}
