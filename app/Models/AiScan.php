<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiScan extends Model
{
    protected $table = 'ai_scan';
    protected $fillable = ['jenis', 'foto_path', 'hasil_json', 'hasil_dikonfirmasi', 'status', 'error', 'user_id'];

    protected function casts(): array
    {
        return ['hasil_json' => 'array', 'hasil_dikonfirmasi' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
