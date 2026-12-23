<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private function tentarLogin(string $email, array $headers = [])
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => 'senha-errada'], $headers);
    }

    public function test_sexta_tentativa_com_o_mesmo_email_e_bloqueada(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->tentarLogin('alvo@example.com')->assertStatus(422);
        }

        $this->tentarLogin('alvo@example.com')
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['message']);
    }

    public function test_bloqueio_de_um_email_nao_bloqueia_outro_email(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->tentarLogin('alvo@example.com');
        }

        $this->tentarLogin('outro@example.com')->assertStatus(422);
    }

    public function test_mesmo_ip_e_bloqueado_apos_vinte_tentativas_em_emails_diferentes(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->tentarLogin("usuario{$i}@example.com")->assertStatus(422);
        }

        $this->tentarLogin('usuario21@example.com')->assertStatus(429);
    }

    public function test_ip_do_cliente_informado_pelo_proxy_local_e_respeitado(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->tentarLogin('alvo@example.com', ['X-Forwarded-For' => '203.0.113.10'])->assertStatus(422);
        }

        $this->tentarLogin('alvo@example.com', ['X-Forwarded-For' => '203.0.113.20'])->assertStatus(422);
        $this->tentarLogin('alvo@example.com', ['X-Forwarded-For' => '203.0.113.10'])->assertStatus(429);
    }

    public function test_x_forwarded_for_de_origem_nao_confiavel_e_ignorado(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7']);

        for ($i = 1; $i <= 5; $i++) {
            $this->tentarLogin('alvo@example.com', ['X-Forwarded-For' => "203.0.113.{$i}"])->assertStatus(422);
        }

        $this->tentarLogin('alvo@example.com', ['X-Forwarded-For' => '203.0.113.99'])->assertStatus(429);
    }
}
