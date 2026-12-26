<?php

namespace Tests;

use App\Models\Customer;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /** Sends a website form as a signed-in user, then goes back to the staff login as the default. */
    protected function sendAsUser(string $url, array $data): TestResponse
    {
        Auth::guard('customer')->setUser(Customer::factory()->create());
        $response = $this->postJson($url, $data);
        Auth::shouldUse('web');

        return $response;
    }
    //
}
