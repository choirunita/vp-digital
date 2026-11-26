<?php

namespace App\Http\Controllers;

use App\Models\PcsAccount;
use App\Models\User;
use App\Support\Audit;
use App\Support\Fmt;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users(Request $request)
    {
        return view('admin.users', [
            'rows' => User::orderBy('role')->orderBy('full_name')->get(),
            'tempPw' => $request->session()->pull('tempPw'),
        ]);
    }

    public static function tempPassword(): string
    {
        return 'Pcs-'.bin2hex(random_bytes(4)).'9';
    }

    public function storeUser(Request $request)
    {
        $username = mb_strtolower(trim((string) $request->input('username')));
        if (! preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
            abort(400, 'Nama pengguna 3–30 karakter: huruf kecil, angka, titik, garis bawah, atau tanda hubung.');
        }
        $role = (string) $request->input('role');
        if (! isset(Fmt::ROLES[$role])) {
            abort(400, 'Peran tidak valid.');
        }
        if (User::where('username', $username)->exists()) {
            abort(409, 'Nama pengguna sudah dipakai.');
        }
        $pw = self::tempPassword();
        $u = User::create([
            'username' => $username, 'password' => $pw, 'role' => $role, 'must_change_pw' => true,
            'full_name' => mb_substr(trim((string) $request->input('full_name', $username)) ?: $username, 0, 100),
            'title' => mb_substr(trim((string) $request->input('title', '')), 0, 100),
        ]);
        Audit::log('PENGGUNA_TAMBAH', 'user', $u->id, "{$username} ({$role})");
        $request->session()->put('tempPw', ['username' => $username, 'pw' => $pw]);

        return redirect('/admin/pengguna');
    }

    public function updateUser(Request $request, $id)
    {
        $u = User::find((int) $id);
        if (! $u) {
            abort(404, 'Pengguna tidak ditemukan.');
        }
        if ($request->input('action') === 'reset') {
            $pw = self::tempPassword();
            $u->forceFill(['password' => $pw, 'must_change_pw' => true])->save();
            Audit::log('PENGGUNA_RESET_SANDI', 'user', $u->id, $u->username);
            $request->session()->put('tempPw', ['username' => $u->username, 'pw' => $pw]);

            return redirect('/admin/pengguna');
        }
        $role = isset(Fmt::ROLES[$request->input('role')]) ? $request->input('role') : $u->role;
        $active = $request->input('active') === '1';
        if ($u->id === $request->user()->id && (! $active || $role !== 'admin')) {
            abort(400, 'Anda tidak dapat menonaktifkan atau mengubah peran akun Anda sendiri.');
        }
        $old = $u->role;
        $u->update([
            'full_name' => mb_substr(trim((string) $request->input('full_name', $u->full_name)), 0, 100) ?: $u->full_name,
            'title' => mb_substr(trim((string) $request->input('title', '')), 0, 100),
            'role' => $role, 'active' => $active,
        ]);
        Audit::log('PENGGUNA_UBAH', 'user', $u->id, "{$u->username}: peran {$old}->{$role}, aktif ".($active ? 1 : 0));
        $this->flash('ok', "Data {$u->username} disimpan.");

        return redirect('/admin/pengguna');
    }

    public function pcs()
    {
        return view('admin.pcs', ['rows' => PcsAccount::orderBy('bank')->get()]);
    }

    public function storePcs(Request $request)
    {
        if ($id = (int) $request->input('id')) {
            PcsAccount::where('id', $id)->update(['active' => $request->input('active') === '1', 'updated_at' => now()]);
            Audit::log('REKENING_PCS_UBAH', 'pcs_account', $id, 'aktif='.$request->input('active'));
        } else {
            $no = preg_replace('/[\s.-]/', '', (string) $request->input('account_no'));
            $bank = mb_substr(trim((string) $request->input('bank')), 0, 40);
            $name = mb_substr(trim((string) $request->input('account_name')), 0, 120);
            if ($bank === '' || ! preg_match('/^\d{6,20}$/', $no) || $name === '') {
                abort(400, 'Bank, nomor rekening (6–20 digit), dan nama rekening wajib diisi.');
            }
            $a = PcsAccount::create(['bank' => $bank, 'account_no' => $no, 'account_name' => $name]);
            Audit::log('REKENING_PCS_TAMBAH', 'pcs_account', $a->id, "{$bank} {$no}");
        }

        return redirect('/admin/rekening-pcs');
    }
}
