<?php

namespace Tests\Feature;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\AttendanceScanEvent;
use App\Models\Desa;
use App\Models\Jamaah;
use App\Models\Kelompok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttendanceDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_display_and_live_data_are_super_admin_only_and_mask_full_names(): void
    {
        $this->withoutVite();

        $superAdmin = $this->makeUser(User::ROLE_SUPER_ADMIN);
        $adminDesa = $this->makeUser(User::ROLE_ADMIN_DESA);
        $developer = $this->makeUser(User::ROLE_DEVELOPER);

        $desa = Desa::create(['nama_desa' => 'Desa Uji', 'kode_desa' => 'U']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok Uji']);
        $jamaah = Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'nama_lengkap' => 'Siti Aminah Putri',
            'jenis_kelamin' => 'P',
        ]);
        $event = AttendanceEvent::create([
            'name' => 'Pengajian Rutin',
            'held_on' => now()->toDateString(),
            'is_active' => true,
        ]);
        AttendanceRecord::create([
            'attendance_event_id' => $event->id,
            'jamaah_id' => $jamaah->id,
            'scanned_at' => now(),
        ]);
        AttendanceScanEvent::create([
            'attendance_event_id' => $event->id,
            'jamaah_id' => $jamaah->id,
            'status' => 'recorded',
            'scanned_at' => now(),
        ]);
        AttendanceScanEvent::create([
            'attendance_event_id' => $event->id,
            'jamaah_id' => $jamaah->id,
            'status' => 'already_recorded',
            'scanned_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('attendance.display'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Attendance/Display')
                ->where('initialData.event.name', 'Pengajian Rutin')
                ->where('initialData.latest.display_name', 'Siti P.')
                ->where('initialData.latest_scan.status', 'already_recorded'));

        $this->actingAs($superAdmin)
            ->getJson(route('attendance.display-data'))
            ->assertOk()
            ->assertJsonPath('attendance_count', 1)
            ->assertJsonPath('latest.display_name', 'Siti P.')
            ->assertJsonPath('latest_scan.status', 'already_recorded')
            ->assertDontSee('Siti Aminah Putri');

        $this->actingAs($adminDesa)->get(route('attendance.display'))->assertForbidden();
        $this->actingAs($developer)->getJson(route('attendance.display-data'))->assertForbidden();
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
