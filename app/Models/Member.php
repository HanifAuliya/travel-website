<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\Gambar;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $guarded = [];

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }

    /** Foto yang dipakai: file lokal di public/ kalau ada, kalau tidak pakai cadangan. */
    public function avatarUrl(): string
    {
        return static::resolveImage($this->avatar, $this->avatar_fallback, $this->name);
    }

    public static function resolveImage(?string $path, ?string $fallback, string $label): string
    {
        if ($path && str_starts_with($path, 'http')) {
            return $path;
        }
        if ($path && is_file(public_path($path))) {
            return asset(Gambar::denganWebp($path, public_path()));
        }
        if ($path && Storage::disk('public')->exists($path)) {
            return asset('storage/' . Gambar::denganWebp($path, Storage::disk('public')->path('')));
        }
        return $fallback ?: 'https://placehold.co/500x500/F4B942/1E1E1E?text=' . urlencode($label);
    }
}
