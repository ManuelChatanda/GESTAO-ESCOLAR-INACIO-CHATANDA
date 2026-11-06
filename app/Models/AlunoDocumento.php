<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlunoDocumento extends Model
{
    protected $table = 'aluno_documentos';

    protected $fillable = [
        'aluno_id',
        'user_id',
        'tipo',
        'titulo',
        'nome_original',
        'caminho',
        'mime_type',
        'tamanho',
        'observacao',
    ];

    public function aluno()
    {
        return $this->belongsTo(Aluno::class);
    }

    public function enviadoPor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
