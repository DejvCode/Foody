<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Burgers
            ['name' => 'Classic Burger',      'description' => 'Beef patty, lettuce, tomato, cheese',  'price' => 8.99,  'category' => 'Burgers',  'available' => true],
            ['name' => 'BBQ Bacon Burger',    'description' => 'Smoky BBQ sauce, crispy bacon',        'price' => 10.99, 'category' => 'Burgers',  'available' => true],
            ['name' => 'Veggie Burger',       'description' => 'Plant based patty, fresh veggies',     'price' => 8.49,  'category' => 'Burgers',  'available' => true],
            // Pizzas
            ['name' => 'Margherita',          'description' => 'Tomato sauce, mozzarella, basil',      'price' => 9.99,  'category' => 'Pizza',    'available' => true],
            ['name' => 'Pepperoni',           'description' => 'Tomato sauce, mozzarella, pepperoni',  'price' => 11.49, 'category' => 'Pizza',    'available' => true],
            // Drinks
            ['name' => 'Coca Cola',           'description' => '330ml can',                            'price' => 2.49,  'category' => 'Drinks',   'available' => true],
            ['name' => 'Lemonade',            'description' => 'Fresh squeezed, 400ml',                'price' => 3.49,  'category' => 'Drinks',   'available' => true],
            ['name' => 'Beer (Draft)',         'description' => '500ml draft beer',                     'price' => 4.99,  'category' => 'Drinks',   'available' => true],
            // Sides
            ['name' => 'French Fries',        'description' => 'Crispy golden fries',                  'price' => 3.49,  'category' => 'Sides',    'available' => true],
            ['name' => 'Onion Rings',         'description' => 'Battered and fried',                   'price' => 3.99,  'category' => 'Sides',    'available' => true],
        ];

        foreach ($items as $item) {
            DB::table('menu_items')->insert([
                ...$item,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}