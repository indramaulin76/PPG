<?php

namespace App\Http\Controllers;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\AttendanceScanEvent;
use App\Models\RfidCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RfidDeviceController extends Controller
{
    public function scan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uid' => [
                'required',
                'string',
                'max:29',
                'regex:/^(?:[A-Fa-f0-9]{2})(?: [A-Fa-f0-9]{2}){3,9}$/',
            ],
        ]);
        $uid = strtoupper($validated['uid']);

        $result = DB::transaction(function () use ($uid): array {
            $card = RfidCard::where('uid', $uid)->lockForUpdate()->first();

            if (! $card) {
                $card = RfidCard::firstOrCreate(
                    ['uid' => $uid],
                    ['last_scanned_at' => now(), 'is_active' => true]
                );
            }

            $card->last_scanned_at = now();
            $card->save();

            if (! $card->is_active) {
                return [
                    'status' => 'card_disabled',
                    'message' => 'Kartu ini dinonaktifkan.',
                ];
            }

            if (! $card->jamaah_id) {
                return [
                    'status' => 'registration_pending',
                    'message' => 'Kartu belum didaftarkan. Hubungkan kartu ke jamaah melalui halaman admin.',
                ];
            }

            $event = AttendanceEvent::where('is_active', true)->lockForUpdate()->first();
            if (! $event) {
                return [
                    'status' => 'no_active_event',
                    'message' => 'Belum ada kegiatan pengajian yang aktif.',
                ];
            }

            $record = AttendanceRecord::where('attendance_event_id', $event->id)
                ->where('jamaah_id', $card->jamaah_id)
                ->first();

            if ($record) {
                AttendanceScanEvent::create([
                    'attendance_event_id' => $event->id,
                    'jamaah_id' => $card->jamaah_id,
                    'rfid_card_id' => $card->id,
                    'status' => 'already_recorded',
                    'scanned_at' => now(),
                ]);

                return [
                    'status' => 'already_recorded',
                    'message' => 'Kehadiran jamaah sudah tercatat untuk kegiatan ini.',
                    'name' => $card->jamaah->nama_lengkap,
                    'event' => $event->name,
                ];
            }

            $scannedAt = now();
            AttendanceRecord::create([
                'attendance_event_id' => $event->id,
                'jamaah_id' => $card->jamaah_id,
                'rfid_card_id' => $card->id,
                'scanned_at' => $scannedAt,
            ]);
            AttendanceScanEvent::create([
                'attendance_event_id' => $event->id,
                'jamaah_id' => $card->jamaah_id,
                'rfid_card_id' => $card->id,
                'status' => 'recorded',
                'scanned_at' => $scannedAt,
            ]);

            return [
                'status' => 'recorded',
                'message' => 'Kehadiran berhasil dicatat.',
                'name' => $card->jamaah->nama_lengkap,
                'event' => $event->name,
            ];
        });

        return response()->json($result);
    }
}
