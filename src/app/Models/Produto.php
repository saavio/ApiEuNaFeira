<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'nome', 'categoria', 'preco', 'unidade', 'quantidade', 'estoque_minimo',
    ];

    protected $casts = [
        'preco' => 'decimal:2',
        'quantidade' => 'float',
        'estoque_minimo' => 'float',
    ];

    public function banca(): BelongsTo
    {
        return $this->belongsTo(Banca::class);
    }
}
