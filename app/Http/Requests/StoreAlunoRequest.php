<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAlunoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Todos os utilizadores autenticados podem matricular
    }

    public function rules(): array
    {
        return [
            'nome_completo' => 'required|string|max:150',
            'data_nascimento' => 'required|date|before:today',
            'sexo' => 'required|in:M,F',
            'numero_bi' => 'required|string|max:30|unique:alunos,numero_bi',
            'morada' => 'nullable|string|max:255',
            'nome_encarregado' => 'required|string|max:150',
            'contacto_encarregado' => 'required|string|max:30',
            'email_encarregado' => 'nullable|email|max:150',
        ];
    }

    public function messages(): array
    {
        return [
            'nome_completo.required' => 'O nome completo é obrigatório.',
            'data_nascimento.required' => 'A data de nascimento é obrigatória.',
            'data_nascimento.before' => 'A data de nascimento deve ser anterior a hoje.',
            'sexo.required' => 'Selecione o sexo.',
            'sexo.in' => 'O sexo deve ser M (Masculino) ou F (Feminino).',
            'numero_bi.required' => 'O número do BI é obrigatório.',
            'numero_bi.unique' => 'Já existe um aluno com este número de BI.',
            'nome_encarregado.required' => 'O nome do encarregado é obrigatório.',
            'contacto_encarregado.required' => 'O contacto do encarregado é obrigatório.',
        ];
    }
}