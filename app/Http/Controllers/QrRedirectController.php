<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;

/**
 * Target of the QR code printed on each pack: /q/{token}.
 *
 * Always opens the product's *current* details page (even if the product is hidden or
 * discontinued — the page then says it can't be ordered right now), tagged ?ref=qr so the
 * page can welcome the shopper and point them to the rest of the shop.
 * 302 (not 301) so browsers don't cache the destination if the slug changes later.
 */
class QrRedirectController extends Controller
{
    public function __invoke(string $token): RedirectResponse
    {
        $product = Product::withTrashed()->where('qr_token', strtolower($token))->first();

        return $product
            ? redirect('/product/'.$product->slug.'?ref=qr')
            : redirect('/shop?ref=qr');
    }
}
