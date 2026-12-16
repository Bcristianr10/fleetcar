<?php

namespace App\Http\Controllers;

use App\Enums\AlertStatusEnum;
use App\Enums\ChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Models\NotificationMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'messages' => NotificationMessage::with('alert.alertType')
                ->where(['user_id' => $request->user()->id, 'channel' => ChannelEnum::Push])
                ->latest('id')->limit(200)->get(),
        ]);
    }

    /** Clic en un aviso: queda leído y abre su detalle. */
    public function open(Request $request, NotificationMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403);

        if ($message->read_at === null) {
            $message->update(['status' => NotificationStatusEnum::Read, 'read_at' => now()]);
        }

        return redirect($message->alert?->detailUrl($request->user()) ?? route('notifications.index'));
    }

    /** Leer un aviso es personal: la alerta sigue pendiente. */
    public function read(Request $request, NotificationMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403);
        $message->update(['status' => NotificationStatusEnum::Read, 'read_at' => now()]);

        return to_route('notifications.index');
    }

    /** Atender cierra la alerta para todos. */
    public function handle(Request $request, NotificationMessage $message): RedirectResponse
    {
        abort_unless($message->user_id === $request->user()->id, 403);

        DB::transaction(function () use ($request, $message): void {
            $message->update(['status' => NotificationStatusEnum::Read, 'read_at' => now()]);

            if ($message->alert?->status === AlertStatusEnum::Triggered) {
                $message->alert->update(['status' => AlertStatusEnum::Handled, 'handled_at' => now(), 'handled_by' => $request->user()->id]);
            }
        });

        return to_route('notifications.index')->with('success', __('Saved successfully.'));
    }
}
