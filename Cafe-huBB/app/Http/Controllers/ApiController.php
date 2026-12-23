<?php

namespace App\Http\Controllers;

use App\Repositories\CafeRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    /** Status meja real-time untuk denah interaktif. */
    public function tables(Request $request, CafeRepository $repo): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'in:' . implode(',', CafeRepository::TIME_SLOTS)],
            'room_id' => ['nullable', 'integer'],
            'guests' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json(
            $repo->getTablesWithAvailability(
                $data['date'],
                $data['time'],
                isset($data['room_id']) ? (int) $data['room_id'] : null,
                isset($data['guests']) ? (int) $data['guests'] : null,
            )
        );
    }
}
