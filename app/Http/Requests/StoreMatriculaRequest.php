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
            'ano_lectivo_id' => ['required', 'exists:ano_lectivos,id'],
            'data_matricula' => ['required', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'aluno_id.required' => 'Selecione um aluno.',
            'aluno_id.exists' => 'O aluno selecionado não existe.',
            'turma_id.required' => 'Selecione uma turma.',
            'turma_id.exists' => 'A turma selecionada não existe.',
            'ano_lectivo_id.required' => 'Selecione o ano lectivo.',
            'ano_lectivo_id.exists' => 'O ano lectivo selecionado não existe.',
            'data_matricula.required' => 'Informe a data da matrícula.',
            'data_matricula.date' => 'Informe uma data de matrícula válida.',
        ];
    }
}