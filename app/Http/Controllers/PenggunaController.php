<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePenggunaRequest;
use App\Http\Requests\UpdatePenggunaRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    /**
     * Tampilkan halaman kelola pengguna.
     */
    public function index(Request $request): View
    {
        return view('pengguna.index', [
            'daftarPengguna' => User::query()->orderBy('name')->get(),
            'penggunaAktif' => $request->user(),
        ]);
    }

    /**
     * Tambahkan pengguna baru.
     */
    public function store(StorePenggunaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $pengguna = User::query()->create([
            'name' => $data['name'],
            'username' => $data['username'],
            'password' => $data['password'],
            'role' => User::ROLE_USER,
        ]);

        return redirect()
            ->route('pengguna.index')
            ->with('status', 'Pengguna "'.$pengguna->name.'" berhasil ditambahkan.');
    }

    /**
     * Perbarui data pengguna (termasuk akun sendiri).
     */
    public function update(UpdatePenggunaRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $user->name = $data['name'];
        $user->username = $data['username'];

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        $user->save();

        $pesan = $request->user()->is($user)
            ? 'Akun Anda berhasil diperbarui.'
            : 'Pengguna "'.$user->name.'" berhasil diperbarui.';

        return redirect()->route('pengguna.index')->with('status', $pesan);
    }

    /**
     * Hapus pengguna lain.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return redirect()
                ->route('pengguna.index')
                ->with('galat', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if (User::query()->count() <= 1) {
            return redirect()
                ->route('pengguna.index')
                ->with('galat', 'Pengguna terakhir tidak dapat dihapus.');
        }

        $nama = $user->name;
        $user->delete();

        return redirect()
            ->route('pengguna.index')
            ->with('status', 'Pengguna "'.$nama.'" berhasil dihapus.');
    }
}
