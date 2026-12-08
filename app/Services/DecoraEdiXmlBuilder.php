<?php

namespace App\Services;

use App\Models\OptionType;
use App\Models\OptionValue;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DecoraEdiXmlBuilder
{
    /**
     * Valid MeasureName_ values per Decora BlindTypeCode_ from "Measure Names - Default Blindtypes.xlsx".
     *
     * @var array<string, array<int, string>>
     */
    private const BLIND_TYPE_MEASURES = [
        'BR' => ['Recess', 'Blind Size', 'Fabric'],
        'CDFW35' => ['Recess', 'Blind Size'],
        'CDFW50' => ['Recess', 'Blind Size'],
        'CDFWC50' => ['Recess', 'Blind Size'],
        'CDFWT35' => ['Recess', 'Blind Size'],
        'CDFWT50' => ['Recess', 'Blind Size'],
        'CDFWTC50' => ['Recess', 'Blind Size'],
        'CDW35' => ['Recess', 'Blind Size'],
        'CDW50' => ['Recess', 'Blind Size'],
        'CDWT35' => ['Recess', 'Blind Size'],
        'CDWT50' => ['Recess', 'Blind Size'],
        'CFR' => ['Recess', 'Blind Size'],
        'CFS' => ['Recess', 'Blind Size'],
        'CFTFAL' => ['Glass', 'Glass (Hidden Seal)'],
        'CFTFSW' => ['Glass', 'Glass (Hidden Seal)'],
        'CURSIM24' => ['Recess', 'Blind Size', 'Pole to Hem', 'Hem to Hem'],
        'CURSIMTO24' => ['Recess', 'Blind Size'],
        'CURTIEBACK' => ['Blind Size'],
        'CUSHION' => ['Blind Size'],
        'CZ127' => ['Recess', 'Blind Size'],
        'CZ89' => ['Recess', 'Blind Size'],
        'CZD89' => ['Recess', 'Blind Size'],
        'CZHR127' => ['Recess', 'Blind Size'],
        'CZHR89' => ['Recess', 'Blind Size'],
        'CZSO127' => ['Recess', 'Blind Size', 'Slat Size'],
        'CZSO89' => ['Recess', 'Blind Size', 'Slat Size'],
        'D89' => ['Recess', 'Blind Size'],
        'DR' => ['Recess', 'Blind Size', 'Fabric'],
        'DSO89' => ['Recess', 'Blind Size', 'Slat Size'],
        'ECZ89' => ['Recess', 'Blind Size'],
        'ECZSO89' => ['Recess', 'Blind Size', 'Slat Size'],
        'EV89' => ['Recess', 'Blind Size'],
        'EVHR89' => ['Recess', 'Blind Size'],
        'EVM89' => ['Recess', 'Blind Size'],
        'EVSO89' => ['Recess', 'Blind Size', 'Slat Size'],
        'FBCL' => ['Recess', 'Blind Size', 'Glass', 'Universal Frame', 'Glass (Hidden Seal)'],
        'FFSS' => ['Recess', 'Blind Size'],
        'FRS' => ['Recess', 'Blind Size'],
        'H12-26' => ['Recess', 'Blind Size'],
        'L127' => ['Recess', 'Blind Size'],
        'L89' => ['Recess', 'Blind Size'],
        'LHR127' => ['Recess', 'Blind Size'],
        'LHR89' => ['Recess', 'Blind Size'],
        'LSO127' => ['Recess', 'Blind Size', 'Slat Size'],
        'LSO89' => ['Recess', 'Blind Size', 'Slat Size'],
        'NVCURSIM' => ['Recess', 'Blind Size', 'Pole to Hem', 'Hem to Hem'],
        'NVROMSML' => ['Recess', 'Blind Size'],
        'NVROMSMT' => ['Recess', 'Blind Size'],
        'PA16' => ['Recess', 'Blind Size'],
        'PB' => ['Recess', 'Blind Size', 'Fabric'],
        'PFR' => ['Glass'],
        'PFS' => ['Glass'],
        'PFSS' => ['Glass'],
        'PFSSR' => ['Glass', 'Universal Frame'],
        'PFSW25' => ['Blind Size', 'Glass'],
        'PFV25' => ['Blind Size', 'Glass'],
        'R' => ['Recess', 'Blind Size', 'Fabric'],
        'ROMSML' => ['Recess', 'Blind Size'],
        'ROMSMT' => ['Recess', 'Blind Size'],
        'S50' => ['Recess', 'Blind Size'],
        'SC' => ['Recess', 'Blind Size', 'Glass'],
        'SCR-SLIM' => ['Recess', 'Blind Size'],
        'SCVK' => ['Recess', 'Blind Size'],
        'SGR' => ['Recess', 'Blind Size', 'Recover', 'Fabric'],
        'SGRTEST' => ['Recess', 'Blind Size', 'Recover', 'Fabric'],
        'SRB' => ['Blind Size'],
        'SSR' => ['Recess', 'Blind Size'],
        'SWF25' => ['Blind Size', 'Glass'],
        'SYS40' => ['Recess', 'Blind'],
        'SYS55' => ['Recess', 'Blind Size'],
        'SYS90' => ['Recess', 'Blind Size'],
        'SYS90M' => ['Recess', 'Blind Size'],
        'TR-SLIM' => ['Recess', 'Blind Size'],
        'V14' => ['Recess', 'Blind Size'],
        'V25' => ['Recess', 'Blind Size'],
        'VC35' => ['Recess', 'Blind Size'],
        'VC50' => ['Recess', 'Blind Size'],
        'VCT35' => ['Recess', 'Blind Size'],
        'VCT50' => ['Recess', 'Blind Size'],
        'VF25' => ['Blind Size', 'Glass'],
        'WB50' => ['Recess', 'Blind Size'],
        'WO50' => ['Recess', 'Blind Size'],
    ];

    private DecoraDatasetCatalog $catalog;

    public function __construct(?DecoraDatasetCatalog $catalog = null)
    {
        $this->catalog = $catalog ?? app(DecoraDatasetCatalog::class);
    }

    /**
     * Blind type codes that represent panel blinds (Section 5: NumberOfPanels_).
     * Verified against dataset/PanelBlind.csv (PB). System 40/55/90 are cassette roller systems.
     *
     * @var array<int, string>
     */
    private const PANEL_BLIND_CODES = [
        'PB',
    ];

    /**
     * Blind type codes that represent vane/slat-only blinds (Section 5: NumberOfVanes_).
     *
     * @var array<int, string>
     */
    private const VANE_BLIND_CODES = [
        'CZSO89',
        'CZSO127',
        'DSO89',
        'ECZSO89',
        'EVSO89',
        'LSO89',
        'LSO127',
    ];

    /**
     * Build Decora made-to-measure EDI XML from checkout cart items and address details.
     *
     * @param  iterable<int, object>  $cartItems
     * @param  array<string, mixed>  $delivery
     */
    public function build(
        Order $order,
        iterable $cartItems,
        array $delivery,
        bool $priorityDispatch,
        string $fileName
    ): string {
        $country = strtoupper(trim((string) ($delivery['country'] ?? 'GB'))) ?: 'GB';
        $postcode = (string) ($delivery['zipcode'] ?? '');
        [$part1, $part2] = $this->formatPostcodeParts($country, $postcode);

        $accountCode = (string) config('services.decora.account_code', 'EASY02');
        $companyName = (string) config('services.decora.company_name', 'Fashion Blinds Ltd');
        $createDate = ($order->created_at ?? now())->format('d/m/Y');

        $xml = '<?xml version="1.0" encoding="utf-8"?>' . "\n" . '<Transfer>';
        $xml .= '<TEDISenderInformation_Details '
            . 'CompAccCode_="' . $this->escapeCode($accountCode) . '" '
            . 'CompanyName_="' . $this->escapeFreeText($companyName) . '" '
            . 'FileTransfName_="' . $this->escapeFreeText($fileName) . '" '
            . 'CreateDate_="' . $this->escapeCode($createDate) . '">';

        $xml .= '<TEDIOrderHeader_Details '
            . 'PurchaseOrderNumber_="' . (int) $order->id . '" '
            . 'PurchaseOrderReference_="' . $this->escapeFreeText($order->order_number) . '">';

        foreach ($cartItems as $item) {
            $product = $item->relationLoaded('product') && $item->product
                ? $item->product->loadMissing('category')
                : Product::with('category')->findOrFail($item->product_id);

            $customAttributes = $this->extractCustomAttributes($item);
            $xml .= $this->buildOrderDetailElement(
                $order,
                $product,
                $customAttributes,
                (int) ($item->quantity ?? 1),
                $delivery,
                $country,
                $part1,
                $part2,
                $priorityDispatch,
                $accountCode
            );
        }

        $xml .= '</TEDIOrderHeader_Details>';
        $xml .= '</TEDISenderInformation_Details>';
        $xml .= '</Transfer>';

        return $xml;
    }

    /**
     * Regenerate the XML for an existing Order from its persisted items and delivery address,
     * and write it to the public disk (primary + backup paths).
     *
     * @return array{fileName: string, localPath: string, xml: string}
     */
    public function regenerateAndWriteForOrder(Order $order): array
    {
        $order->loadMissing(['items.product.category', 'customerAddress']);

        if ($order->items->isEmpty()) {
            throw new RuntimeException("Order #{$order->id} has no order items to generate XML.");
        }

        $address = $order->customerAddress;
        if (! $address) {
            throw new RuntimeException("Order #{$order->id} has no customer delivery address.");
        }

        $fileName = $order->decora_xml_file ?: "EDI-EASY02-{$order->id}.xml";
        $yearMonth = ($order->created_at ?? now())->format('Y/m');
        $localPath = "order_xml/{$yearMonth}/{$fileName}";
        $backupPath = "order_xml_backup/{$yearMonth}/{$fileName}";

        $delivery = [
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'email' => $address->email,
            'phone' => $address->phone,
            'address' => $address->address,
            'apartment' => $address->apartment,
            'city' => $address->city,
            'state' => $address->state,
            'country' => $address->country,
            'zipcode' => $address->zipcode,
        ];

        $priorityEnabled = (bool) $order->priority_service
            && (bool) \App\Models\PrioritySetting::current()->supplier_priority_enabled;

        $xml = $this->build($order, $order->items, $delivery, $priorityEnabled, $fileName);

        Storage::disk('public')->put($localPath, $xml);
        Storage::disk('public')->put($backupPath, $xml);

        return [
            'fileName' => $fileName,
            'localPath' => $localPath,
            'xml' => $xml,
        ];
    }

    /**
     * Split a UK postcode into outward (part 1) and inward (part 2) codes.
     *
     * @return array{0: string, 1: string}
     */
    public function splitUkPostcode(string $postcode): array
    {
        $normalized = strtoupper((string) preg_replace('/\s+/', '', trim($postcode)));

        if (strlen($normalized) <= 3) {
            return [$normalized, ''];
        }

        $formatted = substr($normalized, 0, -3) . ' ' . substr($normalized, -3);

        return explode(' ', $formatted, 2);
    }

    /**
     * Build one <TEDIOrderDetails_Details> element and its nested <TEDIOptionList_Details>.
     *
     * @param  array<string, mixed>  $customAttributes
     * @param  array<string, mixed>  $delivery
     */
    private function buildOrderDetailElement(
        Order $order,
        Product $product,
        array $customAttributes,
        int $quantity,
        array $delivery,
        string $country,
        string $part1,
        string $part2,
        bool $priorityDispatch,
        string $accountCode
    ): string {
        $blindTypeCode = trim((string) $product->blind_type_code);
        if ($blindTypeCode === '') {
            throw new RuntimeException("Missing BlindTypeCode_ for product #{$product->id} ({$product->name}).");
        }

        $fabricCode = trim((string) ($product->fabric_code ?: $product->sku ?: ''));
        if ($fabricCode === '') {
            $fabricCode = (string) ($this->catalog->resolveFabricCode($blindTypeCode, (string) $product->name) ?? '');
        }

        if ($fabricCode === '') {
            throw new RuntimeException("Missing FabricCode_ for product #{$product->id} ({$product->name}).");
        }

        $width = (float) ($customAttributes['Width'] ?? 0);
        $drop = (float) ($customAttributes['Height'] ?? 0);
        $unit = strtolower((string) ($customAttributes['Unit'] ?? 'mm'));

        if ($unit === 'cm') {
            $width *= 10;
            $drop *= 10;
        }

        $widthFormatted = $this->formatDimension($width);
        $dropFormatted = $this->formatDimension($drop);

        $measure = $this->resolveMeasureName(
            $blindTypeCode,
            (string) ($customAttributes['Installation Method'] ?? '')
        );

        $blindTypeDescription = trim((string) ($product->category?->name ?: $product->short_description ?: ''));
        $selectedOptions = is_array($customAttributes['Selected Options'] ?? null)
            ? $customAttributes['Selected Options']
            : [];

        $optionTypes = OptionType::where('category_id', $product->category_id)->get();
        $optionsXml = $this->buildOptionsXml($blindTypeCode, $optionTypes, $selectedOptions);

        $location = trim((string) ($customAttributes['Location'] ?? $customAttributes['Room'] ?? ''));
        $specialInstructions = trim((string) ($customAttributes['Special Instructions'] ?? $customAttributes['SpecialInstructions'] ?? ''));

        $xml = '<TEDIOrderDetails_Details '
            . 'CustomerOrderReference_="' . $this->escapeFreeText($accountCode . '-' . $order->id) . '" '
            . 'IsDirectDeliveryBySupplier_="True" '
            . 'MeasureName_="' . $this->escapeFreeText($measure) . '" '
            . 'MetricMeasurement_="0" '
            . 'BlindTypeDescription_="' . $this->escapeFreeText($blindTypeDescription) . '" '
            . 'BlindTypeCode_="' . $this->escapeCode($blindTypeCode) . '" '
            . 'FabricDescription_="' . $this->escapeFreeText($product->name) . '" '
            . 'FabricCode_="' . $this->escapeCode($fabricCode) . '" '
            . 'Width_="' . $this->escapeCode($widthFormatted) . '" '
            . 'Drop_="' . $this->escapeCode($dropFormatted) . '" '
            . 'WidthDisplay_="' . $this->escapeCode($widthFormatted) . '" '
            . 'DropDisplay_="' . $this->escapeCode($dropFormatted) . '" ';

        $numberOfVanes = $this->resolveNumberOfVanes($blindTypeCode, $blindTypeDescription, $customAttributes, $selectedOptions, $optionTypes);
        if ($numberOfVanes !== null) {
            $xml .= 'NumberOfVanes_="' . $numberOfVanes . '" ';
        }

        if ($location !== '') {
            $xml .= 'Location_="' . $this->escapeFreeText($location) . '" ';
        }

        $xml .= 'Quantity_="' . max(1, $quantity) . '" ';

        if ($priorityDispatch) {
            $xml .= 'IsDetailTwoDayDespatch_="TRUE" ';
        }

        $xml .= 'DelFirstName_="' . $this->escapeFreeText($delivery['first_name'] ?? '') . '" '
            . 'DelLastName_="' . $this->escapeFreeText($delivery['last_name'] ?? '') . '" '
            . 'DelEmail_="' . $this->escapeFreeText($delivery['email'] ?? '') . '" '
            . 'DelPhone_="' . $this->escapeFreeText($delivery['phone'] ?? '') . '" '
            . 'DelLine1_="' . $this->escapeFreeText($delivery['address'] ?? '') . '" '
            . 'DelLine2_="' . $this->escapeFreeText($delivery['apartment'] ?? '') . '" '
            . 'DelCity_="' . $this->escapeFreeText($delivery['city'] ?? '') . '" '
            . 'DelState_="' . $this->escapeFreeText($delivery['state'] ?? '') . '" '
            . 'DelCountry_="' . $this->escapeCode($country) . '" '
            . 'DelPostCodePart1_="' . $this->escapeCode($part1) . '" '
            . 'DelPostCodePart2_="' . $this->escapeCode($part2) . '" '
            . 'OrderDeliveryCompany_="' . $this->escapeFreeText($delivery['company'] ?? '') . '"';

        $numberOfPanels = $this->resolveNumberOfPanels($blindTypeCode, $blindTypeDescription, $customAttributes, $selectedOptions, $optionTypes);
        if ($numberOfPanels !== null) {
            $xml .= ' NumberOfPanels_="' . $numberOfPanels . '"';
        }

        $veluxCode = $this->resolveVeluxCode($product, $blindTypeCode, $blindTypeDescription, $customAttributes, $selectedOptions);
        if ($veluxCode !== null) {
            $xml .= ' VeluxCode_="' . $this->escapeCode($veluxCode) . '"';
        }

        if ($specialInstructions !== '') {
            $xml .= ' SpecialInstructions_="' . $this->escapeFreeText($specialInstructions) . '"';
        }

        $xml .= '>' . $optionsXml . '</TEDIOrderDetails_Details>';

        return $xml;
    }

    /**
     * Build nested <TEDIOptionList_Details> elements with required OptionName_, Choice_, and ChoiceCode_,
     * validated against the blind type's Decora dataset when available.
     *
     * @param  Collection<int, OptionType>  $optionTypes
     * @param  array<string, mixed>  $selectedOptions
     */
    private function buildOptionsXml(string $blindTypeCode, Collection $optionTypes, array $selectedOptions): string
    {
        $optionsXml = '';

        foreach ($optionTypes as $type) {
            $optionName = (string) $type->name;
            $optionData = $selectedOptions[$optionName] ?? null;

            $choice = '';
            $choiceCode = '';

            if (! empty($optionData['id'])) {
                $optionValue = OptionValue::find($optionData['id']);
                if (! $optionValue) {
                    continue;
                }

                $choice = trim((string) ($optionData['value'] ?? $optionValue->value));
                $choiceCode = trim((string) $optionValue->fabric_code);
            } elseif (! empty($optionData['value'])) {
                $selectedValue = trim((string) $optionData['value']);
                $optionValue = OptionValue::where('option_type_id', $type->id)
                    ->where('value', $selectedValue)
                    ->first();

                $choice = $selectedValue;
                $choiceCode = $optionValue ? trim((string) $optionValue->fabric_code) : '';
            } else {
                $defaultValue = OptionValue::where('option_type_id', $type->id)
                    ->where('is_default', 1)
                    ->first();

                if ($defaultValue) {
                    $choice = trim((string) $defaultValue->value);
                    $choiceCode = trim((string) $defaultValue->fabric_code);
                } elseif ($resolvedDefault = $this->catalog->resolveDefaultOption($blindTypeCode, $optionName)) {
                    $choice = $resolvedDefault['choice'];
                    $choiceCode = $resolvedDefault['choiceCode'];
                } else {
                    continue;
                }
            }

            $resolved = $this->catalog->resolveOption($blindTypeCode, $optionName, $choice, $choiceCode);
            if ($resolved === null) {
                continue;
            }

            $optionsXml .= '<TEDIOptionList_Details '
                . 'OptionName_="' . $this->escapeFreeText($resolved['optionName']) . '" '
                . 'Choice_="' . $this->escapeFreeText($resolved['choice']) . '" '
                . 'ChoiceCode_="' . $this->escapeCode($resolved['choiceCode']) . '" '
                . '/>';
        }

        return $optionsXml;
    }

    /**
     * Resolve exact MeasureName_ from Decora's Measure Names spreadsheet.
     */
    private function resolveMeasureName(string $blindTypeCode, string $installMethod): string
    {
        $normalizedCode = strtoupper(trim($blindTypeCode));
        $allowed = self::BLIND_TYPE_MEASURES[$normalizedCode] ?? ['Recess', 'Blind Size'];
        $isRecess = strtolower(trim($installMethod)) === 'recess';

        if ($isRecess && in_array('Recess', $allowed, true)) {
            return 'Recess';
        }

        foreach (['Blind Size', 'Blind', 'Glass', 'Recess'] as $candidate) {
            if (in_array($candidate, $allowed, true)) {
                return $candidate;
            }
        }

        return $allowed[0];
    }

    /**
     * Resolve NumberOfPanels_ strictly for panel blinds when a positive panel count is known.
     * Returns null otherwise so the attribute is omitted per Decora Section 5.
     *
     * @param  array<string, mixed>  $customAttributes
     * @param  array<string, mixed>  $selectedOptions
     * @param  Collection<int, OptionType>  $optionTypes
     */
    private function resolveNumberOfPanels(
        string $blindTypeCode,
        string $blindTypeDescription,
        array $customAttributes,
        array $selectedOptions,
        Collection $optionTypes
    ): ?int {
        $isPanelBlind = in_array(strtoupper($blindTypeCode), self::PANEL_BLIND_CODES, true)
            || str_contains(strtolower($blindTypeDescription), 'panel blind');

        if (! $isPanelBlind) {
            return null;
        }

        $directCount = $this->extractPositiveIntAttribute(
            ['NumberOfPanels', 'NumberOfPanels_', 'Number of Panels', 'Panels'],
            '/panel/i',
            $customAttributes,
            $selectedOptions,
            $optionTypes
        );

        if ($directCount !== null) {
            return $directCount;
        }

        // In dataset/PanelBlind.csv, Headrail tracks encode panel count (PT003 = 3 Way, PT002 = 4 Way, PT001 = 6 Way).
        $headrail = $selectedOptions['Headrail'] ?? null;
        if (is_array($headrail)) {
            $headrailCode = null;
            if (! empty($headrail['id'])) {
                $headrailCode = strtoupper(trim((string) OptionValue::find($headrail['id'])?->fabric_code));
            }
            $headrailValue = (string) ($headrail['value'] ?? '');

            return match ($headrailCode) {
                'PT003' => 3,
                'PT002' => 4,
                'PT001' => 6,
                default => preg_match('/\b(3|4|6)\s*Way\b/i', $headrailValue, $m) ? (int) $m[1] : null,
            };
        }

        return null;
    }

    /**
     * Resolve VeluxCode_ strictly for Skye Roof Blinds (SRB / category 49) when a roof window code is present.
     * Returns null for Sunwood and all other blind types so VeluxCode_ is omitted.
     *
     * @param  array<string, mixed>  $customAttributes
     * @param  array<string, mixed>  $selectedOptions
     */
    private function resolveVeluxCode(
        Product $product,
        string $blindTypeCode,
        string $blindTypeDescription,
        array $customAttributes,
        array $selectedOptions
    ): ?string {
        $isSkyeRoofBlind = strtoupper(trim($blindTypeCode)) === 'SRB'
            || (int) $product->category_id === 49
            || str_contains(strtolower($blindTypeDescription), 'skye roof');

        if (! $isSkyeRoofBlind) {
            return null;
        }

        $veluxOption = $selectedOptions['VeluxCode_'] ?? null;
        $raw = is_array($veluxOption)
            ? ($veluxOption['value'] ?? '')
            : ($customAttributes['VeluxCode_'] ?? $customAttributes['VeluxCode'] ?? '');

        $trimmed = trim((string) $raw);
        if ($trimmed === '' || $trimmed === '0') {
            return null;
        }

        return $trimmed;
    }

    /**
     * Resolve NumberOfVanes_ strictly for vane/slat-only blinds when a positive vane count is known.
     * Returns null otherwise so the attribute is omitted per Decora Section 5.
     *
     * @param  array<string, mixed>  $customAttributes
     * @param  array<string, mixed>  $selectedOptions
     * @param  Collection<int, OptionType>  $optionTypes
     */
    private function resolveNumberOfVanes(
        string $blindTypeCode,
        string $blindTypeDescription,
        array $customAttributes,
        array $selectedOptions,
        Collection $optionTypes
    ): ?int {
        $isVaneBlind = in_array(strtoupper($blindTypeCode), self::VANE_BLIND_CODES, true)
            || str_contains(strtolower($blindTypeDescription), 'slats only');

        if (! $isVaneBlind) {
            return null;
        }

        return $this->extractPositiveIntAttribute(
            ['NumberOfVanes', 'NumberOfVanes_', 'Number of Vanes', 'Vanes'],
            '/vane/i',
            $customAttributes,
            $selectedOptions,
            $optionTypes
        );
    }

    /**
     * Extract a positive integer count from custom attributes, selected options, or option defaults.
     *
     * @param  array<int, string>  $directKeys
     * @param  array<string, mixed>  $customAttributes
     * @param  array<string, mixed>  $selectedOptions
     * @param  Collection<int, OptionType>  $optionTypes
     */
    private function extractPositiveIntAttribute(
        array $directKeys,
        string $optionNamePattern,
        array $customAttributes,
        array $selectedOptions,
        Collection $optionTypes
    ): ?int {
        foreach ($directKeys as $key) {
            if (isset($customAttributes[$key])) {
                $parsed = $this->parsePositiveInt($customAttributes[$key]);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        }

        foreach ($selectedOptions as $optionName => $optionData) {
            if (! preg_match($optionNamePattern, (string) $optionName)) {
                continue;
            }

            $rawValue = is_array($optionData) ? ($optionData['value'] ?? '') : $optionData;
            $parsed = $this->parsePositiveInt($rawValue);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        foreach ($optionTypes as $type) {
            if (! preg_match($optionNamePattern, (string) $type->name)) {
                continue;
            }

            $defaultValue = OptionValue::where('option_type_id', $type->id)
                ->where('is_default', 1)
                ->first();

            if ($defaultValue) {
                $parsed = $this->parsePositiveInt($defaultValue->value);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        }

        return null;
    }

    private function parsePositiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_numeric($value)) {
            $intVal = (int) $value;

            return $intVal > 0 ? $intVal : null;
        }

        if (is_string($value) && preg_match('/\b([1-9][0-9]*)\b/', $value, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Format postcode parts per Decora Section 7 (UK vs IE vs other).
     *
     * @return array{0: string, 1: string}
     */
    private function formatPostcodeParts(string $country, string $postcode): array
    {
        if ($country === 'GB') {
            return $this->splitUkPostcode($postcode);
        }

        if ($country === 'IE') {
            return ['XXX', strtoupper(trim($postcode))];
        }

        return ['', strtoupper(trim($postcode))];
    }

    /**
     * @return array<string, mixed>
     */
    private function extractCustomAttributes(object $item): array
    {
        if (isset($item->custom_attributes) && is_array($item->custom_attributes)) {
            return $item->custom_attributes;
        }

        if (isset($item->custom_attribute)) {
            if (is_array($item->custom_attribute)) {
                return $item->custom_attribute;
            }

            if (is_string($item->custom_attribute) && $item->custom_attribute !== '') {
                $decoded = json_decode($item->custom_attribute, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    private function formatDimension(float $value): string
    {
        if (abs($value - round($value)) < 0.0001) {
            return (string) (int) round($value);
        }

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * Decora Section 5 (Page 7):
     * Free text must leave out & " ” < > ’ characters because they can stop the file importing.
     */
    private function escapeFreeText(mixed $value): string
    {
        $stripped = str_replace(
            ['&', '"', "'", '<', '>', "\u{201C}", "\u{201D}", "\u{2018}", "\u{2019}"],
            '',
            (string) ($value ?? '')
        );

        return trim($stripped);
    }

    /**
     * Decora Section 5 (Page 7):
     * Codes containing '&' (e.g. BOC482&BOC480) must keep '&' unescaped.
     */
    private function escapeCode(mixed $value): string
    {
        $cleaned = str_replace(
            ['"', '<', '>'],
            '',
            (string) ($value ?? '')
        );

        return trim($cleaned);
    }
}
