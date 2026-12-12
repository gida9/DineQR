<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant\QrRestaurant;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;

final class TableQrController extends Controller
{
    public function image(
        Request $request,
        QrRestaurant $restaurant,
        int $table
    ) {
        $row = $restaurant->tables()
            ->where('is_active', true)
            ->findOrFail($table);

        $token = $restaurant->tokens()
            ->where('table_id', $row->id)
            ->where('type', 'dine_in')
            ->where('is_active', true)
            ->where(fn ($q) => $q
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->firstOrFail();

        $url = rtrim(config('app.url'), '/')
            .route('customer.table.menu', $token->token, false);

        $result = (new SvgWriter())->write(
            new QrCode(data: $url, size: 360, margin: 20)
        );

        return response($result->getString())
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'private, no-store')
            ->header(
                'Content-Disposition',
                ($request->boolean('download')
                    ? 'attachment' : 'inline')
                .'; filename="table-'.$row->id.'-qr.svg"'
            );
    }
}
