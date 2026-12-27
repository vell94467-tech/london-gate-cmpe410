<?php
namespace App\Http\Controllers;

use App\Services\VisaCatalogue;
use App\Http\Requests\SubmitTravelRequest;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TravelRequestController extends Controller
{
    public function create(Request $request)
    {
        $kind = $request->route('kind') ?? 'contact';
        $visa = $kind === 'visa' && is_string($request->query('visa')) ? app(VisaCatalogue::class)->find($request->query('visa')) : null;
        return Inertia::render('Public/Request',[
            'kind'=>$kind, 'destination'=>mb_substr((string)$request->query('destination',''),0,100),
            'selectedVisa'=>$visa ? array_intersect_key($visa, array_flip(['id', 'name', 'type'])) : null,
            'today'=>now()->toDateString(),
        ]);
    }

    public function store(SubmitTravelRequest $request)
    {
        $kind = $request->route('kind') ?? 'contact';
        $data = $request->validated();
        $reference = null;
        if ($kind === 'visa') {
            if (! empty($data['visa_id'])) {
                $visa = app(VisaCatalogue::class)->find($data['visa_id']);
                if (! $visa) {
                    return back()->withErrors(['visa_id'=>'This visa is no longer listed. Please choose a visa from the guide or contact our team.']);
                }
                $data['catalogue_id'] = $visa['id'];
                $data['catalogue_name'] = $visa['name'];
                $data['catalogue_type'] = $visa['type'];
                $data['country'] = $visa['name'];
                $data['visa_type'] = $visa['type'];
            }
            unset($data['visa_id']);
            // Keep the original request columns compatible with the legacy tracking page.
            $data['country'] = mb_substr($data['country'], 0, 100);
            $data['visa_type'] = mb_substr($data['visa_type'], 0, 100);
            $reference = 'REF-'.strtoupper(Str::random(12));
            $data['reference_number'] = $reference;
        }
        $table = match($kind) { 'flight'=>'ticket_requests','hotel'=>'hotel_requests','visa'=>'visa_requests',default=>'contact_requests' };
        try { DB::table($table)->insert($data); }
        catch (QueryException $exception) {
            report($exception);
            return back()->withErrors(['request'=>'Your request could not be saved right now. Please send your details to our team on WhatsApp.']);
        }
        return back()->with('success',$reference ? 'Your visa inquiry has been sent to our team. We will call you on the phone number you provided. Your reference is '.$reference.'.' : 'Your request has been received. Our team will contact you to discuss the details.');
    }

    public function visas()
    {
        $visas = app(VisaCatalogue::class)->publicEntries();
        return Inertia::render('Public/Visas',['visas'=>$visas]);
    }
}
