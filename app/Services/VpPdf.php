<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vp;
use App\Support\Fmt;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Storage;

/** PDF VP (A4): satu VP per halaman pertama, dengan tanda tangan pindaian, QR verifikasi, dan SHA-256. */
class VpPdf
{
    /** @param  Vp[]  $vps */
    public function render(array $vps, User $viewer): string
    {
        $approver2 = User::where('role', 'approver2')->where('active', true)->orderBy('id')->value('full_name') ?: 'Direktur Utama';
        $items = array_map(fn (Vp $vp) => [
            'vp' => $vp,
            'approved' => $vp->isApproved(),
            'qr' => $vp->isApproved() && $vp->verify_code ? $this->qr(url('/v/'.$vp->verify_code)) : null,
            'sig' => [
                'maker' => $vp->submitted_at ? $this->image('signatures/'.($vp->maker?->signature_path)) : null,
                'checker' => $vp->checked_at ? $this->image('signatures/'.($vp->checker?->signature_path)) : null,
                'approver1' => $vp->isApproved() ? $this->image('signatures/'.($vp->approver1?->signature_path)) : null,
            ],
        ], $vps);

        $html = view('pdf.vp', [
            'items' => $items,
            'logo' => $this->dataUri(public_path('img/logo-pcs.png')),
            'approver2' => $approver2,
            'mask' => $viewer->role === 'guest',
            'printedBy' => $viewer->full_name.' ('.Fmt::ROLES[$viewer->role].')',
            'printedAt' => Fmt::wib(now()),
            'company' => config('vp.company_name'),
        ])->render();

        return Pdf::loadHTML($html)->setPaper('a4')->setOption(['isRemoteEnabled' => false, 'defaultFont' => 'Helvetica'])->output();
    }

    private function image(?string $rel): ?string
    {
        if (! $rel || str_ends_with($rel, '/')) {
            return null;
        }
        $path = Storage::disk('local')->path($rel);

        return is_file($path) ? $this->dataUri($path) : null;
    }

    private function dataUri(string $path): ?string
    {
        if (! is_file($path)) {
            return null;
        }
        $mime = mime_content_type($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($path));
    }

    private function qr(string $text): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'quietzoneSize' => 1,
            'outputBase64' => true,
        ]);

        return (new QRCode($options))->render($text);
    }
}
