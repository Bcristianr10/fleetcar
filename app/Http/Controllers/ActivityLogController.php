<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Bitácora: solo lectura. */
class ActivityLogController extends Controller
{
    private const LIMIT = 500;

    public function index(Request $request): View
    {
        return view('admin.activity', [
            'logs' => ActivityLog::with('user')
                ->when($request->string('action')->value(), fn ($query, string $action) => $query->where('action', $action))
                ->when($request->string('entity')->value(), fn ($query, string $entity) => $query->where('entity', $entity))
                ->latest('id')->limit(self::LIMIT)->get(),
            'actions' => ActivityActionEnum::cases(),
            'entities' => ActivityLog::distinct()->orderBy('entity')->pluck('entity'),
            'limit' => self::LIMIT,
        ]);
    }

    public function show(ActivityLog $log): View
    {
        return view('admin.activity-show', ['log' => $log->load('user')]);
    }
}
