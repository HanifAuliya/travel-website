<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Trip;
use App\Support\Situs;

/** Halaman trip berikutnya: boarding pass, hitung mundur, checklist & peta rencana. */
class NextTripController extends Controller
{
    public function __invoke()
    {
        $trip = Trip::next()?->load('itinerary');
        $rencana = $trip?->stops ?? collect();

        return view('next-trip', [
            'settings' => Situs::settings(),
            'members' => Member::query()->orderBy('urutan')->get(),
            'trip' => $trip,
            'rencana' => $rencana,
            'jarakRencanaKm' => Situs::jarakKm($rencana),
            'estimasi' => $trip?->receipt?->load('lines'),
        ]);
    }
}
