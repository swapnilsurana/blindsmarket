<?php
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class CouponsTableSeeder extends Seeder {
    public function run() {
        DB::table('coupons')->insert([
            ['code'=>'WELCOME100','type'=>'fixed','value'=>100,'usage_limit'=>100,'starts_at'=>now(),'ends_at'=>now()->addMonths(3),'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]
        ]);
    }
}
