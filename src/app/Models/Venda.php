<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venda extends Model
{
    protected $table = 'vendas';

    protected $fillable = ['banca_id', 'forma_pagamento', 'total', 'vendida_em'];

    protected $casts = [
        'total' => 'decimal:2',
        'vendida_em' => 'datetime',
    ];

    public function banca(): BelongsTo
    {
        return $this->belongsTo(Banca::class);
    }

    public function itens(): HasMany
    {
        return $this->hasMany(VendaItem::class);
    }
}
