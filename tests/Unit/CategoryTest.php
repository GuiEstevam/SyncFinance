<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_category(): void
    {
        $category = Category::create([
            'name' => 'Test Category',
            'type' => 'expense',
            'color' => '#FF0000',
            'icon' => 'test-icon',
            'description' => 'Test description',
        ]);

        $this->assertInstanceOf(Category::class, $category);
        $this->assertEquals('Test Category', $category->name);
        $this->assertEquals('expense', $category->type);
        $this->assertEquals('#FF0000', $category->color);
    }

    public function test_category_has_user_relationship(): void
    {
        $user = User::factory()->create();
        $category = Category::create([
            'name' => 'Personal Category',
            'type' => 'income',
            'user_id' => $user->id,
        ]);

        $this->assertInstanceOf(User::class, $category->user);
        $this->assertEquals($user->id, $category->user->id);
    }

    public function test_category_scope_active(): void
    {
        Category::create([
            'name' => 'Active Category',
            'type' => 'expense',
            'is_active' => true,
        ]);

        Category::create([
            'name' => 'Inactive Category',
            'type' => 'expense',
            'is_active' => false,
        ]);

        $activeCategories = Category::active()->get();
        $this->assertCount(1, $activeCategories);
        $this->assertEquals('Active Category', $activeCategories->first()->name);
    }

    public function test_category_scope_by_type(): void
    {
        Category::create([
            'name' => 'Income Category',
            'type' => 'income',
        ]);

        Category::create([
            'name' => 'Expense Category',
            'type' => 'expense',
        ]);

        $incomeCategories = Category::byType('income')->get();
        $expenseCategories = Category::byType('expense')->get();

        $this->assertCount(1, $incomeCategories);
        $this->assertCount(1, $expenseCategories);
        $this->assertEquals('Income Category', $incomeCategories->first()->name);
        $this->assertEquals('Expense Category', $expenseCategories->first()->name);
    }
}
