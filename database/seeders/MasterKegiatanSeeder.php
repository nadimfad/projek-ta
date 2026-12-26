<?php

namespace Database\Seeders;

use App\Models\Kegiatan;
use Illuminate\Database\Seeder;

class MasterKegiatanSeeder extends Seeder
{
    public function run(): void
    {
        $kegiatan = [
            'Seminar Kerja Praktek' => 'Kegiatan seminar kerja praktek.',
            'Seminar Proposal' => 'Kegiatan seminar proposal.',
            'Seminar Hasil/Sidang Tertutup' => 'Kegiatan seminar hasil atau sidang tertutup.',
            'Seminar Akhir/Sidang Terbuka' => 'Kegiatan seminar akhir atau sidang terbuka.',
        ];

        foreach ($kegiatan as $jenis => $deskripsi) {
            Kegiatan::firstOrCreate(['jenis_kegiatan' => $jenis], ['deskripsi' => $deskripsi]);
        }
    }
}
