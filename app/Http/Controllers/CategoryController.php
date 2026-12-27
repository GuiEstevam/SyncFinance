<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\User;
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

        // Padrão, próprias e do parceiro
        $categories = Category::availableTo($user)
            // As próprias desativadas continuam na lista, para poderem ser reativadas
            ->where(fn ($query) => $query->where('is_active', true)->orWhere('user_id', $user->id))
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->groupBy('type');

        return Inertia::render('Categories/Index', [
            'categories' => [
                'income' => $categories->get('income', collect())->map(fn ($category) => $this->categoryData($category, $user)),
                'expense' => $categories->get('expense', collect())->map(fn ($category) => $this->categoryData($category, $user)),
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
    public function show(Request $request, Category $category)
    {
        $user = $request->user();
        $this->authorize('view', $category);

        // Debug: verificar se a categoria existe
        if (! $category) {
            abort(404, 'Categoria não encontrada');
        }

        return Inertia::render('Categories/Show', [
            'category' => $this->categoryData($category, $user),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Category $category)
    {
        $user = $request->user();
        $this->authorize('update', $category);

        return Inertia::render('Categories/Edit', [
            'category' => $this->categoryData($category, $user),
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

    /**
     * Dados da categoria para as telas; só quem criou pode alterar
     */
    private function categoryData(Category $category, User $user): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'type' => $category->type,
            'color' => $category->color,
            'icon' => $category->icon,
            'description' => $category->description,
            'is_active' => $category->is_active,
            'is_custom' => ! is_null($category->user_id),
            'can_edit' => $user->can('update', $category),
            'partner_name' => $category->partnerNameFor($user),
        ];
    }
}
