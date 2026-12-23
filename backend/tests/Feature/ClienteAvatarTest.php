<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClienteAvatarTest extends TestCase
{
    use RefreshDatabase;

    private array $arquivos = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RolesSeeder::class);
        $organizacao = Organization::create(['name' => 'Loja A']);
        $gestor = User::factory()->create(['organization_id' => $organizacao->id]);
        $gestor->syncRoles(['gestor']);
        $this->actingAs($gestor, 'sanctum');
    }

    private function dados(array $extra = []): array
    {
        return [
            'nome' => 'Pessoa', 'tipo' => 'pf',
            'pf' => ['cpf' => '529.982.247-25', 'rg' => '12345678', 'data_nascimento' => '01/01/1990'],
            ...$extra,
        ];
    }

    private function imagem(): UploadedFile
    {
        return $this->arquivos[] = UploadedFile::fake()->createWithContent('foto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
    }

    public function test_cliente_e_cadastrado_com_avatar(): void
    {
        $this->post('/api/clientes', $this->dados(['avatar' => $this->imagem()]), ['Accept' => 'application/json'])->assertCreated();

        $this->assertCount(1, Storage::disk('public')->allFiles('clientes'));
        $this->assertDatabaseHas('clientes_pf', ['cpf' => '52998224725']);
    }

    public function test_cliente_e_editado_com_avatar(): void
    {
        $id = $this->postJson('/api/clientes', $this->dados())->assertCreated()->json('data.id');

        $this->post("/api/clientes/{$id}", ['_method' => 'PUT', 'nome' => 'Pessoa Editada', 'tipo' => 'pf', 'avatar' => $this->imagem()], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('clientes', ['id' => $id, 'nome' => 'Pessoa Editada']);
    }

    public function test_avatar_do_cliente_e_trocado_pela_rota_de_imagem(): void
    {
        $id = $this->postJson('/api/clientes', $this->dados())->assertCreated()->json('data.id');

        $this->post("/api/clientes/{$id}/imagem", ['avatar' => $this->imagem()], ['Accept' => 'application/json'])->assertOk();

        $this->assertCount(1, Storage::disk('public')->allFiles('clientes'));
    }
}
