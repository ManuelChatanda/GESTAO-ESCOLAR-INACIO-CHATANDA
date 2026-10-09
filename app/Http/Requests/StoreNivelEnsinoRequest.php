<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNivelEnsinoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $nivelId = $this->route('nivel')?->id;

        return [
            'nome' => [
                'required',
                'string',
                'max:100',
                Rule::unique('niveis_ensino', 'nome')->ignore($nivelId),
            ],
            'ordem' => 'required|integer|min:1|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome do nível é obrigatório.',
            'nome.unique' => 'Já existe um nível com este nome.',
            'nome.max' => 'O nome não pode ter mais de 100 caracteres.',
            'ordem.required' => 'A ordem é obrigatória.',
            'ordem.integer' => 'A ordem tem de ser um número.',
            'ordem.min' => 'A ordem deve ser no mínimo 1.',
            'ordem.max' => 'A ordem não pode passar de 20.',
        ];
    }
}