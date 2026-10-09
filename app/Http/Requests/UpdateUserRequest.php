<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        return [
            'name' => 'required|string|max:150',
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'password' => 'nullable|string|min:6|confirmed',
            'perfil' => [
                'required',
                Rule::in(['admin', 'direcao', 'secretaria', 'professor']),
            ],
            'ativo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O nome é obrigatório.',
            'email.required' => 'O email é obrigatório.',
            'email.unique' => 'Já existe um utilizador com este email.',
            'password.min' => 'A password deve ter pelo menos 6 caracteres.',
            'password.confirmed' => 'As passwords não coincidem.',
            'perfil.required' => 'Selecione o perfil.',
            'perfil.in' => 'Perfil inválido.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ativo' => $this->has('ativo'),
        ]);
    }
}