<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicTrackingController extends Controller
{
    public function __construct(
        protected WeatherService $weatherService
    ) {}

    public function index(Request $request): View
    {
        $shipmentNumber = trim((string) $request->input('shipment_number', ''));
        $shipment = null;
        $error = null;
        $weather = null;

        if ($shipmentNumber !== '') {
            $found = Shipment::with([
                'carrier',
                'originLocation',
                'destinationLocation',
                'currentLocation',
                'trackingEvents.location',
                'exceptions',
            ])->where('shipment_number', $shipmentNumber)->first();

            if (! $found) {
                $error = "No shipment found matching tracking number \"{$shipmentNumber}\".";
            } else {
                $user = $request->user();

                if ($user && $user->isCustomer() && (int) $found->customer_id !== (int) $user->id) {
                    $error = 'You are not authorized to view tracking details for this shipment.';
                } else {
                    $shipment = $found;
                    $coordSource = $found->currentLocation ?? $found->destinationLocation ?? $found->originLocation;
                    if ($coordSource && $coordSource->hasCoordinates()) {
                        $weather = $this->weatherService->currentConditions(
                            (float) $coordSource->latitude,
                            (float) $coordSource->longitude
                        );
                    }
                }
            }
        }

        return view('public.track', [
            'shipmentNumber' => $shipmentNumber,
            'shipment' => $shipment,
            'error' => $error,
            'weather' => $weather,
            'mapTileUrl' => config('portiva.map.tile_url'),
            'mapAttribution' => config('portiva.map.attribution'),
        ]);
    }
}
