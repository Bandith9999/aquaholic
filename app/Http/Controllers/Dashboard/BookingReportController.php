<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Marks a lesson as done once it has ended, with an optional note and photos. The user sees the note
 * once an admin approves it. The photos show swimmers, so they are kept out of public/uploads and only
 * sent to admins, the lesson's coach and the coach of the swimmer's next lesson.
 */
class BookingReportController extends Controller
{
    /** Mark as done, or change the report of a lesson that is already done. */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('report', $booking);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:3000'],
            'approve' => ['nullable', 'boolean'],
            'swimmer' => ['nullable', 'integer', ...($booking->swimmer_id ? [] : [Rule::exists('swimmers', 'id')->where('customer_id', $booking->customer_id ?? 0)])],
            'move_to' => ['nullable', 'string'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*.image' => ['nullable', 'string', 'max:500', 'required_without:photos.*.file'],
            'photos.*.file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('aquaholic.uploads.max_kb')],
        ], ['photos.max' => 'Add up to 6 photos.']);

        if (! in_array($booking->status, ['confirmed', 'done'], true)) {
            throw ValidationException::withMessages(['status' => 'Confirm this lesson first.']);
        }
        if (! $booking->endsAt()->isPast()) {
            throw ValidationException::withMessages(['status' => 'This lesson has not ended yet.']);
        }

        $note = isset($data['note']) ? str_replace("\r\n", "\n", $data['note']) : null;
        $isChanged = $note !== $booking->report_note;
        // only an admin approves; a note the coach changes needs approval again
        $isApproved = $note !== null && ($request->user()->isAdmin()
            ? $request->boolean('approve', $booking->report_approved_at !== null)
            : $booking->report_approved_at !== null && ! $isChanged);

        $previousStatus = $booking->status;
        $previousPhotos = $booking->report_photos ?? [];
        $photos = $this->savedPhotos($request, $booking, $data['photos'] ?? []);
        $booking->update([
            'status' => 'done',
            'swimmer_id' => $booking->swimmer_id ?? $data['swimmer'] ?? null,
            'report_note' => $note,
            'report_photos' => $photos,
            'report_approved_at' => $isApproved ? ($booking->report_approved_at ?? now()) : null,
            'handled_by_id' => $request->user()->id,
            'handled_at' => now(),
        ]);
        // one step up or back; anything else is from an old page and changes nothing
        $swimmer = $booking->load('swimmer')->swimmer;
        if ($swimmer && isset($data['move_to']) && in_array($data['move_to'], [$swimmer->levelAfter(), $swimmer->levelAfter(-1)], true)) {
            $swimmer->moveTo($data['move_to']);
        }
        foreach (array_diff($previousPhotos, $photos) as $name) {
            Storage::disk('local')->delete($booking->reportFolder().'/'.$name);
        }
        if ($isChanged && $note !== null && ! $request->user()->isAdmin()) {
            Notify::coachNote($booking);
        } else {
            Notify::bookingChanged($booking, $request->user(), $previousStatus, $booking->coach_id);
        }

        return back()->with('success', match (true) {
            $request->boolean('approve') && $booking->noteStatus() === 'approved' => 'Note approved. The parent can see it now.',
            $previousStatus === 'done' => 'Report saved.',
            default => 'Booking '.$booking->ref.' finished.',
        });
    }

    public function photo(Booking $booking, string $name): StreamedResponse
    {
        Gate::authorize('viewPhoto', $booking);
        $path = $booking->reportFolder().'/'.$name;
        abort_unless(in_array($name, $booking->report_photos ?? [], true) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    /**
     * File names in the order sent: photos the report already has are kept, new files are stored.
     *
     * @param  array<int, array<string, mixed>>  $sent
     * @return list<string>
     */
    private function savedPhotos(Request $request, Booking $booking, array $sent): array
    {
        $photos = [];
        foreach ($sent as $i => $photo) {
            $upload = $request->file("photos.$i.file");
            $name = $upload ? basename($upload->store($booking->reportFolder(), 'local')) : basename($photo['image'] ?? '');
            if ($upload || in_array($name, $booking->report_photos ?? [], true)) {
                $photos[] = $name;
            }
        }

        return array_values(array_unique($photos));
    }
}
