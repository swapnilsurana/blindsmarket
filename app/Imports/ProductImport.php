<?php
namespace App\Imports;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Color;
use App\Models\Category;
use App\Models\Material;
use App\Models\Brand;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Row;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class ProductImport implements OnEachRow, WithHeadingRow
{
    public function onRow(Row $row)
    {
		ini_set('max_execution_time', 3000); // 5 minutes

        $row = $row->toArray();

        // Skip invalid rows
        //if (empty($row['fabric_option_code'])) {
          //  return;
        //}

        /**
         * ✅ Handle color & material
         */
        $colorId = null;
        if (!empty($row['colour'])) {
            $color = Color::firstOrCreate(['name' => $row['colour']]);
            $colorId = $color->id;
        }

        $materialId = null;
        if (!empty($row['composition'])) {
            $material = Material::firstOrCreate(['name' => $row['composition']]);
            $materialId = $material->id;
        }
		$categoryId = null;
        if (!empty($row['category'])) {
            $category = Category::firstOrCreate(['name' => $row['category']]);
            $categoryId = $category->id;
        }
		$brandId = null;
        if (!empty($row['brand'])) {
            $brand = Brand::firstOrCreate(['name' => $row['brand']]);
            $brandId = $brand->id;
        }

        /**
         * ✅ Product Info
         * Use `range` as product name
         */
		$name = $row['fabric_option_description'];
		$slug = Str::slug($name . '-' . ($row['fabric_option_description'].'-'.$categoryId.'-'.Str::random(5) ?? Str::random(5)));
			 $imagePaths = [];

		    /**
         * ========== IMAGE DOWNLOADS ==========
         */
        $fields = [
            'primary_image'       => 'https://blindsmarket.co.uk/softshade/',
            'secondary_image'     => 'https://blindsmarket.co.uk/softshade/',
            'secondary_image_2'     => 'https://blindsmarket.co.uk/softshade/',
            'specification_file'  => 'https://blindsmarket.co.uk/softshade/',
        ];

        $savedPaths = [];

        foreach ($fields as $fieldName => $baseUrl) {
            if (!empty($row[$fieldName])) {

                $imageUrl = $baseUrl . ltrim($row[$fieldName]);

                $storedPath = $this->downloadImage($imageUrl);

                $savedPaths[$fieldName] = $storedPath ?? null;
            }
        }
		
			//echo "<pre>";print_r($data);exit;
        $product = Product::updateOrCreate(
            [ 'name' => $row['fabric_option_description'], 'brand_id'=> $brandId, 'category_id' => $categoryId ],
            [
                'name'              => $row['fabric_option_description'],
                'slug'              => $slug,
				'brand_id'			=> $brandId,
                'blind_type_code'   => $row['blind_type_code'] ?? null,
                'range'             => $row['range'] ?? null,
                'color_id'          => $colorId ?? null,
                'material_id'       => $materialId ?? null,
                'fabric_width'      => $row['fabric_width_mm'] ?? null,
                'vertical_repeat'   => $row['vertical_repeat_mm'] ?? null,
                'horizontal_repeat' => $row['horizontal_repeat_mm'] ?? null,
                'stitch_style'      => $row['stitch_style'] ?? null,
                'short_description' => $row['blind_type_description'] ?? null,
                'is_fabric'         => 1,
                'fabric_code'       => $row['fabric_option_code'] ?? null,
                'sku'               => $row['fabric_option_code'] ?? null,
                'category_id'       => $categoryId,
                 'price_group'      => $row['price_group'] ?? null,
				'type' 				=> $row['type'] ?? null,
				'stock'            => $row['stock'] ?? 0,
				      // IMAGES
               'primary_image'      => 'products/'.$row['primary_image'],
               'secondary_image'      => 'products/'.$row['secondary_image'],
               // 'primary_image'      => $savedPaths['primary_image'] ?? null,
               // 'secondary_image'    => $savedPaths['secondary_image'] ?? null,
                'secondary_image_2'    => $savedPaths['secondary_image_2'] ?? null,
               // 'secondary_image_2'    => 'products/'.$row['secondary_image_2'] ?? null,
                'specification_file' => $savedPaths['specification_file'] ?? null,
				'slat_size' => $row['slat_size'] ?? null,
				'cord_ladder' => $row['cord_ladder'] ?? null,
				'headrail_bottom_bar' => $row['headrail_bottom_bar'] ?? null,
				'head_rail_size' => $row['head_rail_size'] ?? null,
				'bottom_rail_size' => $row['bottom_rail_size'] ?? null,
				'minimum_width' => $row['minimum_width'] ?? null,
				'maximum_width' => $row['maximum_width'] ?? null,
				'minimum_drop' => $row['minimum_drop'] ?? null,
				'maximum_drop' => $row['maximum_drop'] ?? null,
				'raise_control' => $row['raise_control'] ?? null,
				'tilt_control' => $row['tilt_control'] ?? null,
				'tilt_option' => $row['tilt_option'] ?? null,
				'child_safety' => $row['child_safety'] ?? null,
				'easy_wipe' => $row['easy_wipe'] ?? null,
				'fire_resistant' => $row['fire_resistant'] ?? null,
				'tilt_and_lift' => $row['tilt_and_lift'] ?? null,
				'recommended_tapes' => $row['recommended_tapes'] ?? null,
				'ladder_size' => $row['ladder_size'] ?? null,
				'valance_shape' => $row['valance_shape'] ?? null,
				'cord_condensed_colour' => $row['cord_condensed_colour'] ?? null,
				'no_of_colours' => $row['no_of_colours'] ?? null,
				'light_filtration' => $row['light_filtration'] ?? null,
				'applications' => $row['applications'] ?? null,
				'fabric_weight' => $row['fabric_weight'] ?? null,
				'fabric_thickness' => $row['fabric_thickness'] ?? null,
				'vertical_width' => $row['vertical_width'] ?? null,
				'roll_width' => $row['roll_width'] ?? null,
				'roller_roll_length' => $row['roller_roll_length'] ?? null,
				'vertical_roll_length' => $row['vertical_roll_length'] ?? null,
				'roll_direction' => $row['roll_direction'] ?? null,
				'fabric_properties' => $row['fabric_properties'] ?? null,
				'minimum_no_of_join_by_drop' => $row['minimum_no_of_join_by_drop'] ?? null,
				'minimum_no_of_join_by_width' => $row['minimum_no_of_join_by_width'] ?? null,
				'maximum_no_of_join_by_drop' => $row['maximum_no_of_join_by_drop'] ?? null,
				'maximum_no_of_join_by_width' => $row['maximum_no_of_join_by_width'] ?? null,
				'available_as' => $row['available_as'] ?? null,
				  'roller_tube' => $row['roller_tube'] ?? null,
				  'roller_tube_size' => $row['roller_tube_size'] ?? null,
				  'allergy_friendy' => $row['allergy_friendy'] ?? null,
				  'uv_resistant' => $row['uv_resistant'] ?? null,
				  'low_voc' => $row['low_voc'] ?? null,
				  'recyclable' => $row['recyclable'] ?? null,
				  'best_for' => $row['best_for'] ?? null,
				   'fabric_width_in_mt'      => $row['fabric_width_in_mt'] ?? null,
				   'sustainibility'      => $row['sustainibility'] ?? null,
				   'light_characterstics'      => $row['light_characterstics'] ?? null,
				   'moist_envoirnment'      => $row['moist_envoirnment'] ?? null,
				   'cleaning_maintence'      => $row['cleaning_maintence'] ?? null,
				   'fabric_handle'      => $row['fabric_handle'] ?? null,
				      

            ]
        );

       
    }

    /**
     * Download image from URL and store locally in storage/app/public/products/
     */
    private function downloadImage($url)
    {
        try {
            $response = Http::get($url);

            if ($response->successful()) {

                $filename = 'products/' . basename(parse_url($url, PHP_URL_PATH));

                Storage::disk('public')->put($filename, $response->body());

                return $filename;
            }
        } catch (\Exception $e) {
            \Log::error("Failed to download image: " . $e->getMessage());
        }

        return null;
    }
}
