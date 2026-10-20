<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMatriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'aluno_id' => ['required', 'exists:alunos,id'],
            'turma_id' => ['required', 'exists:turmas,id'],
            'data_matricula' => ['required', 'date'],
            'mes_adiantado' => ['required', 'integer', 'between:1,12'],
            'ano_adiantado' => ['required', 'integer', 'min:2020', 'max:2100'],
        ];
    }

    public function messages(): array
    {
        return [
            'aluno_id.required' => 'Selecione um aluno.',
            'aluno_id.exists' => 'O aluno selecionado não existe.',
            'turma_id.required' => 'Selecione uma turma.',
            'turma_id.exists' => 'A turma selecionada não existe.',
            'data_matricula.required' => 'Informe a data da matrícula.',
            'data_matricula.date' => 'Informe uma data de matrícula válida.',
            'mes_adiantado.required' => 'Informe o mês da 1ª mensalidade.',
            'mes_adiantado.between' => 'O mês deve estar entre 1 e 12.',
            'ano_adiantado.required' => 'Informe o ano da 1ª mensalidade.',
            'ano_adiantado.min' => 'O ano deve ser maior ou igual a 2020.',
            'ano_adiantado.max' => 'O ano deve ser menor ou igual a 2100.',
        ];
    }
}