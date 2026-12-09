<?php

namespace App\Http\Controllers;

use App\Models\ExternalServiceFile;
use App\Models\ServiceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Servicio externo por garantía y sus adjuntos. */
class WarrantyController extends Controller
{
    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        abort_unless($serviceRequest->externalService !== null, 404);
        abort_unless($serviceRequest->isVisibleTo($request->user()), 403);

        return view('service-orders.warranty', ['serviceRequest' => $serviceRequest->load(['vehicle', 'mechanic', 'externalService.files'])]);
    }

    public function store(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        abort_unless($serviceRequest->externalService !== null, 404);
        abort_unless($serviceRequest->isVisibleTo($request->user()), 403);
        $file = $request->validate(['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240']], attributes: ['file' => __('File')])['file'];

        $serviceRequest->externalService->files()->create([
            'name' => str($file->getClientOriginalName())->limit(147)->value(),
            'file_url' => $file->store("external-services/{$serviceRequest->externalService->id}", config('filesystems.uploads_disk')),
            'disk' => config('filesystems.uploads_disk'),
            'date' => now(),
        ]);

        return back()->with('success', __('Saved successfully.'));
    }

    public function download(Request $request, ExternalServiceFile $file): StreamedResponse
    {
        abort_unless($file->externalService->serviceRequest->isVisibleTo($request->user()), 403);

        return Storage::disk($file->disk)->response($file->file_url,str($file->name)->ascii()->replace(['/', '\\', '%'], '-')->value());
    }

    public function destroy(ExternalServiceFile $file): RedirectResponse
    {
        Storage::disk($file->disk)->delete($file->file_url);
        $file->delete();

        return back()->with('success', __('Deleted successfully.'));
    }
}
