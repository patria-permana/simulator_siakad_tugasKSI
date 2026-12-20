<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('courses')]
#[Fillable([
    'siakad_jadwal_id',
    'kode_mk',
    'nama_mk',
    'sks',
    'nama_kelas',
    'nama_dosen',
    'nama_prodi',
    'nama_semester',
    'hari',
    'jam_mulai',
    'jam_selesai',
    'ruangan',
    'deskripsi',
])]
class Course extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'siakad_jadwal_id' => 'integer',
            'sks' => 'integer',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'course_id');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class, 'course_id');
    }
}
