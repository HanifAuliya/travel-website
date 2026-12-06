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
        $stops = Stop::query()->dikunjungi()->orderBy('urutan')->get();

        return view('home', [
            'settings' => Situs::settings(),
            'members' => Member::query()->orderBy('urutan')->get(),
            'awards' => Award::query()->with('member')->orderBy('urutan')->get(),
            'stops' => $stops,
            'jarakKm' => Situs::jarakKm($stops),
            'momen' => TimelineEntry::query()->with('member')->orderBy('urutan')->get(),
            'receipt' => Receipt::query()->selesai()->with('lines')->latest('id')->first(),
            'trip' => Trip::next(),
        ]);
    }
}
