<?php

namespace Tests\Feature;

use App\Models\AttendanceEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_open_rfid_attendance_page(): void
    {
        $this->withoutVite();

        $superAdmin = $this->makeUser(User::ROLE_SUPER_ADMIN);
        $adminDesa = $this->makeUser(User::ROLE_ADMIN_DESA);
        $developer = $this->makeUser(User::ROLE_DEVELOPER);

        $this->actingAs($superAdmin)->get(route('attendance.index'))->assertOk();
        $this->actingAs($adminDesa)->get(route('attendance.index'))->assertForbidden();
        $this->actingAs($developer)->get(route('attendance.index'))->assertForbidden();
    }

    public function test_new_event_becomes_active_and_closes_the_previous_event(): void
    {
        $admin = $this->makeUser(User::ROLE_SUPER_ADMIN);
        $previousEvent = AttendanceEvent::create([
            'name' => 'Pengajian sebelumnya',
            'held_on' => now()->toDateString(),
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('attendance.events.store'), [
            'name' => 'Pengajian rutin',
            'held_on' => now()->toDateString(),
        ]);

        $newEvent = AttendanceEvent::where('name', 'Pengajian rutin')->firstOrFail();
        $response->assertRedirect(route('attendance.index', ['event_id' => $newEvent->id]));
        $this->assertFalse($previousEvent->fresh()->is_active);
        $this->assertTrue($newEvent->is_active);
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create();
        $user->setRole($role);
        $user->setIsActive(true);
        $user->save();

        return $user;
    }
}
