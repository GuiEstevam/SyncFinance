<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\ColorPaletteService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CategoryController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Buscar categorias globais + personalizadas do usuário
        $categories = Category::query()
            ->where(function ($query) use ($user) {
                $query->whereNull('user_id') // Globais
                    ->orWhere('user_id', $user->id); // Personalizadas
            })
            // As próprias desativadas continuam na lista, para poderem ser reativadas
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('user_id', $user->id))
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return Inertia::render('Categories/Index', [
            'categories' => [
                'income' => $categories->get('income', collect())->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'type' => $category->type,
                        'color' => $category->color,
                        'icon' => $category->icon,
                        'description' => $category->description,
                        'is_active' => $category->is_active,
                        'is_custom' => ! is_null($category->user_id),
                    ];
                }),
                'expense' => $categories->get('expense', collect())->map(function ($category) {
                    return [
                        'id' => $category->id,
                        'name' => $category->name,
                        'type' => $category->type,
                        'color' => $category->color,
                        'icon' => $category->icon,
                        'description' => $category->description,
                        'is_active' => $category->is_active,
                        'is_custom' => ! is_null($category->user_id),
                    ];
                }),
            ],
            'canCreate' => true, // Usuário pode criar categorias personalizadas
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request, ColorPaletteService $colors)
    {
        return Inertia::render('Categories/Create', [
            'color' => $colors->nextForCategory($request->user()),
            'form' => [
                'name' => '',
                'type' => 'expense',
                'icon' => 'ion-pricetag-outline',
                'description' => '',
                'errors' => [],
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request, ColorPaletteService $colors)
    {
        $user = $request->user();

        $category = Category::create([
            'name' => $request->name,
            'type' => $request->type,
            'color' => $colors->nextForCategory($user),
            'icon' => $request->icon,
            'description' => $request->description,
            'user_id' => $user->id, // Sempre personalizada
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Categoria criada com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        $this->authorize('view', $category);

        // Debug: verificar se a categoria existe
        if (! $category) {
            abort(404, 'Categoria não encontrada');
        }

        return Inertia::render('Categories/Show', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type,
                'color' => $category->color,
                'icon' => $category->icon,
                'description' => $category->description,
                'is_active' => $category->is_active,
                'is_custom' => ! is_null($category->user_id),
            ],
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category)
    {
        $this->authorize('update', $category);

        return Inertia::render('Categories/Edit', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type,
                'color' => $category->color,
                'icon' => $category->icon,
                'description' => $category->description,
                'is_active' => $category->is_active,
                'is_custom' => ! is_null($category->user_id),
            ],
            'form' => [
                'name' => $category->name,
                'type' => $category->type,
                'icon' => $category->icon,
                'description' => $category->description,
                'errors' => [],
            ],
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $this->authorize('update', $category);

        $category->update($request->validated());

        return redirect()->route('categories.index')
            ->with('success', 'Categoria atualizada com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        $this->authorize('delete', $category);

        // Verificar se há transações usando esta categoria
        if ($category->transactions()->count() > 0) {
            $message = 'Não é possível excluir uma categoria que possui transações.';

            // `http_error` faz a tela tratar como erro, e não como sucesso
            return redirect()->route('categories.index')
                ->withErrors(['http_error' => $message])
                ->with('error', $message);
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Categoria excluída com sucesso!');
    }

    /**
     * Toggle active status of the category.
     */
    public function toggle(Category $category)
    {
        $this->authorize('update', $category);

        $category->update(['is_active' => ! $category->is_active]);

        $status = $category->is_active ? 'ativada' : 'desativada';

        return redirect()->route('categories.index')
            ->with('success', "Categoria {$status} com sucesso!");
    }
}
