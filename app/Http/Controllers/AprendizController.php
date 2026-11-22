<?php

namespace App\Http\Controllers;

use App\Models\Aprendiz;
use App\Http\Requests\StoreUpdateAprendizRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AprendizController extends Controller
{
    /**
     * Listar aprendices con búsqueda y paginación.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Aprendiz::class);

        $buscar = $request->query('buscar');

        $aprendices = Aprendiz::query()
            ->when($buscar, function ($query, $buscar) {
                $query->where(function ($consulta) use ($buscar) {
                    $consulta->where('nombre', 'like', "%{$buscar}%")
                        ->orWhere('documento', 'like', "%{$buscar}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view(
            'aprendices.index',
            compact('aprendices', 'buscar')
        );
    }

    /**
     * Mostrar formulario de creación.
     */
    public function create()
    {
        Gate::authorize('create', Aprendiz::class);

        $aprendiz = new Aprendiz();

        return view('aprendices.create', compact('aprendiz'));
    }

    /**
     * Guardar un nuevo aprendiz.
     */
    public function store(StoreUpdateAprendizRequest $request)
    {
        Gate::authorize('create', Aprendiz::class);

        Aprendiz::create($request->validated());

        return redirect()
            ->route('aprendices.index')
            ->with('ok', 'Aprendiz registrado correctamente.');
    }

    /**
     * Mostrar detalle de un aprendiz.
     * La vista de detalle todavía no está implementada.
     */
    public function show(Aprendiz $aprendiz)
    {
        Gate::authorize('view', $aprendiz);

        abort(404);
    }

    /**
     * Mostrar formulario de edición.
     */
    public function edit(Aprendiz $aprendiz)
    {
        Gate::authorize('update', $aprendiz);

        return view('aprendices.edit', compact('aprendiz'));
    }

    /**
     * Actualizar un aprendiz.
     */
    public function update(
        StoreUpdateAprendizRequest $request,
        Aprendiz $aprendiz
    ) {
        Gate::authorize('update', $aprendiz);

        $aprendiz->update($request->validated());

        return redirect()
            ->route('aprendices.index')
            ->with('ok', 'Aprendiz actualizado correctamente.');
    }

    /**
     * Eliminar un aprendiz.
     */
    public function destroy(Aprendiz $aprendiz)
    {
        Gate::authorize('delete', $aprendiz);

        $aprendiz->delete();

        return redirect()
            ->route('aprendices.index')
            ->with('ok', 'Aprendiz eliminado correctamente.');
    }
}
