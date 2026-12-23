<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Middleware\ValidatePostSize;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class PilhaGlobalTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);
        $this->criarCenario();
    }

    public function test_pilha_padrao_esta_ativa(): void
    {
        foreach ([TrustProxies::class, HandleCors::class, PreventRequestsDuringMaintenance::class, ValidatePostSize::class, TrimStrings::class, ConvertEmptyStringsToNull::class] as $middleware) {
            $this->assertTrue(app(\Illuminate\Contracts\Http\Kernel::class)->hasMiddleware($middleware), $middleware);
        }
    }

    public function test_modo_de_manutencao_interrompe_a_api(): void
    {
        $this->getJson('/api/me')->assertOk();
        $this->app->maintenanceMode()->activate(['status' => 503]);

        try {
            $this->getJson('/api/me')->assertServiceUnavailable();
            $this->vender($this->produto())->assertServiceUnavailable();
        } finally {
            $this->app->maintenanceMode()->deactivate();
        }

        $this->getJson('/api/me')->assertOk();
    }

    public function test_espacos_sao_removidos_menos_nas_senhas(): void
    {
        $dados = $this->dadosFuncionario(['name' => '  Ana  ', 'role' => 'gestor', 'password' => ' com espaco ', 'password_confirmation' => ' com espaco ']);
        $id = $this->postJson('/api/funcionarios', $dados)->assertCreated()->assertJsonPath('data.nome', 'Ana')->json('data.id');
        $vendaId = $this->vender($this->produto())->assertCreated()->json('data.id');
        $autorizador = \App\Models\Funcionario::findOrFail($id);

        $this->postJson("/api/vendas/{$vendaId}/estornar", ['codigo_autorizador' => $autorizador->codigo_cracha, 'senha_autorizador' => ' com espaco '])->assertOk();
        $this->token($autorizador->user, ' com espaco ');
    }
}
