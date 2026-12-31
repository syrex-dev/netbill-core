<?php

namespace Database\Factories;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake('id_ID')->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'address' => fake('id_ID')->address(),
            'area_id' => Area::factory(),
            'package_id' => Package::factory(),
            'router_id' => null,
            'pppoe_username' => 'pppoe_'.fake()->unique()->numerify('#####'),
            'due_day' => fake()->numberBetween(1, 28),
            'status' => CustomerStatus::Active,
            'installed_at' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'credit_balance' => 0,
            'isolation_exempt' => false,
            'broadcast_opt_out' => false,
            'notes' => null,
        ];
    }
}
