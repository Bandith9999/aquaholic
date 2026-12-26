<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Saves a copy of a signed-in user's Contact page enquiry (they also send it on Telegram). */
class EnquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['nullable', 'string', 'max:120'],
            'swimmer_age' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'string', 'max:120'],
            'lesson_type' => ['nullable', 'string', 'max:60'],
            'session_length' => ['nullable', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:3000'],
        ]);

        Notify::enquiryReceived(Enquiry::create($data));

        return response()->json(['saved' => true], 201);
    }
}
