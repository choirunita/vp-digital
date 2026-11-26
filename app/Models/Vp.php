<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Voucher pembayaran. */
class Vp extends Model
{
    protected $table = 'vps';

    protected $guarded = ['id'];

    public const EDITABLE = ['DRAFT', 'DIKEMBALIKAN'];

    public const APPROVED = ['DISETUJUI', 'DICETAK', 'SELESAI'];

    protected function casts(): array
    {
        return [
            'pay_date' => 'date:Y-m-d',
            'submitted_at' => 'datetime',
            'checked_at' => 'datetime',
            'approved_at' => 'datetime',
            'printed_at' => 'datetime',
            'completed_at' => 'datetime',
            'total' => 'integer',
            'revision' => 'integer',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(VpLine::class)->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(VpAttachment::class)->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(VpHistory::class)->orderByDesc('id');
    }

    public function pcsAccount(): BelongsTo
    {
        return $this->belongsTo(PcsAccount::class);
    }

    public function maker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'maker_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checker_id');
    }

    public function approver1(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver1_id');
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function isMass(): bool
    {
        return $this->kind === 'MASS';
    }

    public function isApproved(): bool
    {
        return in_array($this->status, self::APPROVED, true);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, self::EDITABLE, true);
    }

    public function label(): string
    {
        return $this->reg_no ?: 'Draft #'.$this->id;
    }
}
