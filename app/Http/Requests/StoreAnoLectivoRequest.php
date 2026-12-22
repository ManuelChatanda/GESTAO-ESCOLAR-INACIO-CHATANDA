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
            'inicio_2_trimestre' => 'nullable|required_with:inicio_3_trimestre|date|after:data_inicio|before:data_fim',
            'inicio_3_trimestre' => 'nullable|required_with:inicio_2_trimestre|date|after:inicio_2_trimestre|before:data_fim',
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
            'inicio_2_trimestre.*' => 'Indique o início do 2.º trimestre, dentro do ano lectivo.',
            'inicio_3_trimestre.*' => 'Indique o início do 3.º trimestre, depois do 2.º e dentro do ano lectivo.',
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