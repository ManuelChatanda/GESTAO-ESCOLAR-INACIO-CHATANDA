<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisciplinaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $disciplinaId = $this->route('disciplina')?->id;

        return [
            'nome' => [
                'required',
                'string',
                'max:100',
            ],
            'codigo' => [
                'required',
                'string',
                'max:10',
                Rule::unique('disciplinas', 'codigo')
                    ->where('classe_id', $this->classe_id)
                    ->where('curso_id', $this->curso_id)
                    ->ignore($disciplinaId),
            ],
            'classe_id' => 'required|exists:classes,id',
            'curso_id' => 'nullable|exists:cursos,id',
            'tem_exame' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da disciplina é obrigatório.',
            'nome.max' => 'O nome não pode ter mais de 100 caracteres.',
            'codigo.required' => 'O código é obrigatório.',
            'codigo.unique' => 'Já existe uma disciplina com este código nesta classe/curso.',
            'codigo.max' => 'O código não pode ter mais de 10 caracteres.',
            'classe_id.required' => 'Selecione a classe.',
            'classe_id.exists' => 'A classe selecionada não existe.',
            'curso_id.exists' => 'O curso selecionado não existe.',
        ];
    }
}