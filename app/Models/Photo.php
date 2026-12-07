<?php

namespace App\Models;

use App\Support\Gambar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    protected $guarded = [];

    public const TABS = [
        'Puncak & Alam' => '⛰️',
        'Pantai & Sunset' => '🏖️',
        'Jajan & Nongkrong' => '🍜',
        'Candid & Aib' => '🤣',
    ];

    /** Folder upload di disk "public" (storage/app/public/galeri). */
    public const FOLDER = 'galeri';

    protected static function booted(): void
    {
        // Hapus file upload-nya juga saat foto dihapus
        static::deleted(function (Photo $photo) {
            if ($photo->isUpload()) {
                Storage::disk('public')->delete($photo->image);
            }
        });
    }

    /** Daftar tempat yang punya foto, urut sesuai foto pertamanya di galeri (nama => jumlah foto). */
    public static function daftarTempat(): array
    {
        return static::query()
            ->whereNotNull('tempat')->where('tempat', '!=', '')
            ->selectRaw('tempat, count(*) as jumlah, min(urutan) as awal')
            ->groupBy('tempat')->orderBy('awal')
            ->pluck('jumlah', 'tempat')->all();
    }

    public function isUpload(): bool
    {
        return str_starts_with((string) $this->image, self::FOLDER . '/');
    }

    /** URL gambar: foto upload dari storage, atau URL/path lama apa adanya. */
    public function url(): string
    {
        return match (true) {
            str_starts_with((string) $this->image, 'http') => $this->image,
            $this->isUpload() => asset('storage/' . Gambar::denganWebp($this->image, Storage::disk('public')->path(''))),
            default => asset(Gambar::denganWebp((string) $this->image, public_path())),
        };
    }
}
