<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['anotasi' => 'array'];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ReceiptLine::class)->orderBy('urutan');
    }

    public function statistik(): HasMany
    {
        return $this->lines()->where('jenis', 'statistik');
    }

    public function pengeluaran(): HasMany
    {
        return $this->lines()->where('jenis', 'pengeluaran');
    }

    public function total(): int
    {
        return (int) $this->pengeluaran->sum('harga');
    }

    public function perOrang(): float
    {
        return $this->total() / max(1, $this->jumlah_orang);
    }

    public function sisaKas(): int
    {
        return (int) $this->kas_terkumpul - $this->total();
    }
}
