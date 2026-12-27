<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Support\Notify;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Saves a signed-in user's question from the Contact page, with the name and phone number of their account. */
class EnquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $customer = $request->user('customer');

        Notify::enquiryReceived(Enquiry::create([...$data, 'name' => $customer->name, 'contact' => $customer->phone]));

        return response()->json(['saved' => true], 201);
    }
}
