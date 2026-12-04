<?php
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class TestimonialsTableSeeder extends Seeder {
    public function run() {
        DB::table('testimonials')->insert([
            ['name'=>'Happy Customer','message'=>'Great blinds and fast delivery','designation'=>'Homeowner','approved'=>1,'created_at'=>now(),'updated_at'=>now()],
        ]);
    }
}
