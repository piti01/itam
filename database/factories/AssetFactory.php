<?php

namespace Database\Factories;

use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    protected $model = Asset::class;

    public function definition(): array
    {
        $manufacturers = ['Lenovo', 'Dell', 'HP', 'Apple', 'Fujitsu', 'Brother', 'Cisco', 'Logitech'];
        $types = ['Notebook', 'Monitor', 'Drucker', 'Dockingstation', 'Smartphone', 'Switch', 'Tastatur', 'Headset'];

        $type = fake()->randomElement($types);
        $manufacturer = fake()->randomElement($manufacturers);

        return [
            'public_id' => (string) Str::uuid(),
            'name' => $type.' '.$manufacturer.' '.strtoupper(fake()->bothify('??-###')),
            'manufacturer' => $manufacturer,
            'model' => strtoupper(fake()->bothify('?##?')),
            'serial_number' => strtoupper(fake()->bothify('SN-########')),
            'status' => fake()->randomElement(['in_use', 'in_use', 'in_stock', 'repair', 'retired']),
            'assigned_to' => fake()->boolean(60) ? fake()->name() : null,
            'purchase_date' => fake()->dateTimeBetween('-4 years', '-2 months')->format('Y-m-d'),
            // warranty_until wird aus der Garantieform abgeleitet (Model-Event),
            // daher hier nicht gesetzt.
            'purchase_price' => fake()->randomFloat(2, 80, 2500),
            'notes' => fake()->boolean(30) ? fake()->sentence() : null,
        ];
    }
}
