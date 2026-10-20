<?php

namespace App\Http\Requests;

use App\Models\Classe;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClasseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $classeDaRota = $this->route('class') ?? $this->route('classe');
        $classeId = $classeDaRota instanceof Classe
            ? $classeDaRota->getKey()
            : $classeDaRota;

        return [
            'nome' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classes', 'nome')->ignore($classeId),
            ],
            'ordem' => 'required|integer|min:1|max:20',
            'nivel_ensino_id' => 'required|exists:niveis_ensino,id',
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da classe é obrigatório.',
            'nome.unique' => 'Já existe uma classe com este nome.',
            'ordem.required' => 'A ordem é obrigatória.',
            'ordem.integer' => 'A ordem tem de ser um número.',
            'ordem.min' => 'A ordem deve ser no mínimo 1.',
            'ordem.max' => 'A ordem não pode passar de 20.',
            'nivel_ensino_id.required' => 'Selecione o nível de ensino.',
            'nivel_ensino_id.exists' => 'O nível selecionado não existe.',
        ];
    }
}