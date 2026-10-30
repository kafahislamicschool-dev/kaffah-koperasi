<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tanggal', 'keterangan', 'is_libur'])]
class AcademicCalendar extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_libur' => 'boolean',
        ];
    }
}