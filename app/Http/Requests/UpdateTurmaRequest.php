<?php

namespace App\Http\Requests;

use App\Models\Sala;
use Illuminate\Contracts\Validation\Validator;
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
            'turno' => 'required|string|in:Manhã,Tarde,Noite', // ✅ APENAS 3 OPÇÕES
            'classe_id' => 'required|exists:classes,id',
            'curso_id' => 'nullable|exists:cursos,id',
            'ano_lectivo_id' => 'required|exists:ano_lectivos,id',
            'sala_id' => [
                'nullable',
                'integer',
                Rule::exists('salas', 'id')->where(fn ($query) => $query
                    ->where('ativo', true)
                    ->orWhere('id', $this->turma?->sala_id)),
            ],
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
            'nome.unique' => 'Já existe uma turma com este nome neste ano lectivo.',
            'turno.required' => 'Selecione o turno da turma.',
            'turno.in' => 'O turno selecionado é inválido.',
            'classe_id.required' => 'Selecione a classe.',
            'ano_lectivo_id.required' => 'Selecione o ano lectivo.',
            'sala_id.exists' => 'Selecione uma sala ativa.',
            'capacidade_maxima.required' => 'A capacidade máxima é obrigatória.',
        ];
    }
}