<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    // retorna os dados do cliente
    public function show(Request $request): JsonResponse{
        $cliente = $request->user();

        // verifica se o cliente vem da classe Cliente
        abort_unless($cliente instanceof Cliente, 403);

        return response()->json([
            'success' => true,
            'data' => $cliente->only([
                'id_cliente',
                'nome_cliente',
                'email_cliente',
                'foto_cliente'
            ])
        ]);
    }

    public function update(Request $request): JsonResponse{
        $cliente = $request->user();

        abort_unless($cliente instanceof Cliente, 403);

        // valida o nome do cliente recebido
        $dados = $request->validate([
            'nome_cliente' => 'sometimes|required|string|max:50',
        ]);

        // atualiza o nome no banco
        $cliente->update($dados);

        // retorna a atualização feita
        return response()->json([
            'success' => true,
            'message' => 'Perfil atualizado.',
            'data' => $cliente->only([
                'id_cliente',
                'nome_cliente',
                'email_cliente'
            ])
        ]);
    }
}
