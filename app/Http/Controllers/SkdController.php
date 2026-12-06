<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\SkdRoom;
use App\Models\Trip;
use App\Support\Situs;

/** Latihan SKD CPNS: halaman buat/gabung room & halaman room. */
class SkdController extends Controller
{
    public function index()
    {
        return view('skd.index', $this->umum());
    }

    public function room(string $kode)
    {
        $room = SkdRoom::query()->where('kode', strtoupper($kode))->firstOrFail();

        return view('skd.room', $this->umum() + ['room' => $room]);
    }

    private function umum(): array
    {
        return [
            'settings' => Situs::settings(),
            'trip' => Trip::next(),
            'members' => Member::query()->orderBy('urutan')->get(),
        ];
    }
}
