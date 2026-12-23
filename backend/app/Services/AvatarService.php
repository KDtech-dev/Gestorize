<?php

namespace App\Services;

use App\Facades\Upload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AvatarService
{
    public function salvar(Model $registro, UploadedFile $arquivo, string $pasta): Model
    {
        $caminho = Upload::make()
            ->file($arquivo)
            ->directory("{$pasta}/{$registro->getKey()}")
            ->disk('public')
            ->save();

        return $this->trocar($registro, $caminho);
    }

    public function remover(Model $registro): Model
    {
        return $this->trocar($registro, null);
    }

    private function trocar(Model $registro, ?string $caminho): Model
    {
        $anterior = $registro->avatar;
        $registro->avatar = $caminho;
        $registro->save();

        if ($anterior && $anterior !== $caminho) {
            Storage::disk('public')->delete($anterior);
        }

        return $registro->refresh();
    }
}
