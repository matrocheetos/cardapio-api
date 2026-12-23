<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Http\Requests\CategoriaCriaRequest;
use App\Http\Requests\CategoriaEditaRequest;
use App\Http\Resources\CategoriaResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;

final class CategoriaController extends ApiController
{
    /**
     * Retorna todas as categorias
     * @unauthenticated
     */
    public function lista(): JsonResponse
    {
        try {
            $categoria = CategoriaResource::collection(Categoria::all());
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao buscar categorias.', null, 500);
        }

        return $this->success(null, $categoria);
    }

    /**
     * Retorna uma categoria pelo ID
     * @unauthenticated
     */
    public function listaId(int $id): JsonResponse
    {
        try {
            $categoria = new CategoriaResource(Categoria::findOrFail($id));
        } catch (ModelNotFoundException) {
            return $this->notFound('Categoria não encontrada');
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao buscar categoria.', null, 500);
        }

        return $this->success(null, $categoria);
    }

    /**
     * Cria uma nova categoria
     */
    public function cria(CategoriaCriaRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $categoria = Categoria::create($data);
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao criar categoria.', null, 500);
        }

        return $this->success(null, $categoria);
    }

    /**
     * Edita uma categoria
     */
    public function edita(CategoriaEditaRequest $request, int $id): JsonResponse
    {
        $data = $request->validated();

        try {
            $categoria = Categoria::findOrFail($id);
        } catch (ModelNotFoundException) {
            return $this->notFound('Categoria não encontrada');
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao editar categoria.', null, 500);
        }

        $categoria->fill($data);

        if ($categoria->isDirty()) {
            $categoria->save();
        }

        return $this->success(null, $categoria);
    }

    /**
     * Deleta uma categoria
     */
    public function deleta(int $id): JsonResponse
    {
        try {
            $categoria = Categoria::findOrFail($id);
        } catch (ModelNotFoundException) {
            return $this->notFound('Categoria não encontrada');
        } catch (\Exception $e) {
            report($e);

            return $this->error('Erro ao deletar categoria.', null, 500);
        }

        $categoria->delete();

        return $this->success('Categoria deletada com sucesso', null);
    }
}
