<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Toko;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $me = $request->user();

        $users = User::with('toko')
            ->whereIn('role', ['admin', 'kasir'])
            ->when(! $me->isSuperadmin(), fn ($q) => $q->where('id_toko', $me->id_toko)->where('role', 'kasir'))
            ->when($me->isSuperadmin() && $request->toko, fn ($q, $id) => $q->where('id_toko', $id))
            ->when($request->q, fn ($q, $cari) => $q->where(function ($w) use ($cari) {
                $w->where('nama', 'like', "%{$cari}%")->orWhere('username', 'like', "%{$cari}%");
            }))
            ->orderBy('role')->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        $tokoList = $me->isSuperadmin() ? Toko::orderBy('nama_toko')->get() : collect();

        return view('user.index', compact('users', 'tokoList'));
    }

    public function create(Request $request)
    {
        return view('user.form', [
            'user'     => new User(['status' => 'aktif', 'role' => 'kasir']),
            'tokoList' => $this->daftarToko($request),
        ]);
    }

    public function store(Request $request)
    {
        User::create($this->validasi($request));

        return redirect()->route('user.index')->with('sukses', 'Akun ditambahkan.');
    }

    public function edit(Request $request, User $user)
    {
        $this->otorisasi($request, $user);

        return view('user.form', [
            'user'     => $user,
            'tokoList' => $this->daftarToko($request),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->otorisasi($request, $user);

        $data = $this->validasi($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);          // kosong = password tidak diubah
        }
        $user->update($data);

        return redirect()->route('user.index')->with('sukses', 'Akun diperbarui.');
    }

    private function otorisasi(Request $request, User $user): void
    {
        $me = $request->user();

        $boleh = in_array($user->role, ['admin', 'kasir'], true)
            && ($me->isSuperadmin() || ($user->role === 'kasir' && (int) $user->id_toko === (int) $me->id_toko));

        abort_unless($boleh, 403);
    }

    private function daftarToko(Request $request)
    {
        return $request->user()->isSuperadmin()
            ? Toko::where('status', 'aktif')->orderBy('nama_toko')->get()
            : collect();
    }

    private function validasi(Request $request, ?User $user = null): array
    {
        $me = $request->user();

        // Admin hanya boleh membuat/mengubah kasir di tokonya sendiri (dipaksa di server).
        if (! $me->isSuperadmin()) {
            $request->merge(['role' => 'kasir', 'id_toko' => $me->id_toko]);
        }

        return $request->validate([
            'nama'     => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash',
                Rule::unique('user', 'username')->ignore($user?->id_user, 'id_user')],
            'role'     => ['required', Rule::in(['admin', 'kasir'])],
            'id_toko'  => ['required', Rule::exists('toko', 'id_toko')],
            'status'   => ['required', Rule::in(['aktif', 'nonaktif'])],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ], [
            'username.unique'    => 'Username sudah dipakai.',
            'id_toko.required'   => 'Pilih toko untuk akun ini.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);
    }
}
