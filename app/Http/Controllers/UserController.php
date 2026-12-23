<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserCriaRequest;
use App\Models\FeatureFlag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

final class UserController extends ApiController
{
    /**
     * Registrar um novo usuário
     * @unauthenticated
     */
    public function cria(UserCriaRequest $request)
    {
        $registroEnabled = FeatureFlag::where('name', '=', 'user_registration')->value('enabled');

        if ($registroEnabled === null) {
            return $this->error('Configuração de registro de usuários não encontrada');
        }

        if (!$registroEnabled) {
            return $this->error('Registro de usuários desabilitado');
        }

        $data = $request->validated();

        try {
            $user = User::create($data);

            return $this->success('Usuário criado com sucesso', $user);
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao criar usuário.', null, 500);
        }
    }

    /**
     * Editar dados do usuário
     */
    public function edita(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required_with:password', 'string', 'current_password:sanctum'],
            'password' => ['sometimes', 'string', 'min:8'],
        ]);

        $passwordChanged = $request->filled('password');

        if ($request->has('name')) {
            $user->name = $request->input('name');
        }
        if ($request->has('email')) {
            $user->email = $request->input('email');
        }
        if ($passwordChanged) {
            $user->password = $request->input('password');
        }

        if ($user->save()) {
            if ($passwordChanged) {
                /** @var PersonalAccessToken|TransientToken $currentToken */
                $currentToken = $user->currentAccessToken();

                if ($currentToken instanceof PersonalAccessToken) {
                    $user->tokens()->whereKeyNot($currentToken->getKey())->delete();
                } else {
                    $user->tokens()->delete();
                }
            }

            return $this->success('Usuário atualizado com sucesso', $user);
        } else {
            return $this->error('Erro ao atualizar usuário', null, 500);
        }
    }
}
