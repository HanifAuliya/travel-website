<?php

namespace App\Http\Controllers;

use App\Models\GameRoom;
use App\Models\Member;
use App\Models\Trip;
use App\Support\Situs;

/** Menu Game buat dimainin pas kumpul: halaman pilih game / gabung room & halaman room. */
class GameController extends Controller
{
    public function index()
    {
        return view('game.index', $this->umum());
    }

    public function room(string $kode)
    {
        $room = GameRoom::query()->where('kode', strtoupper($kode))->firstOrFail();

        return view('game.room', $this->umum() + ['room' => $room]);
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
