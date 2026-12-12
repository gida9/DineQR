<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ReservationController extends Controller
{
    public function index(QrRestaurant $restaurant)
    {
        $tables = $restaurant->tables()
            ->with(['sessions' => fn ($q) =>
                $q->where('status', 'open')])
            ->orderBy('name')
            ->get();

        return view(
            'restaurant.reservations',
            compact('restaurant', 'tables')
        );
    }

    public function reserve(
        Request $request,
        QrRestaurant $restaurant,
        int $table
    ) {
        $data = $request->validate([
            'minutes' => 'required|integer|min:15|max:480',
            'name' => 'nullable|string|max:120',
        ]);

        DB::transaction(function () use (
            $restaurant, $table, $data
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $row = $restaurant->tables()
                ->lockForUpdate()
                ->findOrFail($table);

            abort_unless($row->is_active, 422);

            abort_if(
                $row->sessions()
                    ->where('status', 'open')
                    ->exists(),
                422,
                'Table is occupied.'
            );

            abort_if(
                $row->reserved_until &&
                \Illuminate\Support\Carbon::parse(
                    $row->reserved_until
                )->isFuture(),
                422,
                'Table is already reserved.'
            );

            $row->forceFill([
                'reserved_until' => now()->addMinutes(
                    $data['minutes']
                ),
                'reservation_name' => $data['name'] ?? null,
            ])->save();
        });

        return back()->with('success', 'Table reserved.');
    }

    public function release(
        QrRestaurant $restaurant,
        int $table
    ) {
        DB::transaction(function () use ($restaurant, $table) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $row = $restaurant->tables()
                ->lockForUpdate()
                ->findOrFail($table);

            $row->forceFill([
                'reserved_until' => null,
                'reservation_name' => null,
            ])->save();
        });

        return back()->with('success', 'Reservation released.');
    }
}
