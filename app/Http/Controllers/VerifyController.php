<?php

namespace App\Http\Controllers;

use App\Models\Vp;
use App\Services\VpService;

class VerifyController extends Controller
{
    public function show(string $code, VpService $svc)
    {
        $id = Vp::where('verify_code', $code)->value('id');
        if (! $id) {
            return response()->view('verify', ['vp' => null, 'match' => false], 404);
        }
        $vp = $svc->load($id);

        return view('verify', ['vp' => $vp, 'match' => hash_equals((string) $vp->doc_hash, $svc->docHash($vp))]);
    }
}
