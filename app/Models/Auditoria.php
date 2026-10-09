<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Auditoria extends Model
{
    use HasFactory;

    protected $table = 'auditorias';

    protected $fillable = [
        'user_id',
        'acao',
        'entidade',
        'entidade_id',
        'dados_antes',
        'dados_depois',
        'ip',
    ];

    protected $casts = [
        'dados_antes' => 'array',
        'dados_depois' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}