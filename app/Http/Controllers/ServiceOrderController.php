<?php

namespace App\Http\Controllers;

use App\Models\ServiceOrder;
use App\Models\ServiceOrderEvidence;
use App\Models\ServiceOrderSignature;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceOrderController extends Controller
{
    public function index(): View
    {
        return view('service-orders.index', [
            'serviceRequests' => ServiceRequest::with(['vehicle', 'mechanic', 'serviceOrder.workshop', 'externalService'])->latest('id')->get(),
        ]);
    }

    public function show(ServiceOrder $order): View
    {
        $order->load(['serviceRequest.vehicle', 'serviceRequest.mechanic', 'workshop', 'serviceOrderChecklists.answers.item', 'evidences', 'signatures', 'locationEvents',
            'labors.jobType', 'pauses', 'materialIssues.materialIssueLines.batch.purchaseOrderLine.item', 'materialReturns.user', 'materialReturns.materialReturnLines.materialIssueLine.batch.purchaseOrderLine.item',
            'externalExpenses.registeredBy', 'externalExpenses.resolvedBy', 'voids.requestedBy', 'voids.authorizedBy']);

        return view('service-orders.show', ['order' => $order]);
    }

    public function evidence(ServiceOrderEvidence $evidence): StreamedResponse
    {
        return Storage::disk('local')->response($evidence->file_url);
    }

    public function signature(ServiceOrderSignature $signature): StreamedResponse
    {
        return Storage::disk('local')->response($signature->signature_url);
    }
}
