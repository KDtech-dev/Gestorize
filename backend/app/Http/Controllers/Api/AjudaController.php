<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Exceptions\DomainException;
use App\Services\ResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AjudaController extends Controller
{
    public function contato(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'mensagem' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $destinatario = config('mail.suporte');
        $semEnvioReal = app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true);
        if (blank($destinatario) || $semEnvioReal) {
            throw new DomainException('O canal de ajuda está indisponível no momento. Fale com o responsável pelo sistema.', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $usuario = $request->user();
        $nome = $usuario->nome ?? $usuario->name ?? 'Usuário Gestorize';
        $email = $usuario->email;

        try {
            Mail::raw(
                "Report de ajuda Gestorize\n\nNome: {$nome}\nE-mail: {$email}\n\nMensagem:\n{$dados['mensagem']}",
                function ($mail) use ($destinatario, $nome, $email) {
                    $mail->to($destinatario)
                        ->replyTo($email, $nome)
                        ->subject('Report de ajuda Gestorize');
                },
            );
        } catch (TransportExceptionInterface $erro) {
            report($erro);
            throw new DomainException('Não foi possível enviar sua mensagem agora. Tente novamente em alguns minutos.', Response::HTTP_BAD_GATEWAY);
        }

        return ResponseService::success([], 'Sua mensagem foi enviada ao suporte.');
    }
}
