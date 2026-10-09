<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $cursoId = $this->route('curso')?->id;

        return [
            'nome' => [
                'required',
                'string',
                'max:150',
                Rule::unique('cursos', 'nome')->ignore($cursoId),
            ],
            'codigo' => [
                'required',
                'string',
                'max:10',
                Rule::unique('cursos', 'codigo')->ignore($cursoId),
            ],
            'descricao' => 'nullable|string|max:500',
            'ativo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do curso é obrigatório.',
            'nome.unique' => 'Já existe um curso com este nome.',
            'codigo.required' => 'O código do curso é obrigatório.',
            'codigo.unique' => 'Já existe um curso com este código.',
            'codigo.max' => 'O código não pode ter mais de 10 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ativo' => $this->has('ativo'),
        ]);
    }
}