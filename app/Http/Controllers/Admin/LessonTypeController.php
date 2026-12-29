<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LessonType;
use App\Models\PaymentSetting;
use App\Models\SessionLength;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: lesson types, session lengths and prices (shown on the Pricing, Book and Contact pages). */
class LessonTypeController extends Controller
{
    public function index(): Response
    {
        $lengths = SessionLength::discounts();

        return Inertia::render('dashboard/prices', [
            'lengths' => collect($lengths)->map(fn (int $discount, int $minutes) => ['minutes' => $minutes, 'discount' => $discount])->values(),
            // prices are in the same order as the lengths
            'lessons' => LessonType::orderBy('sort_order')->orderBy('id')->get()->map(fn (LessonType $l) => [
                'id' => $l->id, 'name' => $l->name, 'name_km' => $l->name_km ?? '', 'swimmers' => (int) Str::after($l->ratio, ':'),
                'prices' => array_map(fn (int $minutes) => $l->prices[$minutes] ?? '', array_keys($lengths)),
            ]),
            'payment' => PaymentSetting::current()->toDashboardArray(), // saved by PaymentSettingController
        ]);
    }

    /** Save the whole table: the order of the lessons is the order on the website. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lengths' => ['required', 'array', 'list', 'min:1', 'max:6'],
            'lengths.*.minutes' => ['required', 'integer', 'min:10', 'max:240', 'distinct'],
            'lengths.*.discount' => ['required', 'integer', 'min:0', 'max:10000'],
            'lessons' => ['required', 'array', 'list', 'min:1', 'max:12'],
            'lessons.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('lesson_types', 'id')->withoutTrashed()],
            'lessons.*.name' => ['required', 'string', 'max:40'],
            'lessons.*.name_km' => ['nullable', 'string', 'max:60'],
            'lessons.*.swimmers' => ['required', 'integer', 'min:1', 'max:30'],
            'lessons.*.prices' => ['required', 'array', 'list', 'size:'.count((array) $request->input('lengths'))],
            'lessons.*.prices.*' => ['required', 'integer', 'min:0', 'max:1000'],
            'removed' => ['nullable', 'array'],
            'removed.*' => ['integer'],
        ], [
            'lengths.*.minutes.distinct' => 'Two columns have the same number of minutes.',
            'lessons.*.name.required' => 'Every lesson needs a name.',
            'lessons.*.prices.*.required' => 'Fill in every price.',
        ], [
            'lengths.*.minutes' => 'minutes', 'lengths.*.discount' => 'package discount',
            'lessons.*.swimmers' => 'swimmers', 'lessons.*.prices.*' => 'price',
        ]);

        $minutes = array_map(intval(...), array_column($data['lengths'], 'minutes'));
        foreach ($data['lessons'] as $row) {
            foreach ($row['prices'] as $i => $price) {
                if ($price * 10 < $data['lengths'][$i]['discount']) {
                    throw ValidationException::withMessages(['lengths' => "The {$minutes[$i]} min package discount is more than 10 sessions of {$row['name']}."]);
                }
            }
        }

        $this->requireLinks($data['lessons']);

        DB::transaction(function () use ($data, $minutes) {
            SessionLength::whereNotIn('minutes', $minutes)->delete();
            foreach ($data['lengths'] as $i => $length) {
                SessionLength::updateOrCreate(['minutes' => $minutes[$i]], ['package_discount' => (int) $length['discount']]);
            }

            LessonType::whereKey($data['removed'] ?? [])->whereKeyNot(array_filter(array_column($data['lessons'], 'id')))->delete();
            foreach ($data['lessons'] as $position => $row) {
                $lesson = isset($row['id']) ? LessonType::findOrFail($row['id']) : new LessonType(['slug' => $this->newSlug($row['name'])]);
                $lesson->fill([
                    'name' => $row['name'],
                    'name_km' => $row['name_km'] ?? null,
                    'ratio' => '1:'.(int) $row['swimmers'],
                    'prices' => array_combine($minutes, array_map(intval(...), $row['prices'])),
                    'sort_order' => $position,
                ])->save();
            }
        });

        return back()->with('success', 'Lessons and prices saved.');
    }

    /**
     * Parents pay with an ABA link made for the amount, so a new total price needs one first (PaymentSettingController).
     *
     * @param  list<array{swimmers: int|string, prices: list<int|string>}>  $lessons
     */
    private function requireLinks(array $lessons): void
    {
        $totals = collect($lessons)->flatMap(fn (array $row) => array_map(fn ($price) => (int) $price * (int) $row['swimmers'], $row['prices']))->filter()->unique()->sort();
        $missing = $totals->diff(array_keys(PaymentSetting::lessonsByTotal()))->diff(array_keys(PaymentSetting::current()->links));
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages(['links' => 'Add the ABA link for '.$missing->map(fn (int $total) => '$'.$total)->join(', ', ' and ').' first.']);
        }
    }

    private function newSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'lesson';
        $slug = $base;
        for ($i = 2; LessonType::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
