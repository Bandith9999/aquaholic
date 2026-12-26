<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Marks a lesson as done once it has ended, with an optional note and photos. The photos show
 * swimmers, so they are kept out of public/uploads and only sent to admins and the lesson's coach.
 */
class BookingReportController extends Controller
{
    /** Mark as done, or change the report of a lesson that is already done. */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('report', $booking);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:3000'],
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

        $previousStatus = $booking->status;
        $previousPhotos = $booking->report_photos ?? [];
        $photos = $this->savedPhotos($request, $booking, $data['photos'] ?? []);
        $booking->update([
            'status' => 'done',
            'report_note' => $data['note'] ?? null,
            'report_photos' => $photos,
            'handled_by_id' => $request->user()->id,
            'handled_at' => now(),
        ]);
        foreach (array_diff($previousPhotos, $photos) as $name) {
            Storage::disk('local')->delete($booking->reportFolder().'/'.$name);
        }
        Notify::bookingChanged($booking, $request->user(), $previousStatus, $booking->coach_id);

        return back()->with('success', $previousStatus === 'done' ? 'Report saved.' : 'Booking '.$booking->ref.' marked as done.');
    }

    public function photo(Booking $booking, string $name): StreamedResponse
    {
        Gate::authorize('viewReport', $booking);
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
