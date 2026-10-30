<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Query riil membaca dari koneksi kantin_db
            $query = Student::from('students as s')
                ->join('classes as c', 's.class_id', '=', 'c.id')
                ->select('s.nis', 's.name', 'c.name as class_name')
                ->where('s.status', 'active');

            // Fitur pencarian NIS atau Nama Lengkap
            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('s.name', 'like', "%{$search}%")
                      ->orWhere('s.nis', 'like', "%{$search}%");
                });
            }

            // Eksekusi query dengan paginasi
            $students = $query->orderBy('c.name', 'asc')
                              ->orderBy('s.name', 'asc')
                              ->paginate(50);
                              
        } catch (\Exception $e) {
            // Pengaman lokal: Jika DB Kantin belum terkoneksi, kembalikan tabel kosong tanpa error crash
            Log::warning('Koneksi DB Kantin gagal/belum disetup: ' . $e->getMessage());
            
            // Dummy paginator kosong agar fungsi links() di view tidak error
            $students = new LengthAwarePaginator([], 0, 50, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);
        }

        return view('admin.students.index', compact('students'));
    }
}