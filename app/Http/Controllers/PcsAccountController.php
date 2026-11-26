<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PcsAccountController extends Controller
{
    private function input(Request $request): array
    {
        return $request->validate([
            'bank' => ['required', 'string', 'max:100'],
            'account_no' => ['required', 'regex:/^\d{6,20}$/'],
            'account_name' => ['required', 'string', 'max:255'],
        ]);
    }

    public function index(Request $request): View
    {
        $editAccount = $request->filled('edit')
            ? DB::table('pcs_accounts')->find($request->integer('edit'))
            : null;
        abort_if($request->filled('edit') && !$editAccount, 404, 'Rekening pengirim tidak ditemukan.');

        return view('pcs-accounts.index', [
            'rows' => DB::table('pcs_accounts as p')
                ->leftJoin('users as maker', 'maker.id', '=', 'p.created_by')
                ->leftJoin('users as checker', 'checker.id', '=', 'p.reviewed_by')
                ->select('p.*', 'maker.full_name as created_name', 'checker.full_name as reviewed_name')
                ->orderBy('p.bank')->get(),
            'pending' => $request->user()->role === 'checker'
                ? DB::table('pcs_accounts')->where('status', 'PENDING')->orderBy('created_at')->get()
                : collect(),
            'pendingChanges' => $request->user()->role === 'checker'
                ? DB::table('pcs_account_changes as c')->join('pcs_accounts as p', 'p.id', '=', 'c.pcs_account_id')
                    ->select('c.*', 'p.bank as current_bank', 'p.account_no as current_account_no', 'p.account_name as current_account_name')
                    ->where('c.status', 'PENDING')->orderBy('c.requested_at')->get()
                : collect(),
            'banks' => ['BNI', 'BRI', 'Mandiri', 'BCA', 'BTN', 'Bank Syariah Indonesia', 'CIMB Niaga', 'Lainnya'],
            'editAccount' => $editAccount,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->input($request);
        $isMaker = $request->user()->role === 'maker';
        DB::table('pcs_accounts')->insert([
            ...$data,
            'active' => !$isMaker,
            'status' => $isMaker ? 'PENDING' : 'ACTIVE',
            'created_by' => $request->user()->id,
            'created_at' => now(),
        ]);
        return back()->with('ok', $isMaker ? 'Rekening pengirim diajukan ke Checker.' : 'Rekening pengirim ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $account = DB::table('pcs_accounts')->find($id);
        abort_unless($account, 404, 'Rekening pengirim tidak ditemukan.');
        $data = $this->input($request);

        if ($request->user()->role === 'maker') {
            abort_if(DB::table('pcs_account_changes')->where('pcs_account_id', $id)->where('status', 'PENDING')->exists(), 409, 'Masih ada perubahan yang menunggu persetujuan Checker.');
            DB::table('pcs_account_changes')->insert([
                ...$data,
                'pcs_account_id' => $id,
                'status' => 'PENDING',
                'requested_by' => $request->user()->id,
                'requested_at' => now(),
            ]);
            return redirect()->route('pcs.index')->with('ok', 'Perubahan rekening pengirim diajukan ke Checker.');
        }

        DB::table('pcs_accounts')->where('id', $id)->update($data);
        return redirect()->route('pcs.index')->with('ok', 'Rekening pengirim diperbarui.');
    }

    public function review(Request $request, int $id): RedirectResponse
    {
        $request->validate(['action' => ['required', 'in:setujui,tolak']]);
        $account = DB::table('pcs_accounts')->where('id', $id)->where('status', 'PENDING')->first();
        abort_unless($account, 404, 'Pengajuan rekening pengirim tidak ditemukan.');
        abort_if($account->created_by === $request->user()->id, 403, 'Anda tidak dapat menyetujui pengajuan sendiri.');

        $approved = $request->input('action') === 'setujui';
        DB::table('pcs_accounts')->where('id', $id)->update([
            'active' => $approved,
            'status' => $approved ? 'ACTIVE' : 'REJECTED',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        return back()->with('ok', $approved ? 'Rekening pengirim disetujui dan dapat digunakan.' : 'Pengajuan rekening pengirim ditolak.');
    }

    public function reviewChange(Request $request, int $changeId): RedirectResponse
    {
        $request->validate(['action' => ['required', 'in:setujui,tolak']]);
        $change = DB::table('pcs_account_changes')->where('id', $changeId)->where('status', 'PENDING')->first();
        abort_unless($change, 404, 'Pengajuan perubahan rekening pengirim tidak ditemukan.');
        abort_if($change->requested_by === $request->user()->id, 403, 'Anda tidak dapat menyetujui pengajuan sendiri.');

        $approved = $request->input('action') === 'setujui';
        DB::transaction(function () use ($change, $request, $approved): void {
            DB::table('pcs_account_changes')->where('id', $change->id)->update([
                'status' => $approved ? 'APPROVED' : 'REJECTED',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            if ($approved) {
                DB::table('pcs_accounts')->where('id', $change->pcs_account_id)->update([
                    'bank' => $change->bank,
                    'account_no' => $change->account_no,
                    'account_name' => $change->account_name,
                ]);
            }
        });
        return back()->with('ok', $approved ? 'Perubahan rekening pengirim disetujui.' : 'Perubahan rekening pengirim ditolak.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $row = DB::table('pcs_accounts')->find($id);
        abort_unless($row, 404);
        DB::table('pcs_accounts')->where('id', $id)->update(['active' => !$row->active]);
        return back()->with('ok', 'Status rekening diperbarui.');
    }
}
