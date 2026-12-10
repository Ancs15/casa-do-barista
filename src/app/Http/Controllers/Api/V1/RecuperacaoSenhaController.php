<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;

class RecuperacaoSenhaController extends Controller
{
    
    private function hashCodigo(int $id, string $codigo): string {
        return hash_hmac('sha256', $id . '|' . $codigo, config('app.key'));
    }

    public function solicitar(Request $request): JsonResponse {
        $dados = $request->validate(['email' => 'required|email']);

        $envio = DB::transaction(function() use ($dados) {
            $cliente = Cliente::where('email_cliente', $dados['email'])
                ->where('status_cliente', 'ATIVO')
                ->lockForUpdate()->first();
            if(!$cliente) return null;

            $codigo = sprintf('$04d', random_int(0, 9999));
            DB::table('password_reset_codes')->updateOrInsert(
                ['id_cliente' => $cliente->id_cliente],
                [
                    'codigo_hash' => $this->hashCodigo(
                        $cliente->id_cliente, $codigo
                    ),
                    'tentativas' => 0,
                    'expira_em' => now()->addMinutes(5),
                    'validado_em' => null,
                    'reset_token_hash' => null,
                    'reset_expira_em' => null,
                    'consumido_em' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            return [$cliente->email_cliente, $codigo];
        });

        if($envio) {
            try {
                Mail::raw(
                    "Seu código é {$envio[1]}. Válido por 5 minutos.",
                    fn ($m) => $m->to($envio[0])
                        ->subject('Casa do Barista - Recuperação de senha')
                );
            } catch(\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'success' => true,
            'message' =>
                'Se cadastrado, enviaremos um código de recuperação.'
        ], 200);
    }

    public function validar(Request $request): JsonResponse {
        $dados = $request->validate([
            'email' => 'required|email',
            'codigo' => 'required|digits:4',
        ]);

        $token = DB::transaction(function() use($dados) {
            $cliente = Cliente::where('email_cliente', $dados['email'])
                ->where('status_cliente', 'ATIVO')
                ->lockForUpdate()->first();
        
            if(!$cliente) return null;

            $q = DB::table('password_reset_codes')
                ->where('id_cliente', $cliente->id_cliente);
            $r = $q->lockForUpdate()->first();
            if(!$r || $r->consumido_em || $r->validado_em || $r->tentativas>= 5 ||
            Carbon::parse($r->expira_em)->isPast()) {
                return null;
            }

            $hash = $this->hashCodigo($cliente->id_cliente, (string) $dados['codigo']);
            if(!hash_equals($r->codigo_hash, $hash)) {
                $q->increment('tentativas', 1, ['updated_at' => now()]);
                return null;
            }

            $token = bin2hex(random_bytes(32));
            $q->update([
                'validado_em' => now(),
                'reset_token_hash' => hash('sha256', $token),
                'reset_expira_em' => now()->addMinutes(10),
                'updated_at' => now(),
            ]);

            return $token;
        });

        if(!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Código inválido ou expirado.'
            ], 422);
        };

        return response()->json([
            'success' => true,
            'message' => 'Código validado com sucesso.',
            'data' => ['reset_token' => $token]
        ], 200);
    }

    public function redefinir(Request $request): JsonResponse {
        $dados = $request->validate([
            'reset_token' => 'required|string|size:64',
            'nova_senha' => 'required|string|min:8|confirmed',
        ]);
        $hash = hash('sha256', $dados['reset_token']);
        $id = DB::table('password_reset_tokens')
            ->where('reset_token_hash', $hash)
            ->value('id_cliente');

        $ok = $id && DB::transaction(function() use($id, $hash, $dados) {
            $cliente = Cliente::whereKey($id)
                ->where('status_cliente', 'ATIVO')
                ->lockForUpdate()->first();
            if(!cliente) return false;

            $q = DB::table('password_reset_codes')
                ->where('id_cliente', $id);
            $r = $q->lockForUpdate()->first();
            if(!$r || !$r->reset_token_hash ||
               !hash_equals($r->reset_token_hash, $hash) ||
               !$r->validado_em || $r->consumido_em ||
               !$r->reset_expira_em ||
               Carbon::parse($r->reset_expira_em)->isPast())
            {
               return false;
            };

            $cliente->senha_cliente = Hash::make($dados['nova_senha']);
            $cliente->save();
            $q->update([
                'consumido_em' => now(),
                'reset_token_hash' => null,
                'updated_at' => now(),
            ]);
            $cliente->tokens()->delete();
            return true;
        });

        if(!$ok) {
            return response()->json([
                'success' => false,
                'message' => 'Autorização inválida ou expirada.'
            ], 422);
        };

        return response()->json([
            'success' => true,
            'message' => 'Senha redefinida com sucesso.'
        ], 200);
    }

}
