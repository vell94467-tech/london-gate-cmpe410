<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TravelChecklistTest extends TestCase
{
    private function staff(string $role): User
    {
        return new User(['username' => 'test-staff', 'role' => 'staff', 'accounting_role' => $role]);
    }

    public function test_only_inquiry_staff_can_access_or_generate_a_checklist(): void
    {
        Http::fake();
        $this->get(route('books.travel-checklist.create'))->assertRedirect(route('login'));
        $this->actingAs($this->staff('viewer'))->get(route('books.travel-checklist.create'))->assertForbidden();
        $this->post(route('books.travel-checklist.store'), ['destination' => 'France', 'purpose' => 'Tourism'])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_request_sends_only_trip_fields_and_displays_plain_text(): void
    {
        config(['services.openai.key' => 'test-only-key']);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [
                ['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '<script>Draft checklist</script>']]],
            ],
        ])]);

        $this->actingAs($this->staff('employee'))->get(route('books.travel-checklist.create'))->assertOk();
        $this->post(route('books.travel-checklist.store'), [
            'destination' => 'France',
            'purpose' => 'Tourism',
            'phone' => 'private-contact-value',
        ])->assertOk()->assertSee('<script>Draft checklist</script>')
            ->assertDontSee('<script>Draft checklist</script>', false);

        Http::assertSent(fn (Request $request) => $request['input'] === 'Destination: France. Trip purpose: Tourism.'
            && $request['store'] === false);
    }

    public function test_bad_input_and_provider_outages_are_reported(): void
    {
        config(['services.openai.key' => 'test-only-key']);
        Http::fake(['api.openai.com/v1/responses' => Http::response(['error' => 'Private provider detail'], 503)]);
        $page = route('books.travel-checklist.create');
        $store = route('books.travel-checklist.store');
        $this->actingAs($this->staff('employee'))->from($page)->post($store, [
            'destination' => 'Private text',
            'purpose' => 'Tourism',
        ])->assertRedirect($page)->assertSessionHasErrors('destination');
        Http::assertNothingSent();

        $this->from($page)->post($store, ['destination' => 'France', 'purpose' => 'Tourism'])
            ->assertRedirect($page)->assertSessionHasErrors([
                'checklist' => 'The AI service is temporarily unavailable. Please try again.',
            ]);
    }
}
