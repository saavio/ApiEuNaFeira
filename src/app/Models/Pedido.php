<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = ['banca_id', 'cliente_id', 'status', 'total', 'observacao'];

    protected $casts = ['total' => 'decimal:2'];

    public function banca(): BelongsTo
    {
        return $this->belongsTo(Banca::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }
}
