<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class TableController extends Controller
{
    public function index(QrRestaurant $restaurant)
    {
        $tables = $restaurant->tables()
            ->with(['qrToken', 'sessions' => fn ($q) =>
                $q->where('status', 'open')
            ])
            ->orderBy('id')
            ->get();

        return view('restaurant.tables', compact(
            'restaurant', 'tables'
        ));
    }

    public function store(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('qr_tables', 'code')
                    ->where('restaurant_id', $restaurant->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        DB::transaction(function () use ($restaurant, $data) {
            $table = $restaurant->tables()->create($data);

            DB::table('qr_tokens')->insert([
                'restaurant_id' => $restaurant->id,
                'table_id' => $table->id,
                'type' => 'dine_in',
                'token' => Str::random(64),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Table and QR token created.'
        );
    }

    public function toggle(
        QrRestaurant $restaurant,
        int $table
    ) {
        $changed = DB::transaction(function () use ($restaurant, $table) {
            $row = $restaurant->tables()
                ->lockForUpdate()->findOrFail($table);

            if ($row->is_active &&
                $row->sessions()->where('status', 'open')->exists()) {
                return false;
            }

            $row->update(['is_active' => !$row->is_active]);

            DB::table('qr_tokens')
                ->where('restaurant_id', $restaurant->id)
                ->where('table_id', $row->id)
                ->update([
                    'is_active' => $row->is_active,
                    'updated_at' => now(),
                ]);

            return true;
        });

        if (!$changed) {
            return back()->withErrors([
                'table' => 'Close the active table session first.',
            ]);
        }

        return back()->with('success', 'Table status updated.');
    }

    public function destroy(
        QrRestaurant $restaurant,
        int $table
    ) {
        $removed = DB::transaction(function () use ($restaurant, $table) {
            $row = $restaurant->tables()
                ->lockForUpdate()->findOrFail($table);

            if ($row->orders()->exists() || $row->sessions()->exists()) {
                return false;
            }

            DB::table('qr_tokens')
                ->where('restaurant_id', $restaurant->id)
                ->where('table_id', $row->id)
                ->delete();

            $row->delete();

            return true;
        });

        if (!$removed) {
            return back()->withErrors([
                'table' => 'Disable this table to preserve its history.',
            ]);
        }

        return back()->with('success', 'Table removed.');
    }
}
