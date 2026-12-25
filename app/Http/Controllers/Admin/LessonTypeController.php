<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LessonType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: lesson prices (shown on the Pricing and Book pages). */
class LessonTypeController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('dashboard/prices', [
            'lessons' => LessonType::orderBy('sort_order')->get()->map(fn (LessonType $l) => [
                'id' => $l->id, 'name' => $l->name, 'ratio' => $l->ratio, 'prices' => $l->prices,
            ]),
            'lengths' => config('aquaholic.lengths'),
            'packageDiscounts' => config('aquaholic.package_discounts'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $lengths = config('aquaholic.lengths');
        $rules = ['lessons' => ['required', 'array'], 'lessons.*.id' => ['required', 'exists:lesson_types,id'], 'lessons.*.name' => ['required', 'string', 'max:40']];
        foreach ($lengths as $len) {
            $rules["lessons.*.prices.$len"] = ['required', 'integer', 'min:0', 'max:1000'];
        }
        $data = $request->validate($rules);

        foreach ($data['lessons'] as $row) {
            LessonType::whereKey($row['id'])->update([
                'name' => $row['name'],
                'prices' => json_encode(collect($lengths)->mapWithKeys(fn ($l) => [(string) $l => (int) $row['prices'][$l]])),
            ]);
        }

        return back()->with('success', 'Prices saved.');
    }
}
