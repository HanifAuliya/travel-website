<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Game Truth or Dare: isi bank pertanyaan (truth) & tantangan (dare). Bisa ditambah / diedit di admin → Bank Kata Game.
return new class extends Migration
{
    private const TRUTH = [
        'Santai' => [
            'Apa kebiasaan anehmu yang belum pernah kamu ceritain ke kita?',
            'Siapa di antara kita yang paling sering bikin kamu ketawa?',
            'Momen trip bareng kita yang paling kamu inget sampai sekarang?',
            'Apa makanan yang kamu bilang nggak suka padahal diam-diam suka?',
            'Kapan terakhir kali kamu nangis, dan kenapa?',
            'Apa hal paling memalukan yang pernah kamu alamin di depan umum?',
            'Aplikasi apa yang paling lama kamu buka tiap hari?',
            'Kalau bisa tukeran hidup sehari sama salah satu dari kita, pilih siapa?',
            'Apa kebohongan kecil terakhir yang kamu bilang?',
            'Lagu apa yang diam-diam sering kamu nyanyiin sendirian?',
            'Apa ketakutan paling konyol yang kamu punya?',
            'Siapa di antara kita yang paling susah kamu tebak isi pikirannya?',
            'Apa cita-cita masa kecilmu yang sekarang bikin malu?',
            'Kalau menang undian 1 miliar, apa yang pertama kamu beli?',
            'Pernah pura-pura sibuk biar nggak ikut kumpul? Jujur!',
            'Apa yang paling bikin kamu bete dari grup chat kita?',
            'Siapa di antara kita yang paling cocok jadi artis? Kenapa?',
            'Apa kebiasaan burukmu yang pengin banget kamu hilangkan?',
            'Kapan terakhir kali kamu kepoin media sosial mantan / gebetan?',
            'Kalau harus pilih satu dari kita buat jadi teman sekamar sebulan, siapa?',
        ],
        'Dalam' => [
            'Apa hal yang paling kamu syukuri tahun ini?',
            'Apa satu hal yang pengin kamu ubah dari dirimu sendiri?',
            'Siapa di antara kita yang paling banyak bantu kamu, dan kamu belum sempat bilang makasih?',
            'Apa keputusan yang paling kamu sesali?',
            'Apa yang bikin kamu ngerasa sendirian akhir-akhir ini?',
            'Apa mimpi besar yang belum berani kamu ceritain ke siapa-siapa?',
            'Kesan pertamamu ke orang di sebelah kananmu, dan sekarang beda nggak?',
            'Apa hal yang paling bikin kamu bangga sama dirimu sendiri?',
            'Apa yang paling kamu takutin soal masa depan?',
            'Kalau bisa ngomong ke dirimu 5 tahun lalu, kamu mau bilang apa?',
        ],
    ];

    private const DARE = [
        'Santai' => [
            'Tirukan gaya ngomong salah satu dari kita, yang lain tebak siapa.',
            'Nyanyikan reff lagu pilihan orang di sebelah kirimu.',
            'Joget 15 detik tanpa musik.',
            'Bicara pakai logat daerah lain sampai giliranmu berikutnya.',
            'Ceritakan kejadian hari ini ala presenter berita.',
            'Tunjukkan foto paling lucu di galeri HP-mu.',
            'Kasih pujian tulus ke tiap orang di sini, satu-satu.',
            'Peragakan hewan favoritmu sampai ada yang nebak.',
            'Tahan nggak ketawa 30 detik sambil semua orang lihatin kamu.',
            'Pose ala model, biar yang lain fotoin.',
            'Ucapkan "aku sayang kalian" dengan gaya sinetron.',
            'Bikin pantun spontan buat orang di depanmu.',
            'Ganti foto profil WhatsApp pakai foto pilihan grup selama 1 jam.',
            'Baca chat terakhir di HP-mu dengan suara dramatis (boleh disensor).',
            'Jalan ala peragawati dari ujung ke ujung ruangan.',
            'Ngomong tanpa huruf "a" sampai giliranmu berikutnya.',
            'Bikin yel-yel buat geng kita dalam 30 detik.',
            'Tirukan suara 3 karakter kartun.',
            'Biarkan orang di sebelah kananmu nulis status WA buatmu (yang sopan ya).',
            'Pijitin bahu orang di sebelah kirimu 30 detik.',
        ],
        'Berani' => [
            'Telepon salah satu keluargamu, bilang kamu sayang mereka.',
            'Kirim chat "kangen ngobrol" ke teman lama yang udah jarang kontakan.',
            'Makan satu sendok sambal / makanan paling pedas yang ada.',
            'Biarkan grup milih satu lagu, kamu nyanyi full satu bait dengan penuh penghayatan.',
            'Rekam video 10 detik bilang "aku orang paling keren se-geng" buat story (boleh close friend).',
            'Tukeran HP sama orang di sebelahmu 1 menit, dia boleh lihat galeri (kecuali folder privat).',
            'Lakukan 10 push up / squat sekarang.',
            'Biarkan yang lain dandanin rambutmu, dan biarkan sampai game selesai.',
            'Traktir minum orang yang kalah putaran berikutnya.',
            'Ceritakan momen paling malu-maluin bareng geng ini, versi lengkap.',
        ],
    ];

    public function up(): void
    {
        // Pertanyaan / tantangan lebih panjang dari kata biasa
        Schema::table('game_kata', function (Blueprint $table) {
            $table->string('kata', 255)->change();
        });

        $baris = [];
        foreach (['truth' => self::TRUTH, 'dare' => self::DARE] as $jenis => $daftar) {
            foreach ($daftar as $kategori => $isi) {
                foreach ($isi as $kata) {
                    $baris[] = ['jenis' => $jenis, 'kategori' => $kategori, 'kata' => $kata, 'kata_lain' => null, 'aktif' => true, 'created_at' => now(), 'updated_at' => now()];
                }
            }
        }
        DB::table('game_kata')->insert($baris);
    }

    public function down(): void
    {
        DB::table('game_kata')->whereIn('jenis', ['truth', 'dare'])->delete();
    }
};
