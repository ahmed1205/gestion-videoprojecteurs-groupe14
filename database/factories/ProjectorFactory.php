<?php

namespace Database\Factories;

use App\Models\Projector;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Projector>
 */
class ProjectorFactory extends Factory
{
    protected $model = Projector::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true) . ' Projector',
            'ip_address' => fake()->localIpv4(),
            'port' => 4352,
            'password' => fake()->optional()->password(),
            'location' => fake()->optional()->words(2, true),
            'manufacturer' => fake()->randomElement(['Epson', 'Sony', 'Panasonic', 'NEC', 'BenQ']),
            'model' => fake()->optional()->bothify('??-####'),
            'last_status' => fake()->optional()->randomElement(['0', '1', '2', '3']),
            'is_active' => fake()->boolean(80),
        ];
    }

    /**
     * Indicate that the projector is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }

    /**
     * Indicate that the projector is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the projector is powered on.
     */
    public function poweredOn(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_status' => '1',
        ]);
    }

    /**
     * Indicate that the projector is powered off.
     */
    public function poweredOff(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_status' => '0',
        ]);
    }
}
