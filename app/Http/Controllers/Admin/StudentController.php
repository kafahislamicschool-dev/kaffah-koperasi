<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        // Query riil membaca dari koneksi read-only kantin_db.
        // Tidak ada fallback senyap: jika DB kantin tidak terjangkau, halaman
        // harus gagal terang-terangan, bukan menampilkan "menunggu koneksi"
        // yang menyamarkan masalah.
        $query = Student::query()
            ->select('s.id', 's.nis', 's.name', 's.status', 'c.name as class_name')
            ->from('students as s')
            ->leftJoin('classes as c', 's.class_id', '=', 'c.id')
            ->where('s.status', 'active');

        // Fitur pencarian NIS atau Nama Lengkap
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('s.name', 'like', "%{$search}%")
                  ->orWhere('s.nis', 'like', "%{$search}%");
            });
        }

        $students = $query->orderBy('c.name', 'asc')
                          ->orderBy('s.name', 'asc')
                          ->paginate(50)
                          ->withQueryString();

        return view('admin.students.index', compact('students'));
    }
}