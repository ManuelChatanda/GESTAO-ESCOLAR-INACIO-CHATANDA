<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTurmaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:50',
                Rule::unique('turmas', 'nome')
                    ->where('ano_lectivo_id', $this->ano_lectivo_id)
                    ->ignore($this->turma?->id),
            ],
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
            'nome.unique' => 'Já existe uma turma com este nome neste ano lectivo.',
            'classe_id.required' => 'Selecione a classe.',
            'ano_lectivo_id.required' => 'Selecione o ano lectivo.',
            'capacidade_maxima.required' => 'A capacidade máxima é obrigatória.',
        ];
    }
}