<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Banca extends Model
{
    protected $table = 'bancas';

    protected $fillable = ['feira_id', 'nome', 'feira', 'horario', 'categoria'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function feiraRel(): BelongsTo
    {
        return $this->belongsTo(Feira::class, 'feira_id');
    }

    public function produtos(): HasMany
    {
        return $this->hasMany(Produto::class);
    }

    public function vendas(): HasMany
    {
        return $this->hasMany(Venda::class);
    }
}
