<?php
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class AddressesTableSeeder extends Seeder {
    public function run() {
        DB::table('addresses')->insert([
            ['user_id'=>1,'label'=>'Home','address'=>'123 Main Street','city'=>'Mumbai','state'=>'Maharashtra','postal_code'=>'400001','country'=>'India','is_default'=>1,'created_at'=>now(),'updated_at'=>now()],
        ]);
    }
}
