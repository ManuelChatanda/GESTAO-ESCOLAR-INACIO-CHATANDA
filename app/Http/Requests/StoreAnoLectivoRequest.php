<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnoLectivoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $anoId = $this->route('ano_lectivo')?->id;

        return [
            'designacao' => [
                'required',
                'string',
                'max:20',
                Rule::unique('ano_lectivos', 'designacao')->ignore($anoId),
            ],
            'data_inicio' => 'required|date',
            'data_fim' => 'required|date|after:data_inicio',
            'ativo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'designacao.required' => 'A designação é obrigatória.',
            'designacao.unique' => 'Já existe um ano lectivo com esta designação.',
            'designacao.max' => 'A designação não pode ter mais de 20 caracteres.',
            'data_inicio.required' => 'A data de início é obrigatória.',
            'data_inicio.date' => 'A data de início é inválida.',
            'data_fim.required' => 'A data de fim é obrigatória.',
            'data_fim.date' => 'A data de fim é inválida.',
            'data_fim.after' => 'A data de fim tem de ser depois da data de início.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ativo' => $this->has('ativo'),
        ]);
    }
}