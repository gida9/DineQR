<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class AdministrationController extends Controller
{
    private function owner(
        QrRestaurant $restaurant,
        int $userId
    ): void {
        abort_unless(
            DB::table('qr_restaurant_users')
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $userId)
                ->where('role', 'owner')
                ->where('is_active', true)
                ->exists(),
            403
        );
    }

    public function staff(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $this->owner($restaurant, $request->user()->id);

        $members = DB::table('qr_restaurant_users as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.restaurant_id', $restaurant->id)
            ->select(
                'm.id', 'm.role', 'm.is_active',
                'u.name', 'u.email'
            )
            ->orderBy('u.name')
            ->paginate(30);

        return response()->view(
            'administration.staff',
            compact('restaurant', 'members')
        )->header('Cache-Control', 'private, no-store');
    }

    public function createStaff(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $this->owner($restaurant, $request->user()->id);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:12|max:72|confirmed',
            'role' => 'required|in:manager,cashier,kitchen,waiter',
        ]);

        DB::transaction(function () use (
            $restaurant, $data, $request
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $this->owner($restaurant, $request->user()->id);

            $user = new User();

            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ])->save();

            DB::table('qr_restaurant_users')->insert([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'role' => $data['role'],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Employee created.');
    }

    public function updateStaff(
        Request $request,
        QrRestaurant $restaurant,
        int $member
    ) {
        $this->owner($restaurant, $request->user()->id);

        $data = $request->validate([
            'role' => 'required|in:manager,cashier,kitchen,waiter',
            'is_active' => 'required|boolean',
        ]);

        DB::transaction(function () use (
            $restaurant, $member, $data, $request
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $this->owner($restaurant, $request->user()->id);

            $query = DB::table('qr_restaurant_users')
                ->where('restaurant_id', $restaurant->id)
                ->where('id', $member);

            $row = (clone $query)->lockForUpdate()->first();

            abort_unless($row, 404);

            abort_if(
                $row->role === 'owner',
                403,
                'Owner accounts cannot be modified here.'
            );

            $query->update([
                'role' => $data['role'],
                'is_active' => $data['is_active'],
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Employee updated.');
    }

    public function settings(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $this->owner($restaurant, $request->user()->id);

        $restaurant->load('themeSetting');

        return view(
            'administration.settings',
            compact('restaurant')
        );
    }

    public function updateSettings(
        Request $request,
        QrRestaurant $restaurant
    ) {
        $this->owner($restaurant, $request->user()->id);

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'name_ar' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:2000',
            'timezone' => 'required|timezone',
            'locale' => 'required|in:en,ar',
            'currency' => 'required|in:SAR,AED,KWD,BHD,QAR,OMR,USD',
        ]);

        // Current order engine uses two decimal places.
        // Do not activate three-decimal currencies yet.
        abort_unless(
            in_array(
                $data['currency'],
                ['SAR', 'AED', 'QAR', 'USD'],
                true
            ),
            422,
            'This currency requires a dedicated money engine.'
        );

        DB::transaction(function () use (
            $restaurant, $data, $request
        ) {
            $restaurant = QrRestaurant::query()
                ->lockForUpdate()
                ->findOrFail($restaurant->id);

            abort_unless($restaurant->is_active, 403);

            $this->owner($restaurant, $request->user()->id);

            if ($restaurant->currency !== $data['currency']) {
                abort_if(
                    $restaurant->orders()->exists() ||
                    $restaurant->products()->exists() ||
                    $restaurant->sessions()
                        ->where('status', 'open')
                        ->exists(),
                    422,
                    'Currency cannot change after menu pricing or ordering begins.'
                );
            }

            $restaurant->forceFill($data)->save();
        });

        return back()->with('success', 'Settings saved.');
    }
}
