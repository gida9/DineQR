<?php

namespace App\Services\Restaurant;

use App\Models\Restaurant\QrRestaurant;
use App\Models\Restaurant\QrRestaurantUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CustomerServiceRequestService
{
    public function create(
        QrRestaurant $restaurant,
        int $tableId,
        int $tokenId,
        array $ownedOrders,
        string $type
    ): int {
        return DB::transaction(function () use (
            $restaurant, $tableId, $tokenId,
            $ownedOrders, $type
        ) {
            abort_unless(
                in_array($type, ['waiter', 'bill'], true),
                422
            );

            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless(
                $restaurant->is_active &&
                $restaurant->menu_published,
                404
            );

            $table = $restaurant->tables()
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($tableId);

            $restaurant->tokens()
                ->where('table_id', $table->id)
                ->where('type', 'dine_in')
                ->where('is_active', true)
                ->where(fn ($q) => $q
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()))
                ->lockForUpdate()
                ->findOrFail($tokenId);

            $session = $restaurant->sessions()
                ->where('table_id', $table->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            abort_unless($session, 403);

            $authorized = $restaurant->orders()
                ->where('session_id', $session->id)
                ->where('table_id', $table->id)
                ->where('token_id', $tokenId)
                ->where('source', 'qr')
                ->where('status', '!=', 'cancelled')
                ->whereIn('id', $ownedOrders)
                ->exists();

            abort_unless($authorized, 403);

            $existing = DB::table('qr_service_requests')
                ->where('restaurant_id', $restaurant->id)
                ->where('session_id', $session->id)
                ->where('type', $type)
                ->where('status', 'pending')
                ->first();

            if ($existing) {
                return $existing->id;
            }

            $recent = DB::table('qr_service_requests')
                ->where('restaurant_id', $restaurant->id)
                ->where('session_id', $session->id)
                ->where('type', $type)
                ->where('created_at', '>', now()->subMinute())
                ->exists();

            abort_if($recent, 429);

            return DB::table('qr_service_requests')->insertGetId([
                'restaurant_id' => $restaurant->id,
                'session_id' => $session->id,
                'type' => $type,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function pending(QrRestaurant $restaurant)
    {
        return DB::table('qr_service_requests as s')
            ->join('qr_table_sessions as ts', function ($join) {
                $join->on('ts.id', '=', 's.session_id')
                    ->on('ts.restaurant_id', '=', 's.restaurant_id');
            })
            ->join('qr_tables as t', function ($join) {
                $join->on('t.id', '=', 'ts.table_id')
                    ->on('t.restaurant_id', '=', 's.restaurant_id');
            })
            ->where('s.restaurant_id', $restaurant->id)
            ->where('s.status', 'pending')
            ->where('ts.status', 'open')
            ->where('t.is_active', true)
            ->select('s.*', 't.name as table_name')
            ->orderBy('s.id')
            ->limit(100)
            ->get();
    }

    public function resolve(
        QrRestaurant $restaurant,
        object $link,
        int $id
    ): void {
        DB::transaction(function () use ($restaurant, $link, $id) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $current = DB::table('qr_waiter_links')
                ->where('restaurant_id', $restaurant->id)
                ->where('is_active', true)
                ->where(fn ($q) => $q
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()))
                ->lockForUpdate()
                ->find($link->id);

            abort_unless(
                $current &&
                hash_equals(
                    $link->password_hash,
                    $current->password_hash
                ),
                403
            );

            $row = DB::table('qr_service_requests')
                ->where('restaurant_id', $restaurant->id)
                ->lockForUpdate()
                ->find($id);

            abort_unless($row, 404);

            if ($row->status === 'resolved') {
                return;
            }

            abort_unless($row->status === 'pending', 422);

            $restaurant->sessions()
                ->where('status', 'open')
                ->lockForUpdate()
                ->findOrFail($row->session_id);

            DB::table('qr_service_requests')
                ->where('restaurant_id', $restaurant->id)
                ->where('id', $id)
                ->update([
                    'status' => 'resolved',
                    'resolved_by' => $current->id,
                    'resolved_by_name' => $current->name,
                    'resolved_at' => now(),
                    'updated_at' => now(),
                ]);
        });
    }

    /**
     * Resolve a request on behalf of a signed-in employee.
     *
     * Separate from resolve(), which serves station-code waiter links.
     */
    public function resolveByEmployee(
        QrRestaurant $restaurant,
        User $employee,
        int $id
    ): void {
        DB::transaction(function () use ($restaurant, $employee, $id) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            QrRestaurantUser::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $employee->id)
                ->lockForUpdate()
                ->first();

            app(RestaurantContext::class)->authorize(
                $employee,
                $restaurant,
                'orders.create'
            );

            $row = DB::table('qr_service_requests')
                ->where('restaurant_id', $restaurant->id)
                ->lockForUpdate()
                ->find($id);

            abort_unless($row, 404);

            abort_unless(
                $row->status === 'pending',
                409,
                'This request was already handled.'
            );

            $restaurant->sessions()
                ->where('status', 'open')
                ->lockForUpdate()
                ->findOrFail($row->session_id);

            DB::table('qr_service_requests')
                ->where('restaurant_id', $restaurant->id)
                ->where('id', $id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'resolved',
                    'resolved_by' => null,
                    'resolved_by_user_id' => $employee->id,
                    'resolved_by_name' => mb_substr($employee->name, 0, 100),
                    'resolved_at' => now(),
                    'updated_at' => now(),
                ]);
        });
    }
}
