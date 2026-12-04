<?php

namespace App\Imports;

use App\Models\Category;
use App\Models\OptionType;
use App\Models\OptionValue;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class OptionImport implements ToCollection, WithHeadingRow
{
    protected $category;

    /**
     * Track visibility per option type
     * If ANY value has show_on_product_detail = YES
     */
    protected array $optionTypeVisibility = [];

    public function __construct(Category $category)
    {
        $this->category = $category;
    }

    public function collection(Collection $rows)
    {
        /*
        |--------------------------------------------------------------------------
        | FIRST PASS: determine which option_types should be visible
        |--------------------------------------------------------------------------
        */
        foreach ($rows as $row) {

            $optionName = trim($row['option_name'] ?? '');
            if (!$optionName) continue;

            if (!isset($this->optionTypeVisibility[$optionName])) {
                $this->optionTypeVisibility[$optionName] = false;
            }

            if ($this->truthy($row['show_on_product_detail'] ?? null)) {
                $this->optionTypeVisibility[$optionName] = true;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | SECOND PASS: create/update option_types and option_values
        |--------------------------------------------------------------------------
        */
        foreach ($rows as $row) {

            //-----------------------------
            // READ EXCEL COLUMNS
            //-----------------------------
            $optionName  = trim($row['option_name'] ?? '');
            $optionValue = trim($row['option_values'] ?? '');

            if (!$optionName || !$optionValue) continue;

            $isDefaultText = trim($row['is_default'] ?? '');
            $fabric_code  = trim($row['fabric_code'] ?? '');
            $can_be_updated  = trim($row['can_be_updated'] ?? '');
            $show_on_product_detail  = trim($row['show_on_product_detail'] ?? '');

            //-----------------------------
            // APPLY RULES
            //-----------------------------

            // Rule: Default → is_default = 1
            $isDefault = strtolower($isDefaultText) === 'default' ? 1 : 0;

            //-----------------------------
            // CREATE or UPDATE option_types
            //-----------------------------
            $optionType = OptionType::updateOrCreate(
                [
                    'category_id' => $this->category->id,
                    'name'        => $optionName,
                ],
                [
                    'type'                   => '',
                    'show_on_product_detail' => $this->optionTypeVisibility[$optionName] ? 1 : 0,
                    'show_image'             => 0,
                    'can_be_updated'         => 1,
                ]
            );

            //-----------------------------
            // CREATE or UPDATE option_values
            //-----------------------------
			$truthyValues = ['1', 'y', 'yes', 'on', 'true'];

            $value = OptionValue::updateOrCreate(
                [
                    'option_type_id' => $optionType->id,
                    'value'          => $optionValue,
                ],
                [
                    'is_default'      => $isDefault,
                    'fabric_code'     => $fabric_code,
                    // Rule: Default → show_in_options = 1
                    'show_in_options' => (
										in_array(strtolower((string) $can_be_updated), $truthyValues, true)
										|| in_array(strtolower((string) $show_on_product_detail), $truthyValues, true)
									) ? 1 : 0,
                ]
            );

            //-----------------------------
            // RULE: ONLY ONE DEFAULT PER OPTION TYPE
            //-----------------------------
            if ($isDefault) {
                OptionValue::where('option_type_id', $optionType->id)
                    ->where('id', '!=', $value->id)
                    ->update(['is_default' => 0]);
            }
        }
    }

    /**
     * Convert Excel YES/Y/1/true to boolean
     */
    protected function truthy($v): bool
    {
        if (is_null($v)) return false;

        return in_array(
            strtolower(trim((string) $v)),
            ['1', 'yes', 'true', 'y', 'on'],
            true
        );
    }
}
