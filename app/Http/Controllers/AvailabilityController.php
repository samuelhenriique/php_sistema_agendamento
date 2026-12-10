<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\Availability;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AvailabilityController extends Controller
{
    public function __invoke(Request $request, Availability $availability): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['integer'],
            'pickup' => ['nullable', 'boolean'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $validated['date'])->startOfDay();
        $duration = BookingService::totalDuration(
            (int) Service::active()->whereIn('id', $validated['services'])->sum('duration_minutes'),
            $request->boolean('pickup'),
        );

        return response()->json([
            'date' => $date->toDateString(),
            'closed' => $availability->openingWindow($date) === null,
            'reason' => $availability->closedReason($date),
            'duration' => $duration,
            'slots' => $availability->slots($date, $duration),
        ]);
    }
}
