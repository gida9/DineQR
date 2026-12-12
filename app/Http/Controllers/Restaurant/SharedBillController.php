<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use App\Services\Restaurant\BillingService;
use Illuminate\Http\Request;

final class SharedBillController extends Controller
{
    private function resolve(
        QrRestaurant $restaurant,
        int $session
    ) {
        abort_unless($restaurant->is_active, 404);

        return $restaurant->sessions()
            ->where('status', 'open')
            ->whereHas('table', fn ($q) =>
                $q->where('restaurant_id', $restaurant->id)
                  ->where('is_active', true))
            ->findOrFail($session);
    }

    private function key(
        QrRestaurant $restaurant,
        int $session
    ): string {
        return 'dq.shared_bill.'
            .$restaurant->id.'.'.$session;
    }

    public function unlock(
        Request $request,
        QrRestaurant $restaurant,
        int $session
    ) {
        abort_unless($request->hasValidSignature(), 403);

        $row = $this->resolve($restaurant, $session);

        $request->session()->regenerate();

        $request->session()->put(
            $this->key($restaurant, $session),
            [
                'proof' => hash('sha256', $row->session_key),
                'until' => time() + 7200,
            ]
        );

        return redirect()->route(
            'customer.shared-bill.show',
            [$restaurant->slug, $session]
        )->header('Cache-Control', 'private, no-store')
         ->header('Referrer-Policy', 'no-referrer');
    }

    public function show(
        Request $request,
        QrRestaurant $restaurant,
        int $session,
        BillingService $billing
    ) {
        $row = $this->resolve($restaurant, $session);

        $grant = $request->session()->get(
            $this->key($restaurant, $session)
        );

        abort_unless(
            is_array($grant) &&
            ($grant['until'] ?? 0) > time() &&
            hash_equals(
                hash('sha256', $row->session_key),
                (string) ($grant['proof'] ?? '')
            ),
            403
        );

        $bill = $billing->bill($restaurant, $session);

        abort_unless(
            $bill['session']->status === 'open',
            404
        );

        $restaurant->load('themeSetting');

        return response()->view(
            'customer.shared-bill',
            array_merge(
                $bill,
                compact('restaurant', 'billing')
            )
        )->header('Cache-Control', 'private, no-store')
         ->header('Referrer-Policy', 'no-referrer');
    }
}
