<?php

namespace App\Http\Controllers;

use App\Accounting\Access;
use App\Http\Requests\TravelChecklistRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class TravelChecklistController extends Controller
{
    public function create(Request $request)
    {
        Access::check($request->user(), 'inquiries');

        return $this->page();
    }

    public function store(TravelChecklistRequest $request)
    {
        $key = config('services.openai.key');
        if (! $key) {
            return back()->withInput()->withErrors(['checklist' => 'Ask your administrator to configure the AI service.']);
        }

        $trip = $request->validated();

        try {
            $response = Http::withToken($key)->acceptJson()->connectTimeout(5)->timeout(25)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => config('services.openai.model'),
                    'store' => false,
                    'max_output_tokens' => 600,
                    'instructions' => 'Draft a concise pre-travel preparation checklist in plain text for agency staff. Suggest what to verify with official sources. Do not assert visa eligibility, legal requirements, fees, processing times or entry rules. Do not add links or request personal details.',
                    'input' => "Destination: {$trip['destination']}. Trip purpose: {$trip['purpose']}.",
                ]);
        } catch (ConnectionException) {
            return $this->unavailable();
        }

        if (! $response->successful() || $response->json('status') !== 'completed') {
            return $this->unavailable();
        }

        $checklist = collect($response->json('output', []))
            ->where('type', 'message')
            ->flatMap(fn (array $message) => $message['content'] ?? [])
            ->where('type', 'output_text')
            ->pluck('text')
            ->implode("\n");

        return trim($checklist) === '' ? $this->unavailable() : $this->page($trip, $checklist);
    }

    private function unavailable()
    {
        return back()->withInput()->withErrors(['checklist' => 'The AI service is temporarily unavailable. Please try again.']);
    }

    private function page(array $trip = [], ?string $checklist = null)
    {
        return response()->view('travel-checklist', [
            'destinations' => TravelChecklistRequest::DESTINATIONS,
            'purposes' => TravelChecklistRequest::PURPOSES,
            'trip' => $trip,
            'checklist' => $checklist,
            'configured' => filled(config('services.openai.key')),
        ])->header('Cache-Control', 'private, no-store');
    }
}
