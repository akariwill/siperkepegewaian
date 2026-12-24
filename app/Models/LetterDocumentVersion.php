<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterDocumentVersion extends Model
{
    protected $fillable = ['version','kind','template_code','template_hash','path','original_name','sha256','metadata','uploaded_by'];
    protected function casts(): array { return ['metadata' => 'array']; }
    public function letter(): BelongsTo { return $this->belongsTo(Letter::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by'); }
}
