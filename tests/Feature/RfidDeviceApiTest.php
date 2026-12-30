<?php

namespace Tests\Feature;

use App\Models\AttendanceEvent;
use App\Models\Desa;
use App\Models\Jamaah;
use App\Models\Kelompok;
use App\Models\RfidCard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RfidDeviceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['attendance.rfid_device_token' => 'test-device-token']);
    }

    public function test_scan_api_requires_a_valid_device_token(): void
    {
        $this->postJson('/api/rfid/scan', ['uid' => 'AA BB CC DD'])
            ->assertUnauthorized();

        $this->withToken('invalid-token')
            ->postJson('/api/rfid/scan', ['uid' => 'AA BB CC DD'])
            ->assertUnauthorized();

        $this->assertDatabaseCount('rfid_cards', 0);
    }

    public function test_unknown_card_is_queued_then_registered_card_records_attendance_once(): void
    {
        $unknownResponse = $this->scan('AA BB CC DD');
        $unknownResponse->assertOk()->assertJsonPath('status', 'registration_pending');
        $card = RfidCard::where('uid', 'AA BB CC DD')->firstOrFail();
        $this->assertNull($card->jamaah_id);

        $desa = Desa::create(['nama_desa' => 'Desa Uji', 'kode_desa' => 'U']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok Uji']);
        $jamaah = Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'nama_lengkap' => 'Jamaah Uji RFID',
            'jenis_kelamin' => 'L',
        ]);
        $card->update(['jamaah_id' => $jamaah->id]);
        $event = AttendanceEvent::create([
            'name' => 'Pengajian rutin',
            'held_on' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->scan('AA BB CC DD')
            ->assertOk()
            ->assertJsonPath('status', 'recorded')
            ->assertJsonPath('name', 'Jamaah Uji RFID');

        $this->scan('AA BB CC DD')
            ->assertOk()
            ->assertJsonPath('status', 'already_recorded');

        $this->assertDatabaseCount('attendance_records', 1);
        $this->assertDatabaseCount('attendance_scan_events', 2);
        $this->assertDatabaseHas('attendance_scan_events', [
            'attendance_event_id' => $event->id,
            'jamaah_id' => $jamaah->id,
            'status' => 'already_recorded',
        ]);
    }

    public function test_registered_card_cannot_record_without_an_active_event(): void
    {
        $desa = Desa::create(['nama_desa' => 'Desa Uji', 'kode_desa' => 'U']);
        $kelompok = Kelompok::create(['desa_id' => $desa->id, 'nama_kelompok' => 'Kelompok Uji']);
        $jamaah = Jamaah::create([
            'kelompok_id' => $kelompok->id,
            'nama_lengkap' => 'Jamaah Tanpa Kegiatan',
            'jenis_kelamin' => 'P',
        ]);
        RfidCard::create(['uid' => '11 22 33 44', 'jamaah_id' => $jamaah->id]);

        $this->scan('11 22 33 44')
            ->assertOk()
            ->assertJsonPath('status', 'no_active_event');

        $this->assertDatabaseCount('attendance_records', 0);
    }

    private function scan(string $uid)
    {
        return $this->withToken('test-device-token')
            ->postJson('/api/rfid/scan', ['uid' => $uid]);
    }
}
