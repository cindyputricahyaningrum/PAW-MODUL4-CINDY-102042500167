<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Menampilkan halaman katalog buku dengan fitur pencarian, filter, sorting, dan paginasi.
     */
    public function index(Request $request)
    {
        $search   = trim((string) $request->input('search'));
        $penerbit = $request->input('penerbit');
        $status   = $request->input('status');          // tersedia | habis
        $sort     = $request->input('sort', 'terbaru');

        // TODO 3: Lengkapi logika index():
        // 1. Buat query pencarian berdasarkan judul, penulis, atau penerbit jika ada input 'search'
        // 2. Tambahkan filter penerbit dan filter ketersediaan stok jika ada input 'penerbit' / 'status'
         $query = Buku::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('judul', 'like', "%{$search}%")
                      ->orWhere('penulis', 'like', "%{$search}%")
                      ->orWhere('penerbit', 'like', "%{$search}%");
                });
            })
            ->when($penerbit, fn ($q, $p) => $q->where('penerbit', $p))
            ->when($status === 'tersedia', fn ($q) => $q->where('stok', '>', 0))
            ->when($status === 'habis', fn ($q) => $q->where('stok', '<=', 0));
        // 3. Tambahkan pengurutan data berdasarkan input 'sort' (judul, tahun, stok, default: latest)
          match ($sort) {
            'judul' => $query->orderBy('judul', 'asc'),
            'tahun' => $query->orderBy('tahun_terbit', 'desc'),
            'stok'  => $query->orderBy('stok', 'desc'),
            default => $query->orderBy('id', 'desc'),
        };
        // 4. Lakukan paginasi 8 data dengan withQueryString()
        $buku = $query->paginate(8)->withQueryString();
        // 5. Ambil list penerbit unik untuk opsi dropdown filter
        $listPenerbit = Buku::query()
            ->whereNotNull('penerbit')
            ->distinct()
            ->orderBy('penerbit')
            ->pluck('penerbit');
        // 6. Return view 'home' dengan data buku dan list penerbit
        
        return view('home', [
            'buku'           => $buku,
            'listPenerbit'   => $listPenerbit,
            'daftarPenerbit' => $listPenerbit,
            'search'         => $search,
            'penerbit'       => $penerbit,
            'status'         => $status,
            'sort'           => $sort,
        ]);
    }

    /**
     * Menampilkan halaman detail informasi sebuah buku untuk publik/mahasiswa.
     */
    public function show(Buku $buku)
    {
        // TODO 3: Kembalikan view 'home_show' membawa data $buku
        return view('home_show', compact('buku'));
    }
}
