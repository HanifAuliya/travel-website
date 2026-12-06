<?php

namespace App\Http\Controllers;

use App\Models\Award;
use App\Models\Member;
use App\Models\Receipt;
use App\Models\Stop;
use App\Models\TimelineEntry;
use App\Models\Trip;
use App\Support\Situs;

/** Landing page: tentang geng kita (squad, award, jejak, galeri, struk, kenangan). */
class HomeController extends Controller
{
    public function __invoke()
    {
        // Landing cuma kumpulan tempat yang pernah didatangi (titik kumpul tidak dihitung)
        $stops = Stop::query()->dikunjungi()->where('titik_awal', false)->orderBy('urutan')->get();

        return view('home', [
            'settings' => Situs::settings(),
            'members' => Member::query()->orderBy('urutan')->get(),
            'awards' => Award::query()->with('member')->orderBy('urutan')->get(),
            'stops' => $stops,
            'momen' => TimelineEntry::query()->with('member')->orderBy('urutan')->get(),
            'receipt' => Receipt::query()->selesai()->with('lines')->latest('id')->first(),
            'trip' => Trip::next(),
        ]);
    }
}
