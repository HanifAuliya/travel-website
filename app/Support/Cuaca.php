<?php

namespace App\Support;

use App\Models\Trip;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Prakiraan cuaca tujuan trip dari Open-Meteo (gratis, tanpa API key).
 * Prakiraan harian hanya tersedia ± 16 hari ke depan, jadi baru muncul mendekati hari H.
 */
class Cuaca
{
    public const JANGKAUAN_HARI = 15;

    /**
     * @return array{status: string, muncul?: CarbonImmutable, tempat?: array<int, array{nama: string, hari: array}>}
     *   status: 'nanti' (belum masuk jangkauan), 'ok', 'selesai' (trip sudah lewat), 'kosong', 'gagal'
     */
    public static function untukTrip(Trip $trip, Collection $tujuan): array
    {
        $tz = $trip->zona_waktu ?: config('app.timezone');
        $hariIni = CarbonImmutable::now($tz)->startOfDay();
        $mulai = CarbonImmutable::parse($trip->berangkat_at->toDateString(), $tz);
        $akhir = $trip->pulang_at ? CarbonImmutable::parse($trip->pulang_at->toDateString(), $tz) : $mulai->addDays(4);
        $batas = $hariIni->addDays(self::JANGKAUAN_HARI);

        if ($tujuan->isEmpty()) {
            return ['status' => 'kosong'];
        }
        if ($akhir->lt($hariIni)) {
            return ['status' => 'selesai'];
        }
        if ($mulai->gt($batas)) {
            return ['status' => 'nanti', 'muncul' => $mulai->subDays(self::JANGKAUAN_HARI)];
        }

        $dari = $mulai->max($hariIni);
        $sampai = $akhir->min($batas);
        $kunci = 'cuaca:' . md5($tujuan->map(fn ($s) => "$s->lat,$s->lng")->implode('|') . $dari->toDateString() . $sampai->toDateString() . $tz);

        try {
            $data = Cache::remember($kunci, now()->addHours(3), fn () => self::ambil($tujuan, $dari, $sampai, $tz));
        } catch (Throwable $e) {
            report($e);

            return ['status' => 'gagal'];
        }

        return [
            'status' => 'ok',
            'tempat' => $tujuan->values()->map(fn ($s, $i) => [
                'nama' => $s->nama,
                'hari' => self::susunHari($data[$i]['daily'] ?? []),
            ])->all(),
        ];
    }

    private static function ambil(Collection $tujuan, CarbonImmutable $dari, CarbonImmutable $sampai, string $tz): array
    {
        $respons = Http::timeout(6)->retry(1, 300)->get('https://api.open-meteo.com/v1/forecast', [
            'latitude' => $tujuan->pluck('lat')->implode(','),
            'longitude' => $tujuan->pluck('lng')->implode(','),
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
            'timezone' => $tz,
            'start_date' => $dari->toDateString(),
            'end_date' => $sampai->toDateString(),
        ])->throw()->json();

        // Satu lokasi → objek, banyak lokasi → daftar objek
        return array_is_list($respons) ? $respons : [$respons];
    }

    private static function susunHari(array $daily): array
    {
        return collect($daily['time'] ?? [])->map(fn ($tgl, $i) => [
            'tanggal' => CarbonImmutable::parse($tgl),
            'kode' => $kode = (int) ($daily['weather_code'][$i] ?? -1),
            'ikon' => self::keterangan($kode)[0],
            'teks' => self::keterangan($kode)[1],
            'maks' => isset($daily['temperature_2m_max'][$i]) ? round($daily['temperature_2m_max'][$i]) : null,
            'min' => isset($daily['temperature_2m_min'][$i]) ? round($daily['temperature_2m_min'][$i]) : null,
            'hujan' => $daily['precipitation_probability_max'][$i] ?? null,
        ])->all();
    }

    /** Kode cuaca WMO → [emoji, keterangan]. */
    public static function keterangan(int $kode): array
    {
        return match (true) {
            $kode === 0 => ['☀️', 'Cerah'],
            in_array($kode, [1, 2]) => ['🌤️', 'Cerah berawan'],
            $kode === 3 => ['☁️', 'Berawan'],
            in_array($kode, [45, 48]) => ['🌫️', 'Berkabut'],
            $kode >= 51 && $kode <= 57 => ['🌦️', 'Gerimis'],
            ($kode >= 61 && $kode <= 67) || ($kode >= 80 && $kode <= 82) => ['🌧️', 'Hujan'],
            $kode >= 95 => ['⛈️', 'Badai petir'],
            ($kode >= 71 && $kode <= 77) || in_array($kode, [85, 86]) => ['❄️', 'Salju (?!)'],
            default => ['❔', 'Tidak diketahui'],
        };
    }
}
