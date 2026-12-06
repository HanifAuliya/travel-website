<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Resources;
use App\Http\Controllers\Controller;

class PanelController extends Controller
{
    public function __invoke(?string $resource = null)
    {
        $resource ??= array_key_first(Resources::all());
        abort_unless(Resources::find($resource), 404);

        return view('admin.panel', [
            'aktif' => $resource,
            'menu' => collect(Resources::all())->map(fn ($r, $k) => ['key' => $k] + $r)->groupBy('grup'),
        ]);
    }
}
