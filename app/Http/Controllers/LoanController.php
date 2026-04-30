<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    // Variabel untuk data umum
    protected $title = 'Loan';
    protected $menu = 'loan';
    protected $directory = 'admin.loan'; // Diubah ke folder view category

    public function index()
    {
        //Menyiapkan array untuk dikirim ke view
        $data['title'] = $this->title;
        $data['menu'] = $this->menu;

        //Mengambil data dari database
        $data['loan'] = Loan::with(['user', 'item'])->latest()->get();

        //Me-return view dari data
        return view($this->directory . '.index', $data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $data['title'] = $this->title;
        $data['menu'] = $this->menu;

        // Ambil data user yang rolenya siswa
        $data['users'] = User::where('role', 'Siswa')->get();

        // Ambil semua data item
        $data['items'] = Item::all();

        return view($this->directory . '.create', $data);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // 1. Validasi data
        $validatedData = $request->validate([
            'user_id' => 'required',
            'item_id' => 'required',
            'loan_date' => 'required|date',
            'return_date' => 'required|date|after_or_equal:loan_date',
        ]);

        // 3. Simpan data ke database

        $loan = Loan::create($validatedData);



        // 4. Redirect dengan pesan sukses

        if ($loan) {

            return redirect()->route('loan.index')->with([

                'status' => 'success',

                'title' => 'Berhasil',

                'message' => 'Data Peminjaman Berhasil Ditambahkan!'

            ]);
        } else {

            return redirect()->route('loan.index')->with([

                'status' => 'error',

                'title' => 'Gagal',

                'message' => 'Data Peminjaman Gagal Ditambahkan!'

            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Loan $loan)
    {
        // 1. Gunakan Route Model Binding, variabel $loan sudah siap pakai.
        //    Tidak perlu lagi mencari manual dengan findOrFail().

        // 2. Siapkan data umum.
        $data['title'] = $this->title;
        $data['menu'] = $this->menu;

        // 3. Muat relasi (eager load) ke dalam model $loan yang sudah ada.
        $loan->load(['user', 'item.category']);
        $data['loan'] = $loan;

        // 4. Kirim semua data ke view.
        return view($this->directory . '.show', $data);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Loan $loan)
    {
        $data['title'] = $this->title;
        $data['menu'] = $this->menu;

        // Cari data peminjaman berdasarkan ID menggunakan Model Binding
        $data['loan'] = $loan;

        // Ambil data user yang rolenya siswa
        $data['users'] = user::where('role', 'Siswa')->get();

        // Ambil semua data item
        $data['items'] = item::all();

        return view($this->directory . '.edit', $data);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Loan $loan)
    {
        // 1. Gunakan Route Model Binding, variabel $loan sudah siap pakai.
        $validatedData = $request->validate([
            'user_id' => 'required',
            'item_id' => 'required',
            'loan_date' => 'required|date',
            'return_date' => 'required|date|after_or_equal:loan_date',
        ]);

        // 2. Jalankan pengecekan ketersediaan HANYA JIKA item pinjaman diubah.
        if ($loan->item_id != $validatedData['item_id']) {
            $newItem = Item::findOrFail($validatedData['item_id']);

            // Cek jika item baru dalam kondisi rusak.
            if ($newItem->condition === 'Rusak') {
                return redirect()->back()->withInput()->with([
                    'status' => 'error',
                    'title' => 'Gagal',
                    'message' => 'Barang baru yang dipilih dalam kondisi rusak.'
                ]);
            }

            // Cek jika item baru sedang dipinjam oleh orang lain.
            $isBorrowed = Loan::where('item_id', $validatedData['item_id'])->where('status', 'Dipinjam')->exists();
            if ($isBorrowed) {
                return redirect()->back()->withInput()->with([
                    'status' => 'error',
                    'title' => 'Gagal',
                    'message' => 'Barang baru yang dipilih sedang dipinjam.'
                ]);
            }
        }

        // 3. Update data peminjaman di database.
        $updateProcess = $loan->update($validatedData);

        // 4. Redirect dengan pesan status berdasarkan hasil update.
        if ($updateProcess) {
            return redirect()->route('loan.index')->with([
                'status' => 'success',
                'title' => 'Berhasil',
                'message' => 'Data Peminjaman Berhasil Diubah!'
            ]);
        } else {
            return redirect()->route('loan.index')->with([
                'status' => 'error',
                'title' => 'Gagal',
                'message' => 'Data Peminjaman Gagal Diubah!'
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Loan $loan)
    {
        // 1. Gunakan Route Model Binding, variabel $loan sudah siap pakai untuk hapus data peminjaman.
        $deleteProcess = $loan->delete();

        // 2. Redirect dengan pesan status berdasarkan hasil proses hapus.
        if ($deleteProcess) {
            return redirect()->route('loan.index')->with([
                'status' => 'success',
                'title' => 'Berhasil',
                'message' => 'Data Peminjaman Berhasil Dihapus!'
            ]);
        } else {
            return redirect()->route('loan.index')->with([
                'status' => 'error',
                'title' => 'Gagal',
                'message' => 'Data Peminjaman Gagal Dihapus!'
            ]);
        }
    }

    public function returnItem(Loan $loan)
    {

        // 1. Gunakan Route Model Binding, variabel $loan sudah siap pakai.
        //    Tidak perlu lagi mencari manual dengan findOrFail().

        // 2. Cek apakah barang sudah pernah dikembalikan.

        if ($loan->status == 'Dikembalikan') {

            return redirect()->route('loan.index')->with([

                'status' => 'info',

                'title' => 'Informasi',

                'message' => 'Barang ini sudah dikembalikan sebelumnya.'

            ]);
        }



        // 3. Update status peminjaman dan tanggal pengembalian aktual.

        $loan->status = 'Dikembalikan';

        $loan->actual_return_date = now();

        $updateProcess = $loan->save();



        // 4. Redirect dengan pesan status berdasarkan hasil proses simpan.

        if ($updateProcess) {

            return redirect()->route('loan.index')->with([

                'status' => 'success',

                'title' => 'Berhasil',

                'message' => 'Barang telah berhasil dikembalikan!'

            ]);
        } else {

            return redirect()->route('loan.index')->with([

                'status' => 'error',

                'title' => 'Gagal',

                'message' => 'Proses pengembalian barang gagal.'

            ]);
        }
    }
}