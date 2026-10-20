<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAlunoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome_completo' => 'required|string|max:150',
            'data_nascimento' => 'required|date|before:today',
            'sexo' => 'required|in:M,F',
            'tipo_aluno' => 'required|in:novo,antigo,transferido,concluinte',
            
            'nome_pai' => 'nullable|string|max:150',
            'nome_mae' => 'nullable|string|max:150',
            
            'numero_bi' => 'required|string|max:30|unique:alunos,numero_bi',
            'naturalidade' => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'data_emissao_bi' => 'nullable|date',
            'data_validade_bi' => 'nullable|date|after_or_equal:data_emissao_bi',
            
            'morada' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'nome_completo.required' => 'O nome completo é obrigatório.',
            'data_nascimento.required' => 'A data de nascimento é obrigatória.',
            'data_nascimento.before' => 'A data de nascimento deve ser anterior a hoje.',
            'sexo.required' => 'Selecione o sexo.',
            'tipo_aluno.required' => 'Selecione o tipo de aluno.',
            'numero_bi.required' => 'O número do BI é obrigatório.',
            'numero_bi.unique' => 'Já existe um aluno com este número de BI.',
        ];
    }
}