<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Feira extends Model
{
    protected $table = 'feiras';

    protected $fillable = ['nome', 'endereco', 'latitude', 'longitude', 'place_id'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /** Uma feira tem várias bancas (de donos diferentes). */
    public function bancas(): HasMany
    {
        return $this->hasMany(Banca::class);
    }
}
