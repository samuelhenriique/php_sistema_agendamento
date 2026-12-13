<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'device'])]
class InscricaoPush extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'push_subscriptions';

    public function user(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }

    public static function hashFor(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
