<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use App\Http\Requests\ProdutoCriaRequest;
use App\Http\Requests\ProdutoEditaRequest;
use App\Http\Resources\ProdutoResource;
use App\Services\R2StorageService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

final class ProdutoController extends ApiController
{
    public function __construct(private readonly R2StorageService $storageService)
    {
    }

    /**
     * Retorna todos os produtos
     * @unauthenticated
     */
    public function lista(): JsonResponse
    {
        try {
            $produto = ProdutoResource::collection(Produto::all());
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao buscar produtos.', null, 500);
        }

        return $this->success(null, $produto);
    }

    /**
     * Retorna um produto pelo ID
     * @unauthenticated
     */
    public function listaId(int $id): JsonResponse
    {
        try {
            $produto = new ProdutoResource(Produto::findOrFail($id));
        } catch (ModelNotFoundException) {
            return $this->notFound('Produto não encontrado');
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao buscar produto.', null, 500);
        }

        return $this->success(null, $produto);
    }

    /**
     * Cria um novo produto
     */
    public function cria(ProdutoCriaRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            if ($request->hasFile('imagem')) {
                $restaurante = 'dev';
                $data['imagem'] = $this->storageService->upload(
                    $request->file('imagem'),
                    Str::uuid()->toString(),
                    $restaurante.'/produtos',
                    'public'
                );
            }

            $produto = Produto::create($data);
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao criar produto.', null, 500);
        }

        return $this->success(null, $produto);
    }

    /**
     * Edita um produto
     */
    public function edita(ProdutoEditaRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();

        try {
            $produto = Produto::findOrFail($id);
        } catch (ModelNotFoundException) {
            return $this->notFound('Produto não encontrado');
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao editar produto.', null, 500);
        }

        try {
            if ($request->hasFile('imagem')) {
                $path = $produto->getOriginal('imagem');
                $basePath = is_string($path) && $path !== '' && dirname($path) !== '.'
                    ? dirname($path)
                    : 'dev/produtos';

                $this->storageService->delete(is_string($path) ? $path : null);

                $data['imagem'] = $this->storageService->upload(
                    $request->file('imagem'),
                    Str::uuid()->toString(),
                    $basePath,
                    'public'
                );
            }

            $produto->fill($data);

            if ($produto->isDirty()) {
                $produto->save();
            }
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao editar produto.', null, 500);
        }

        return $this->success(null, $produto);
    }

    /**
     * Deleta um produto
     */
    public function deleta(int $id): JsonResponse
    {
        try {
            $produto = Produto::findOrFail($id);
        } catch (ModelNotFoundException) {
            return $this->notFound('Produto não encontrado');
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao deletar produto.', null, 500);
        }

        try {
            $path = $produto->getOriginal('imagem');

            $this->storageService->delete(is_string($path) ? $path : null);
            $produto->delete();
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao deletar produto.', null, 500);
        }

        return $this->success('Produto deletado com sucesso', null);
    }
}
