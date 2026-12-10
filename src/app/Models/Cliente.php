<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Cliente extends Authenticatable {

    use HasApiTokens;

    protected $table = 'tbl_cliente';
    protected $primaryKey = 'id_cliente';

    //Nesse exemplo o Laravel define as datas de criação e atualização automaticamente, então não é necessário desativar o timestamps.
    public $timestamps = true;

    //Define os nomes das colunas de criação e atualização por padrão do Laravel
    const CREATED_AT = 'data_criacao_cliente';
    const UPDATED_AT = 'data_atualizacao_cliente';
    
    protected $fillable = [
        'nome_cliente',
        'email_cliente',
        'senha_cliente',
        'foto_cliente',
        'status_cliente',
    ];

    // Oculta a senha do cliente
    protected $hidden = [
        'senha_cliente',
    ];

    protected function casts(): array {
        return [
            'senha_cliente' => 'hashed'
        ];
    }

    public function getAuthPasswordName(): string {
        return 'senha_cliente';
    }

    // Informa qual coluna possui a senha do cliente  
    public function getAuthPassword(): string {
        return $this->senha_cliente;
    }


    // Relacionamento um CLIENTE tem MUITOS DEPOIMENTOS
    //$this = classe atual, ou seja, CLIENTE
    //hasMany = tem muitos
    //Depoimento::class = chama a classe Depoimento
    public function ClienteDepoimento(){
        return $this->hasMany(Depoimento::class, 'id_cliente', 'id_cliente');
    }

    // Relacionamento um CLIENTE Tem MUITAS VENDAS
    public function ClienteVenda(){
        return$this->hasMany(Venda::class, 'id_cliente', 'id_cliente');
    }

}