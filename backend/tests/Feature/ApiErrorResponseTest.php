<?php

namespace Tests\Feature;

use App\Exceptions\DomainException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ApiErrorResponseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);

        Route::middleware('api')->group(function () {
            Route::get('/api/teste/erro-interno', fn () => throw new RuntimeException('SQLSTATE[23000]: dado interno secreto'));
            Route::get('/api/teste/erro-de-negocio', fn () => throw new DomainException('O papel admin não pode ser alterado.', 403));
            Route::get('/api/teste/abort', fn () => abort(422, 'Orçamentos vendidos não podem ser aprovados novamente.'));
        });
    }

    public function test_erro_inesperado_nao_expoe_a_mensagem_interna(): void
    {
        $resposta = $this->getJson('/api/teste/erro-interno');

        $resposta->assertStatus(500)->assertJsonPath('success', false);
        $this->assertStringNotContainsString('SQLSTATE', (string) $resposta->json('message'));
        $this->assertStringNotContainsString('secreto', $resposta->getContent());
    }

    public function test_erro_inesperado_continua_registrado_no_log(): void
    {
        Exceptions::fake();

        $this->getJson('/api/teste/erro-interno');

        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_em_debug_local_a_mensagem_interna_aparece(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/teste/erro-interno')
            ->assertStatus(500)
            ->assertJsonPath('message', 'SQLSTATE[23000]: dado interno secreto');
    }

    public function test_erro_de_negocio_mantem_a_mensagem(): void
    {
        $this->getJson('/api/teste/erro-de-negocio')
            ->assertStatus(403)
            ->assertJsonPath('message', 'O papel admin não pode ser alterado.');
    }

    public function test_abort_com_mensagem_mantem_a_mensagem(): void
    {
        $this->getJson('/api/teste/abort')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Orçamentos vendidos não podem ser aprovados novamente.');
    }
}
