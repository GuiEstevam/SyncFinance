<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Category>
 */
class CategoryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Category::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $types = ['income', 'expense'];
        $colors = ['#FF5733', '#33FF57', '#3357FF', '#FF33F5', '#F5FF33'];
        $icons = ['ion-cash-outline', 'ion-cart-outline', 'ion-home-outline', 'ion-car-outline', 'ion-book-outline'];

        return [
            'name' => $this->faker->words(2, true),
            'type' => $this->faker->randomElement($types),
            'color' => $this->faker->randomElement($colors),
            'icon' => $this->faker->randomElement($icons),
            'description' => $this->faker->sentence(),
            'is_active' => true,
            'user_id' => User::factory(),
        ];
    }

    /**
     * Indicate that the category is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the category is a default category.
     */
    public function default(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }

    /**
     * Indicate that the category is an income category.
     */
    public function income(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'income',
        ]);
    }

    /**
     * Indicate that the category is an expense category.
     */
    public function expense(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'expense',
        ]);
    }
}
