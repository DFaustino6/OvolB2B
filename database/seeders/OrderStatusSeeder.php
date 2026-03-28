<?php

namespace Database\Seeders;

use App\Models\OrderStatus;
use Illuminate\Database\Seeder;

class OrderStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['status' => 'draft',      'label' => 'Rascunho'],
            ['status' => 'submitted',  'label' => 'Submetida'],
            ['status' => 'approved',   'label' => 'Aprovada'],
            ['status' => 'preparing',  'label' => 'Em Preparação'],
            ['status' => 'shipped',    'label' => 'Expedida'],
            ['status' => 'cancelled',  'label' => 'Cancelada'],
        ];

        foreach ($statuses as $status) {
            OrderStatus::create($status);
        }
    }
}
