<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    use HasFactory;

    protected $fillable = [
        'id_dosen',
        'id_kegiatan',
        'nama_mahasiswa',
        'nim_mahasiswa',
        'dosen_pembimbing_1',
        'dosen_pembimbing_2',
        'dosen_penguji_1',
        'dosen_penguji_2',
        'bentuk_gratifikasi',
        'tanggal_kegiatan',
        'jam_seminar',
        'keterangan',
    ];

    protected $primaryKey = 'id_laporan';

    public function getJadwalDetailAttribute(): string
    {
        $jam = $this->jam_seminar;

        return $this->tanggal_kegiatan.', '.($jam ? substr($jam, 0, 5).' WIB' : 'jam belum tercatat');
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'id_dosen', 'id_dosen');
    }

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class, 'id_kegiatan', 'id_kegiatan');
    }

    public function buktiLaporan()
    {
        return $this->hasOne(BuktiLaporan::class, 'id_laporan', 'id_laporan');
    }

    public function buktiLaporans()
    {
        return $this->hasMany(BuktiLaporan::class, 'id_laporan', 'id_laporan');
    }
}
