<?php

namespace App\Http\Controllers;

use App\Actions\OdometerActions;
use App\Enums\OdometerReadingStatusEnum;
use App\Models\OdometerReading;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OdometerReadingController extends Controller
{
    public function index(OdometerActions $odometer): View
    {
        $readings = OdometerReading::with(['vehicle', 'user'])->where('status', OdometerReadingStatusEnum::Suspicious)->oldest('date')->get();

        return view('odometer-readings.index', [
            'readings' => $readings,
            'reasons' => $readings->mapWithKeys(fn (OdometerReading $reading): array => [$reading->id => $odometer->holdReason($reading)]),
        ]);
    }

    public function photo(OdometerReading $reading): StreamedResponse
    {
        abort_unless($reading->photo_url && Storage::disk($reading->disk)->exists($reading->photo_url), 404);

        return Storage::disk($reading->disk)->response($reading->photo_url);
    }

    public function approve(OdometerReading $reading, OdometerActions $odometer): RedirectResponse
    {
        $odometer->resolve($reading, true);

        return to_route('odometer-readings.index')->with('success', __('Reading approved.'));
    }

    public function reject(Request $request, OdometerReading $reading, OdometerActions $odometer): RedirectResponse
    {
        $odometer->resolve($reading, false, $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => __('Reason')])['reason']);

        return to_route('odometer-readings.index')->with('success', __('Reading rejected.'));
    }
}
