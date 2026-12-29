<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Hoja de vida: servicios, piezas instaladas y lecturas de un vehículo. */
class VehicleHistoryController extends Controller
{
    public function __invoke(Request $request, Vehicle $vehicle): View
    {
        return view('vehicles.history', [
            'vehicle' => $vehicle->load('company'),
            'serviceRequests' => $vehicle->serviceRequests()->with(['mechanic', 'externalService', 'serviceOrder.labors.jobType', 'serviceOrder.customerParts'])->visibleTo($request->user())->latest('date')->get(),
            'partAlerts' => $vehicle->partAlerts()->with(['alert', 'materialIssueLine.batch.purchaseOrderLine.item'])->latest('installed_on')->get(),
            'readings' => $vehicle->odometerReadings()->with('user')->latest('date')->limit(100)->get(),
        ]);
    }
}
