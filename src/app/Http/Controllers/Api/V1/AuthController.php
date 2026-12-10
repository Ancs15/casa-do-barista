<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
// O JsonResponse traz uma resposta em formato JSON
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
// O Hash criptografa a senha do cliente
use Illuminate\Support\Facades\Hash;
// O PersonalAcessToken cria o token de acesso do usuário
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse {
        // valida os dados recebidos
        $dados = $request->validate([
            'email' => 'required|email',
            'senha' => 'required|string',
            'device_name' => 'nullable|string|max:80',
        ]);

        // Consulta o cliente no banco via email
        $cliente = Cliente::where('email_cliente', $dados['email'])->first();

        // abaixo verifica se o cliente existe, se o status é ativo, se a senha está criptografada e se bate com o banco
        $hash = (string) ($cliente?->senha_cliente ?? '');

        if(!$cliente || $cliente->status_cliente !== 'ATIVO'
           || password_get_info($hash)['algoName'] === 'unknouwn'
           || !Hash::check($dados['senha'], $hash)) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciais inválidas!'
            ], 401);
        }

        //cria o token de acesso do cliente
        $token = $cliente->createToken($dados['device_name' ?? 'app-casa-barista'])->plainTextToken;
        
        // retorna o token de acesso junto dos dados do cliente
        return response()->json([
            'success' => true,
            'message' => 'Login realizado com sucesso.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'cliente' => [
                    'id_cliente' => $cliente->id_cliente,
                    'nome_cliente' => $cliente->nome_cliente,
                    'email_cliente' => $cliente->email_cliente,
                ],
            ],
        ], 200);

    }

    //retorna os dados do cliente logado
    public function me(Request $request): JsonResponse {

        // captura o cliente logado
        $cliente = $request->user();
        if(!$cliente instanceof Cliente) {
            return response()->json([
                'success' => false,
                'message' => 'Cliente não encontrado - Acesso negado.'
            ], 404);
        }

        // retorna os dados do cliente
        return response()->json([
            'success' => true,
            'data' => $cliente->only([
                'id_cliente',
                'nome_cliente',
                'email_cliente',
                'foto_cliente',
                'status_cliente',
            ])
        ]);
    }

    // Logout do cliente
    public function logout(Request $request): JsonResponse {
        $cliente = $request->user();
        
        // captura o token de acesso do cliente
        $token = $cliente instanceof Cliente ? $cliente->currentAccessToken() : null;

        // verifica se esse token é valido
        if (!$token instanceof PersonalAccessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token inválido.'
            ], 401);
        }

        // deleta o token de acesso
        $token->delete();

        // retorna uma resposta de logout
        return response()->json([
            'success' => true,
            'message' => 'Logout realizado com sucesso.'
        ]);
    }
}
