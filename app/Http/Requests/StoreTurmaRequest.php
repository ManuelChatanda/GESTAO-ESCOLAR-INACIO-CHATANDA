<?php

namespace App\Http\Requests;

use App\Models\Sala;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class StoreTurmaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome'              => 'required|string|max:50',
            'turno'             => 'required|string|in:Manhã,Tarde,Noite', // ✅ APENAS 3 OPÇÕES
            'classe_id'         => 'required|exists:classes,id',
            'curso_id'          => 'nullable|exists:cursos,id',
            'ano_lectivo_id'    => 'required|exists:ano_lectivos,id',
            'sala_id'           => ['nullable', 'integer', Rule::exists('salas', 'id')->where('ativo', true)],
            'capacidade_maxima' => 'required|integer|min:1|max:100',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $sala = $this->input('sala_id') ? Sala::find($this->input('sala_id')) : null;
            $capacidadeTurma = $this->input('capacidade_maxima');

            if ($sala && is_numeric($capacidadeTurma) && (int) $capacidadeTurma > $sala->capacidade) {
                $validator->errors()->add('capacidade_maxima', 'A capacidade da turma excede a capacidade da sala selecionada.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da turma é obrigatório.',
            'nome.max' => 'O nome não pode ter mais de 50 caracteres.',
            'turno.required' => 'Selecione o turno da turma.',
            'turno.in' => 'O turno selecionado é inválido.',
            'classe_id.required' => 'Selecione a classe.',
            'classe_id.exists' => 'A classe selecionada não existe.',
            'curso_id.exists' => 'O curso selecionado não existe.',
            'ano_lectivo_id.required' => 'Selecione o ano lectivo.',
            'ano_lectivo_id.exists' => 'O ano lectivo selecionado não existe.',
            'sala_id.exists' => 'Selecione uma sala ativa.',
            'capacidade_maxima.required' => 'A capacidade máxima é obrigatória.',
            'capacidade_maxima.min' => 'A capacidade deve ser no mínimo 1.',
            'capacidade_maxima.max' => 'A capacidade não pode passar de 100.',
        ];
    }
}