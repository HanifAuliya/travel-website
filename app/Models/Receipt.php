<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /**
     * Coretan tangan di samping struk dalam bentuk teks untuk form admin.
     * Satu coretan per baris: "sisi | baris | teks", mis. "kiri | pengeluaran-2 | mahal banget".
     */
    protected function anotasiTeks(): Attribute
    {
        return Attribute::make(
            get: fn () => collect($this->anotasi ?? [])
                ->map(fn ($a) => ($a['sisi'] ?? 'kiri') . ' | ' . ($a['baris'] ?? '') . ' | ' . ($a['teks'] ?? ''))
                ->implode("
"),
            set: fn (?string $teks) => ['anotasi' => json_encode(collect(preg_split('/\R/', (string) $teks))
                ->map(fn ($baris) => array_map('trim', explode('|', $baris, 3)))
                ->filter(fn ($b) => count($b) === 3 && $b[2] !== '')
                ->map(fn ($b) => [
                    'sisi' => strtolower($b[0]) === 'kanan' ? 'kanan' : 'kiri',
                    'baris' => strtolower($b[1]),
                    'teks' => $b[2],
                ])->values()->all())],
        );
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

    public function total(): int
    {
        return (int) $this->pengeluaran->sum('harga');
    }

    public function perOrang(): float
    {
        return $this->total() / max(1, $this->jumlah_orang);
    }

    /** Struk estimasi: jumlah semua setoran trip. Struk lama: angka yang tercatat. */
    public function kasTerkumpul(): int
    {
        return $this->trip
            ? (int) $this->trip->setoran()->sum('jumlah')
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
