<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BrandsTableSeeder extends Seeder {
    public function run() {
        DB::table('brands')->insert([
            [
                'name' => 'The Fabric Box',
                'slug' => 'the-fabric-box',
                'description' => 'roller & vertical blinds',
                'logo' => 'fa-solid fa-window-maximize',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Alumitex',
                'slug' => 'alumitex',
                'description' => 'aluminium venetians',
                'logo' => 'fa-solid fa-border-all',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Uniview',
                'slug' => 'uniview',
                'description' => 'Contract fabrics',
                'logo' => 'fa-solid fa-th-large',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Cruze Vertical',
                'slug' => 'cruze-vertical',
                'description' => 'Blind Systems',
                'logo' => 'fa-solid fa-sliders',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'The Fabric Box Roman',
                'slug' => 'the-fabric-box-roman',
                'description' => 'roman blinds & curtains',
                'logo' => 'fa-solid fa-window-restore',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Durashade',
                'slug' => 'durashade',
                'description' => 'PVC vertical blinds',
                'logo' => 'fa-solid fa-grip-lines-vertical',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Unicolour',
                'slug' => 'unicolour',
                'description' => 'Contract fabrics',
                'logo' => 'fa-solid fa-table-cells',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Cruze Roller',
                'slug' => 'cruze-roller',
                'description' => 'Blind Systems',
                'logo' => 'fa-solid fa-sliders-h',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'The Fabric Box Softcell',
                'slug' => 'the-fabric-box-softcell',
                'description' => 'cellular blinds',
                'logo' => 'fa-solid fa-layer-group',
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'name' => 'Skye',
                'slug' => 'skye',
                'description' => 'Roof Blinds',
                'logo' => 'fa-solid fa-cloud-sun',
                'created_at' => now(),
                'updated_at' => now()
            ]
        ]);
    }
}
