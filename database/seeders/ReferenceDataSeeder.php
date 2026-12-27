<?php

namespace Database\Seeders;

use App\Enums\PowerSource;
use App\Models\Category;
use App\Models\Skill;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $venues = [
            'The Conservative Club' => 'Leighton Buzzard Conservative Club, on the High Street',
            'Pages Park Pavilion' => 'The pavilion in Pages Park',
        ];

        foreach ($venues as $name => $description) {
            Venue::query()->firstOrCreate(['name' => $name], ['description' => $description]);
        }

        $categories = [
            ['Kitchen electricals', PowerSource::Mains, 'Toasters, kettles, blenders, mixers, coffee machines and similar'],
            ['Household electricals', PowerSource::Mains, 'General electricals such as lamps and fans'],
            ['Electronic toys and games', PowerSource::Batteries, 'Electronic toys and games'],
            ['Wooden furniture', PowerSource::None, 'Wooden furniture frames'],
            ['Metal furniture', PowerSource::None, 'Metal furniture frames'],
            ['Upholstery', PowerSource::None, 'Fabric or leather upholstery'],
            ['Textiles and clothing', PowerSource::None, 'Clothing, curtains, bags and other fabric items'],
            ['Audio and video', PowerSource::Mains, 'Amplifiers, speakers, CD, DVD and media players, set-top boxes'],
            ['Desktop PCs', PowerSource::Mains, 'Windows, Mac or Linux desktops'],
            ['Laptops and tablets', PowerSource::Batteries, 'Any make of laptop or tablet'],
            ['Other electronics', PowerSource::Batteries, 'Anything electronic that does not fit elsewhere'],
            ['Other', PowerSource::None, 'Anything that does not fit elsewhere'],
        ];

        foreach ($categories as [$name, $powered, $description]) {
            Category::query()->firstOrCreate(['name' => $name], ['powered' => $powered, 'description' => $description]);
        }

        $skills = [
            'Woodwork', 'Metalwork', 'Upholstery', 'Clothing', 'Textiles',
            'Electricals', 'Mechanical', 'Electronics', 'Windows PCs', 'Macs',
        ];

        foreach ($skills as $name) {
            Skill::query()->firstOrCreate(['name' => $name]);
        }
    }
}
