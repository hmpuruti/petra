<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Event;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;

/**
 * Authenticated QR endpoints. Each returns an SVG QR code that encodes the
 * signed public give URL for a campaign or event, so staff can print or share
 * it. Only the record id travels in the link — no internal codes or amounts.
 */
class GiveLinkController extends Controller
{
    public function campaign(Campaign $campaign): Response
    {
        return $this->svg(URL::temporarySignedRoute(
            'give.show',
            now()->addDays(config('petra.give_link_ttl_days')),
            ['campaign' => $campaign->id],
        ));
    }

    public function event(Event $event): Response
    {
        return $this->svg(URL::temporarySignedRoute(
            'give.show',
            now()->addDays(config('petra.give_link_ttl_days')),
            ['event' => $event->id],
        ));
    }

    /**
     * Render the give URL as an SVG QR code with a small quiet zone, and return
     * it with the SVG content type plus short-lived caching (the signed URL is
     * stable for its lifetime, so a browser may reuse the image).
     */
    protected function svg(string $url): Response
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(256, 1),
            new SvgImageBackEnd,
        ));

        return response($writer->writeString($url), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
