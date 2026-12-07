<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Receipt extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['anotasi' => 'array'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** Struk trip yang sudah lewat (bukan estimasi trip berikutnya). */
    public function scopeSelesai(Builder $query): void
    {
        $query->whereNull('trip_id');
    }

    public function isEstimasi(): bool
    {
        return $this->trip_id !== null;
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

    /**
     * Baris satu jenis, disaring dari relasi lines yang sudah dimuat (satu query untuk semua jenis,
     * bukan satu query per jenis).
     *
     * @return \Illuminate\Support\Collection<int, ReceiptLine>
     */
    public function baris(string $jenis)
    {
        return $this->lines->where('jenis', $jenis)->values();
    }

    public function total(): int
    {
        return (int) $this->baris('pengeluaran')->sum('harga');
    }

    public function perOrang(): float
    {
        return $this->total() / max(1, $this->jumlah_orang);
    }

    /** Struk estimasi: jumlah semua setoran trip. Struk lama: angka yang tercatat. */
    public function kasTerkumpul(): int
    {
        // once(): dipanggil berkali-kali saat struk digambar, cukup dihitung sekali per request
        return $this->trip
            ? once(fn () => (int) $this->trip->setoran()->sum('jumlah'))
            : (int) $this->kas_terkumpul;
    }

    public function sisaKas(): int
    {
        return $this->kasTerkumpul() - $this->total();
    }

    /** Kekurangan kas per orang dibagi sisa bulan sebelum berangkat (khusus estimasi). */
    public function nabungPerBulan(): ?float
    {
        if (! $this->trip || $this->sisaKas() >= 0) {
            return null;
        }
        $bulan = max(1, (int) ceil(now()->diffInMonths($this->trip->berangkat_at, false)));

        return -$this->sisaKas() / max(1, $this->jumlah_orang) / $bulan;
    }
}
