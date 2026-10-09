<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTurmaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => 'required|string|max:50',
            'classe_id' => 'required|exists:classes,id',
            'curso_id' => 'nullable|exists:cursos,id',
            'ano_lectivo_id' => 'required|exists:ano_lectivos,id',
            'capacidade_maxima' => 'required|integer|min:1|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da turma é obrigatório.',
            'nome.max' => 'O nome não pode ter mais de 50 caracteres.',
            'classe_id.required' => 'Selecione a classe.',
            'classe_id.exists' => 'A classe selecionada não existe.',
            'curso_id.exists' => 'O curso selecionado não existe.',
            'ano_lectivo_id.required' => 'Selecione o ano lectivo.',
            'ano_lectivo_id.exists' => 'O ano lectivo selecionado não existe.',
            'capacidade_maxima.required' => 'A capacidade máxima é obrigatória.',
            'capacidade_maxima.min' => 'A capacidade deve ser no mínimo 1.',
            'capacidade_maxima.max' => 'A capacidade não pode passar de 100.',
        ];
    }
}