<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PushSubscriptionController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            // Solo los servicios de push de los navegadores: el servidor hará peticiones a esta URL.
            'endpoint' => ['required', 'url:https', 'max:2000', 'regex:#^https://([a-z0-9-]+\.)*(googleapis\.com|push\.services\.mozilla\.com|notify\.windows\.com|push\.apple\.com)/#i'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);
        $hash = hash('sha256', $data['endpoint']);

        PushSubscription::updateOrCreate(['endpoint_hash' => $hash], [
            'user_id' => $request->user()->id,
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
        ]);
        $request->session()->put('push_endpoint', $hash);

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $endpoint = $request->validate(['endpoint' => ['required', 'string', 'max:2000']])['endpoint'];
        $request->user()->pushSubscriptions()->where('endpoint_hash', hash('sha256', $endpoint))->delete();
        $request->session()->forget('push_endpoint');

        return response()->noContent();
    }
}
