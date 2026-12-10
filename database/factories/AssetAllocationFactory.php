<?php

namespace Database\Factories;

use App\Models\AssetAllocation;
use App\Models\Asset;
use App\Models\Beneficiary;
use App\Models\Campus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetAllocation>
 */
class AssetAllocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->bothify('LEND-####-????'),
            'beneficiary_id' => Beneficiary::factory(),
            'asset_id' => Asset::factory(),
            'campus_id' => Campus::factory(),
            'allocated_at' => today(),
            'due_at' => today()->addYear(),
            'status' => AssetAllocation::STATUS_ACTIVE,
            'purpose' => fake()->sentence(),
        ];
    }
}
