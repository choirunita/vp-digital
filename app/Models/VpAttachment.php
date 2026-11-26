<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VpAttachment extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['uploaded_at' => 'datetime'];
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->filename, PATHINFO_EXTENSION));
    }

    public function previewable(): bool
    {
        return in_array($this->extension(), ['pdf', 'png', 'jpg', 'jpeg'], true);
    }
}
