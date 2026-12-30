<?php

namespace App\Http\Controllers;

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\AttendanceScanEvent;
use App\Models\Jamaah;
use App\Models\RfidCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'event_id' => ['nullable', 'integer', Rule::exists('attendance_events', 'id')],
            'records_page' => ['nullable', 'integer', 'min:1'],
            'cards_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $events = AttendanceEvent::withCount('records')
            ->orderByDesc('held_on')
            ->orderByDesc('id')
            ->take(30)
            ->get()
            ->map(fn (AttendanceEvent $event) => [
                'id' => $event->id,
                'name' => $event->name,
                'held_on' => $event->held_on->format('Y-m-d'),
                'held_on_label' => $event->held_on->format('d/m/Y'),
                'is_active' => $event->is_active,
                'attendance_count' => $event->records_count,
            ]);

        $activeEvent = AttendanceEvent::where('is_active', true)->first();
        $selectedEvent = isset($validated['event_id'])
            ? AttendanceEvent::findOrFail($validated['event_id'])
            : ($activeEvent ?? AttendanceEvent::latest('held_on')->latest('id')->first());

        $records = $selectedEvent
            ? AttendanceRecord::with(['jamaah.kelompok.desa'])
                ->where('attendance_event_id', $selectedEvent->id)
                ->latest('scanned_at')
                ->paginate(25, ['*'], 'records_page')
                ->withQueryString()
                ->through(fn (AttendanceRecord $record) => [
                    'id' => $record->id,
                    'nama_lengkap' => $record->jamaah->nama_lengkap,
                    'kelompok' => $record->jamaah->kelompok?->nama_kelompok,
                    'desa' => $record->jamaah->kelompok?->desa?->nama_desa,
                    'scanned_at' => $record->scanned_at->format('d/m/Y H:i:s'),
                ])
            : null;

        $rfidCards = RfidCard::with(['jamaah.kelompok.desa'])
            ->orderByRaw('jamaah_id IS NOT NULL')
            ->orderByDesc('last_scanned_at')
            ->paginate(20, ['*'], 'cards_page')
            ->withQueryString()
            ->through(fn (RfidCard $card) => [
                'id' => $card->id,
                'uid' => $card->uid,
                'is_active' => $card->is_active,
                'last_scanned_at' => $card->last_scanned_at?->format('d/m/Y H:i:s'),
                'jamaah' => $card->jamaah ? [
                    'id' => $card->jamaah->id,
                    'nama_lengkap' => $card->jamaah->nama_lengkap,
                    'kelompok' => $card->jamaah->kelompok?->nama_kelompok,
                ] : null,
            ]);

        return Inertia::render('Attendance/Index', [
            'events' => $events,
            'activeEventId' => $activeEvent?->id,
            'selectedEventId' => $selectedEvent?->id,
            'records' => $records,
            'rfidCards' => $rfidCards,
            'stats' => [
                'registeredCards' => RfidCard::whereNotNull('jamaah_id')->count(),
                'pendingCards' => RfidCard::whereNull('jamaah_id')->count(),
                'todayAttendance' => $activeEvent?->records()->count() ?? 0,
            ],
            'deviceConfigured' => (bool) config('attendance.rfid_device_token'),
            'scanEndpoint' => url('/api/rfid/scan'),
        ]);
    }

    public function display()
    {
        return Inertia::render('Attendance/Display', [
            'initialData' => $this->buildDisplayData(),
        ]);
    }

    public function displayData()
    {
        return response()->json($this->buildDisplayData());
    }

    public function searchJamaah(Request $request)
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $jamaahs = Jamaah::with('kelompok.desa')
            ->where('nama_lengkap', 'like', '%'.$validated['q'].'%')
            ->orderBy('nama_lengkap')
            ->take(15)
            ->get(['id', 'nama_lengkap', 'kelompok_id'])
            ->map(fn (Jamaah $jamaah) => [
                'id' => $jamaah->id,
                'nama_lengkap' => $jamaah->nama_lengkap,
                'kelompok' => $jamaah->kelompok?->nama_kelompok,
                'desa' => $jamaah->kelompok?->desa?->nama_desa,
            ]);

        return response()->json(['jamaahs' => $jamaahs]);
    }

    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'held_on' => ['required', 'date'],
        ]);

        $event = DB::transaction(function () use ($request, $validated): AttendanceEvent {
            AttendanceEvent::where('is_active', true)->update(['is_active' => false]);

            return AttendanceEvent::create([
                ...$validated,
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);
        });

        return redirect()->route('attendance.index', ['event_id' => $event->id])
            ->with('success', 'Kegiatan dibuat dan diaktifkan. Scan berikutnya akan masuk ke kegiatan ini.');
    }

    public function updateEventStatus(Request $request, AttendanceEvent $attendanceEvent)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($attendanceEvent, $validated): void {
            if ($validated['is_active']) {
                AttendanceEvent::where('is_active', true)->update(['is_active' => false]);
            }

            $attendanceEvent->update(['is_active' => $validated['is_active']]);
        });

        return redirect()->route('attendance.index', ['event_id' => $attendanceEvent->id])
            ->with('success', $attendanceEvent->is_active
                ? 'Kegiatan diaktifkan untuk menerima scan.'
                : 'Kegiatan ditutup. Scan baru tidak akan ditambahkan ke kegiatan ini.');
    }

    public function assignCard(Request $request, RfidCard $rfidCard)
    {
        if ($rfidCard->jamaah_id !== null) {
            return back()->with('error', 'Kartu ini sudah terhubung dengan jamaah.');
        }

        $validated = $request->validate([
            'jamaah_id' => [
                'required',
                'integer',
                'exists:jamaahs,id',
                Rule::unique('rfid_cards', 'jamaah_id'),
            ],
        ]);

        $rfidCard->update(['jamaah_id' => $validated['jamaah_id']]);

        return back()->with('success', 'Kartu RFID berhasil didaftarkan ke jamaah.');
    }

    public function updateCardStatus(Request $request, RfidCard $rfidCard)
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $rfidCard->update(['is_active' => $validated['is_active']]);

        return back()->with('success', $rfidCard->is_active
            ? 'Kartu RFID diaktifkan.'
            : 'Kartu RFID dinonaktifkan.');
    }

    private function buildDisplayData(): array
    {
        $event = AttendanceEvent::withCount('records')
            ->where('is_active', true)
            ->first();

        if (! $event) {
            return [
                'event' => null,
                'attendance_count' => 0,
                'latest' => null,
                'latest_scan' => null,
                'recent' => [],
            ];
        }

        $records = AttendanceRecord::with('jamaah:id,nama_lengkap')
            ->where('attendance_event_id', $event->id)
            ->latest('id')
            ->take(8)
            ->get();
        $latestScan = AttendanceScanEvent::with('jamaah:id,nama_lengkap')
            ->where('attendance_event_id', $event->id)
            ->latest('id')
            ->first();

        $formatRecord = fn (AttendanceRecord $record) => [
            'id' => $record->id,
            'display_name' => $this->displayName($record->jamaah->nama_lengkap),
            'time' => $record->scanned_at->format('H:i'),
        ];

        return [
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'held_on' => $event->held_on->format('d/m/Y'),
            ],
            'attendance_count' => $event->records_count,
            'latest' => $records->first() ? $formatRecord($records->first()) : null,
            'latest_scan' => $latestScan ? [
                'id' => $latestScan->id,
                'status' => $latestScan->status,
                'display_name' => $this->displayName($latestScan->jamaah->nama_lengkap),
                'time' => $latestScan->scanned_at->format('H:i'),
            ] : null,
            'recent' => $records->map($formatRecord)->values(),
        ];
    }

    private function displayName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($parts) < 2) {
            return $parts[0] ?? '';
        }

        return $parts[0].' '.Str::upper(mb_substr(end($parts), 0, 1)).'.';
    }
}
