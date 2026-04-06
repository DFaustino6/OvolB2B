<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['name' => 'Portugal',        'iso_code' => 'PT'],
            ['name' => 'Espanha',          'iso_code' => 'ES'],
            ['name' => 'França',           'iso_code' => 'FR'],
            ['name' => 'Alemanha',         'iso_code' => 'DE'],
            ['name' => 'Reino Unido',      'iso_code' => 'GB'],
            ['name' => 'Estados Unidos',   'iso_code' => 'US'],
            ['name' => 'Brasil',           'iso_code' => 'BR'],
            ['name' => 'Itália',           'iso_code' => 'IT'],
            ['name' => 'Países Baixos',    'iso_code' => 'NL'],
            ['name' => 'Bélgica',          'iso_code' => 'BE'],
        ];

        foreach ($countries as $country) {
            Country::create($country);
        }
    }
}
