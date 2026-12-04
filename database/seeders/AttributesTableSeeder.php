<?php
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class AttributesTableSeeder extends Seeder {
    public function run() {
        $attrId = DB::table('attributes')->insertGetId(['name'=>'Color','slug'=>'color','created_at'=>now(),'updated_at'=>now()]);
        $valId = DB::table('attribute_values')->insertGetId(['attribute_id'=>$attrId,'value'=>'Off White','created_at'=>now(),'updated_at'=>now()]);
        DB::table('product_attribute_value')->insert(['product_id'=>1,'attribute_value_id'=>$valId]);
    }
}
