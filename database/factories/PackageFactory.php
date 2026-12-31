<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    public function definition(): array
    {
        $speed = fake()->randomElement([10, 15, 20, 30, 50, 100]);

        return [
            'name' => "Paket {$speed} Mbps ".fake()->unique()->numberBetween(1, 999),
            'speed_mbps' => $speed,
            'price' => $speed * 15000,
            'pppoe_profile' => "profile-{$speed}m",
            'description' => "Layanan internet rumahan hingga {$speed} Mbps.",
            'is_active' => true,
        ];
    }
}
