<?php

namespace App\Services;

class DecoraDatasetCatalog
{
    /** @var array<string, array{description: string, options: array<string, array{choices: array<string, string>, default: ?string}>, fabrics: array<string, string>}>|null */
    private ?array $catalog = null;

    public function hasBlindType(string $blindTypeCode): bool
    {
        $code = strtoupper(trim($blindTypeCode));

        return $code !== '' && isset($this->loadCatalog()[$code]);
    }

    /**
     * Resolve FabricCode_ by blind type code and fabric description when missing on the product record.
     */
    public function resolveFabricCode(string $blindTypeCode, string $fabricDescription): ?string
    {
        $code = strtoupper(trim($blindTypeCode));
        $entry = $this->loadCatalog()[$code] ?? null;
        if (! $entry) {
            return null;
        }

        $key = strtolower(trim((string) preg_replace('/\s+/', ' ', $fabricDescription)));
        if ($key === '') {
            return null;
        }

        return $entry['fabrics'][$key] ?? null;
    }

    /**
     * Return all valid OptionName_ keys for a blind type code.
     *
     * @return array<int, string>
     */
    public function allowedOptionNames(string $blindTypeCode): array
    {
        $code = strtoupper(trim($blindTypeCode));
        $entry = $this->loadCatalog()[$code] ?? null;

        return $entry ? array_keys($entry['options']) : [];
    }

    /**
     * Validate and normalize an option (OptionName_, Choice_, ChoiceCode_) against the blind type's dataset.
     *
     * When the blind type exists in the catalog:
     * - Returns null if OptionName_ does not belong to that blind type.
     * - Matches ChoiceCode_ directly or resolves ChoiceCode_ from Choice_ text in the dataset.
     * - Returns null if neither ChoiceCode_ nor Choice_ is valid for that blind type's option.
     *
     * When the blind type is not in the catalog (e.g., custom/test blind types), passes values through unchanged.
     *
     * @return array{optionName: string, choice: string, choiceCode: string}|null
     */
    public function resolveOption(
        string $blindTypeCode,
        string $optionName,
        string $choice,
        string $choiceCode
    ): ?array {
        $code = strtoupper(trim($blindTypeCode));
        $entry = $this->loadCatalog()[$code] ?? null;

        if (! $entry) {
            if ($optionName === '' || $choice === '' || $choiceCode === '') {
                return null;
            }

            return [
                'optionName' => $optionName,
                'choice' => $choice,
                'choiceCode' => $choiceCode,
            ];
        }

        $matchedOptionName = $this->matchKeyCaseInsensitive(array_keys($entry['options']), $optionName);
        if ($matchedOptionName === null) {
            return null;
        }

        $choices = $entry['options'][$matchedOptionName]['choices'] ?? [];
        if ($choices === []) {
            return null;
        }

        $normalizedChoiceCode = trim($choiceCode);
        if ($normalizedChoiceCode !== '') {
            $matchedCode = $this->matchKeyCaseInsensitive(array_keys($choices), $normalizedChoiceCode);
            if ($matchedCode !== null) {
                return [
                    'optionName' => $matchedOptionName,
                    'choice' => trim($choices[$matchedCode]) !== '' ? $choices[$matchedCode] : $choice,
                    'choiceCode' => $matchedCode,
                ];
            }
        }

        $normalizedChoice = strtolower(trim((string) preg_replace('/\s+/', ' ', $choice)));
        if ($normalizedChoice !== '') {
            foreach ($choices as $datasetCode => $datasetChoice) {
                $candidate = strtolower(trim((string) preg_replace('/\s+/', ' ', $datasetChoice)));
                if ($candidate === $normalizedChoice) {
                    return [
                        'optionName' => $matchedOptionName,
                        'choice' => $datasetChoice,
                        'choiceCode' => (string) $datasetCode,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Resolve the dataset default (Choice_, ChoiceCode_) for a given blind type and option name.
     *
     * @return array{optionName: string, choice: string, choiceCode: string}|null
     */
    public function resolveDefaultOption(string $blindTypeCode, string $optionName): ?array
    {
        $code = strtoupper(trim($blindTypeCode));
        $entry = $this->loadCatalog()[$code] ?? null;
        if (! $entry) {
            return null;
        }

        $matchedOptionName = $this->matchKeyCaseInsensitive(array_keys($entry['options']), $optionName);
        if ($matchedOptionName === null) {
            return null;
        }

        $defaultCode = $entry['options'][$matchedOptionName]['default'] ?? null;
        if (! $defaultCode) {
            return null;
        }

        $choice = $entry['options'][$matchedOptionName]['choices'][$defaultCode] ?? '';
        if ($choice === '') {
            return null;
        }

        return [
            'optionName' => $matchedOptionName,
            'choice' => $choice,
            'choiceCode' => (string) $defaultCode,
        ];
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function matchKeyCaseInsensitive(array $keys, string $target): ?string
    {
        $needle = strtolower(trim($target));
        if ($needle === '') {
            return null;
        }

        foreach ($keys as $key) {
            if (strtolower(trim((string) $key)) === $needle) {
                return (string) $key;
            }
        }

        return null;
    }

    /**
     * @return array<string, array{description: string, options: array<string, array{choices: array<string, string>, default: ?string}>, fabrics: array<string, string>}>
     */
    private function loadCatalog(): array
    {
        if ($this->catalog !== null) {
            return $this->catalog;
        }

        $path = resource_path('data/decora_catalog.json');
        if (! is_file($path)) {
            return $this->catalog = [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return $this->catalog = is_array($decoded) ? $decoded : [];
    }
}
