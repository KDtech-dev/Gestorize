<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CriaCenario;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use CriaCenario, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->criarCenario();
    }

    private array $arquivos = [];

    private function imagem(): UploadedFile
    {
        return $this->arquivos[] = UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    }

    public static function cadastros(): array
    {
        return [['clientes', 'dadosPf'], ['fornecedores', 'dadosFornecedor']];
    }

    #[DataProvider('cadastros')]
    public function test_trocar_e_remover_o_avatar_apaga_o_arquivo_anterior(string $rota, string $dados): void
    {
        $id = $this->postJson("/api/{$rota}", $this->{$dados}())->assertCreated()->json('data.id');
        $this->post("/api/{$rota}/{$id}/imagem", ['avatar' => $this->imagem()], ['Accept' => 'application/json'])->assertOk();
        $this->assertCount(1, $inicial = Storage::disk('public')->allFiles($rota));

        $this->post("/api/{$rota}/{$id}/imagem", ['avatar' => $this->imagem()], ['Accept' => 'application/json'])->assertOk();
        $this->assertCount(1, $trocado = Storage::disk('public')->allFiles($rota));
        $this->assertNotSame($inicial, $trocado);

        $this->deleteJson("/api/{$rota}/{$id}/imagem")->assertOk()->assertJsonPath('data.avatar_url', null);
        $this->assertCount(0, Storage::disk('public')->allFiles($rota));
    }

    public function test_cliente_pode_ser_criado_ja_com_avatar(): void
    {
        $this->post('/api/clientes', [...$this->dadosPf(), 'avatar' => $this->imagem()], ['Accept' => 'application/json'])->assertCreated();

        $this->assertCount(1, Storage::disk('public')->allFiles('clientes'));
    }
}
