<?php
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class OffersTableSeeder extends Seeder {
    public function run() {
        DB::table('offers')->insert([
            ['title'=>'Summer Sale 10%','description'=>'10% off','type'=>'percentage','value'=>10,'starts_at'=>now(),'ends_at'=>now()->addDays(30),'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]
        ]);
    }
}
