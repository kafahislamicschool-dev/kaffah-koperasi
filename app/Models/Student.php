<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    // COMMENT baris ini sementara agar membaca DB lokal
    // protected $connection = 'kantin_db';
    
    protected $table = 'students';
    
    public $timestamps = false;
    protected $guarded = ['*'];
}