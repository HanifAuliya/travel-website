<?php

namespace App\Http\Controllers;

use App\Models\Award;
use App\Models\Member;
use App\Models\Receipt;
use App\Models\Setting;
use App\Models\Stop;
use App\Models\TimelineEntry;
use App\Models\Trip;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    public function __invoke()
    {
        $stops = Stop::query()->orderBy('urutan')->get();

        return view('home', [
            'settings' => Setting::query()->pluck('value', 'key')->all() + [
                'gang_name' => '8 KEPALA, 1 ARAH',
                'gang_tagline' => 'bukan wacana lagi!',
                'hero_desc' => '',
                'hero_quote' => '',
                'footer_quote' => '',
            ],
            'members' => Member::query()->orderBy('urutan')->get(),
            'awards' => Award::query()->with('member')->orderBy('urutan')->get(),
            'stops' => $stops,
            'jarakKm' => $this->perkiraanJarak($stops),
            'timeline' => TimelineEntry::query()->orderBy('urutan')->get(),
            'receipt' => Receipt::query()->with('lines')->latest('id')->first(),
            'trip' => Trip::next(),
        ]);
    }

    /** Jarak darat kira-kira = jarak garis lurus antar titik × 1,3. */
    private function perkiraanJarak(Collection $stops): float
    {
        $total = 0;
        foreach ($stops->values() as $i => $stop) {
            if ($i === 0) {
                continue;
            }
            $prev = $stops->values()[$i - 1];
            $total += $this->haversine($prev->lat, $prev->lng, $stop->lat, $stop->lng);
        }

        return round($total * 1.3);
    }

    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(sqrt($h));
    }
}
