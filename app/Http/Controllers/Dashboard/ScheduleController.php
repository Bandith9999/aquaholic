<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\CoachAvailability;
use App\Models\CoachTimeOff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** A coach's usual weekly hours and time off, used by the booking page. */
class ScheduleController extends Controller
{
    public function edit(Coach $coach): Response
    {
        Gate::authorize('manageSchedule', $coach);

        return Inertia::render('dashboard/coach-schedule', [
            'coach' => $coach->only(['slug', 'name']),
            'weekdays' => CoachAvailability::WEEKDAYS,
            'hours' => $coach->availabilities->map(fn ($a) => [
                'weekday' => $a->weekday, 'start' => substr($a->start_time, 0, 5), 'end' => substr($a->end_time, 0, 5),
            ]),
            'timeOff' => $coach->timeOffs()->whereDate('date', '>=', today())->get()->map(fn ($o) => [
                'id' => $o->id, 'date' => $o->date->format('Y-m-d'),
                'start' => $o->start_time ? substr($o->start_time, 0, 5) : null,
                'end' => $o->end_time ? substr($o->end_time, 0, 5) : null,
                'reason' => $o->reason,
            ]),
        ]);
    }

    public function update(Request $request, Coach $coach): RedirectResponse
    {
        Gate::authorize('manageSchedule', $coach);

        $data = $request->validate([
            'hours' => ['present', 'array', 'max:50'],
            'hours.*.weekday' => ['required', Rule::in(CoachAvailability::WEEKDAYS)],
            'hours.*.start' => ['required', 'date_format:H:i'],
            'hours.*.end' => ['required', 'date_format:H:i', 'after:hours.*.start'],
        ]);

        // blocks on the same day must not overlap
        foreach (collect($data['hours'])->groupBy('weekday') as $day => $rows) {
            $sorted = $rows->sortBy('start')->values();
            for ($i = 1; $i < $sorted->count(); $i++) {
                if ($sorted[$i]['start'] < $sorted[$i - 1]['end']) {
                    throw ValidationException::withMessages(['hours' => "Two blocks of hours overlap on {$day}."]);
                }
            }
        }

        DB::transaction(function () use ($coach, $data) {
            $coach->availabilities()->delete();
            foreach ($data['hours'] as $row) {
                $coach->availabilities()->create(['weekday' => $row['weekday'], 'start_time' => $row['start'], 'end_time' => $row['end']]);
            }
        });

        return back()->with('success', 'Weekly hours saved.');
    }

    public function storeTimeOff(Request $request, Coach $coach): RedirectResponse
    {
        Gate::authorize('manageSchedule', $coach);

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start' => ['nullable', 'date_format:H:i', 'required_with:end'],
            'end' => ['nullable', 'date_format:H:i', 'required_with:start', 'after:start'],
            'reason' => ['nullable', 'string', 'max:150'],
        ]);

        $coach->timeOffs()->create([
            'date' => $data['date'], 'start_time' => $data['start'] ?? null, 'end_time' => $data['end'] ?? null, 'reason' => $data['reason'] ?? null,
        ]);

        return back()->with('success', 'Time off added.');
    }

    public function destroyTimeOff(Coach $coach, CoachTimeOff $timeOff): RedirectResponse
    {
        Gate::authorize('manageSchedule', $coach);
        abort_unless($timeOff->coach_id === $coach->id, 404);
        $timeOff->delete();

        return back()->with('success', 'Time off removed.');
    }
}
