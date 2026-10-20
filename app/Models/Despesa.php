<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Despesa extends Model
{
    use HasFactory;

    protected $fillable = [
        'categoria',
        'descricao',
        'valor',
        'data_despesa',
        'metodo',
        'referencia',
        'registado_por',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'data_despesa' => 'date',
    ];

    public function registadoPor()
    {
        return $this->belongsTo(User::class, 'registado_por');
    }
}
