<?php
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class SlidersTableSeeder extends Seeder {
    public function run() {
        DB::table('sliders')->insert([
            ['title'=>'Big Sale','subtitle'=>'Up to 50% off','image'=>'/images/slider1.jpg','link'=>'/collections/sale','position'=>1,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()],
        ]);
    }
}
