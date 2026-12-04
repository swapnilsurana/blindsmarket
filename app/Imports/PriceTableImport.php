<?php


namespace App\Imports;

use App\Models\PriceTable;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Carbon\Carbon;

class PriceTableImport implements ToCollection
{
    protected $categoryId;
    protected $priceGroup;
    protected $systemType;

    public function __construct($categoryId, $priceGroup,$systemType)
    {
        $this->categoryId = $categoryId;
        $this->priceGroup = strtoupper($priceGroup);
        $this->systemType = $systemType;
    }

    public function collection(Collection $rows)
    {
        // Convert sheet to array for easy looping
        $data = $rows->toArray();

        // 1️⃣ Extract width headers (from the 2nd row of data)
        // e.g. [600, 800, 1000, 1200, ...]
		if($this->categoryId !== 49){
			$widths = array_slice($data[1], 2); // Skip "(mm)" and "WIDTH" columns

			// 2️⃣ Loop through all following rows (drop + price cells)
			for ($i = 2; $i < count($data); $i++) {
				$row = $data[$i];
				$drop = $row[1]; // Drop value in first column

				// Skip if drop is empty or invalid
				if (!is_numeric($drop)) {
					continue;
				}

				// Loop through width columns and insert prices
				foreach ($widths as $index => $width) {
					$price = $row[$index + 2] ?? null; // offset by 2 columns

					if (is_numeric($width) && is_numeric($price)) {
						PriceTable::updateOrCreate(
						[
							'category_id' => $this->categoryId,
							'system_type' => $this->systemType,
							'width'       => (int) $width,
							'drop'        => (int) $drop,
							'price_group' => $this->priceGroup,
						],
						[
							
							'price'       => (float) $price,
							'unit'        => 'POUND',
							'is_active'   => 1,
							'updated_at'  => Carbon::now(),
						]
					);

					}
				}
			}
		}else{
			for ($i = 1; $i < count($data); $i++) {

				$row = $data[$i];

				$code  = $row[0] ?? null;   // CODE column
				$price = $row[1] ?? null;   // Price column

				// Skip invalid / empty rows
				if (!is_numeric($price)) {
					continue;
				}

				PriceTable::updateOrCreate(
					[
						'category_id' => $this->categoryId,
						'system_type' => $this->systemType,
						'code'        => (string) $code,
						'price_group' => $this->priceGroup,
					],
					[
						'price'      => (float) $price,
						'is_active'  => 1,
						'unit' =>"POUND",
						'created_at'  => Carbon::now(),
							'updated_at'  => Carbon::now(),
					]
				);
			}
		}
    }
}
