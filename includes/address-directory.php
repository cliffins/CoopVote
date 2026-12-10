<?php
declare(strict_types=1);

/** Local PSGC snapshot; no remote address-service dependency during registration. */
function voter_address_directory(): array
{
    static $data = null;
    if ($data === null) {
        $raw = gzdecode(file_get_contents(__DIR__ . '/data/address-directory.json.gz'));
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    }
    return $data;
}

function voter_address_options(): never
{
    require_method('GET');
    $province = $_GET['province'] ?? '';
    $city = $_GET['city'] ?? '';
    if (!is_string($province) || !is_string($city)) json_error('Choose a valid address.', 422);
    $data = voter_address_directory();
    if ($province === '' && $city === '') {
        $options = [];
        foreach ($data as $code => $item) $options[] = ['code' => (string) $code, 'name' => $item['name']];
        json_out($options);
    }
    $area = $data[$province] ?? null;
    if (!$area) json_error('Choose a valid province or area.', 422);
    if ($city === '') {
        $options = [];
        foreach ($area['cities'] as $code => $item) $options[] = ['code' => (string) $code, 'name' => $item['name']];
        json_out($options);
    }
    $place = $area['cities'][$city] ?? null;
    if (!$place) json_error('Choose a city or municipality in the selected area.', 422);
    $options = [];
    foreach ($place['barangays'] as $code => $name) $options[] = ['code' => (string) $code, 'name' => $name];
    json_out($options);
}

/** Resolve codes to canonical names; reject unknown or mismatched parents. */
function voter_selected_address(mixed $selection): array
{
    $errors = [];
    if (!is_array($selection)) return ['', ['address' => 'Select your address from the dropdowns.']];
    $fields = [];
    foreach (['province', 'city', 'barangay', 'street'] as $key) {
        $value = $selection[$key] ?? '';
        $fields[$key] = is_string($value) ? trim_form_text($value) : '';
        if ($fields[$key] === '') $errors['address.' . $key] = 'This address field is required.';
    }
    if (mb_strlen($fields['street'], 'UTF-8') > 120) $errors['address.street'] = 'Use at most 120 characters.';
    $data = voter_address_directory();
    $province = $data[$fields['province']] ?? null;
    $city = $province['cities'][$fields['city']] ?? null;
    $barangay = $city['barangays'][$fields['barangay']] ?? null;
    if (!$province) $errors['address.province'] = 'Choose a valid province or area.';
    if (!$city) $errors['address.city'] = 'Choose a city or municipality in the selected area.';
    if (!$barangay) $errors['address.barangay'] = 'Choose a barangay in the selected city or municipality.';
    if ($errors) return ['', $errors];
    return [implode(', ', [$fields['street'], $barangay, $city['name'], $province['name']]), []];
}

/** Recover only one exact canonical address, including place/street names containing commas. */
function voter_existing_address_selection(string $address): ?array
{
    $matches = [];
    foreach (voter_address_directory() as $provinceCode => $province) {
        $suffix = ', ' . $province['name'];
        if (!str_ends_with($address, $suffix)) continue;
        $withoutProvince = substr($address, 0, -strlen($suffix));
        foreach ($province['cities'] as $cityCode => $city) {
            $suffix = ', ' . $city['name'];
            if (!str_ends_with($withoutProvince, $suffix)) continue;
            $withoutCity = substr($withoutProvince, 0, -strlen($suffix));
            foreach ($city['barangays'] as $barangayCode => $barangay) {
                $suffix = ', ' . $barangay;
                if (!str_ends_with($withoutCity, $suffix)) continue;
                $selection = ['province'=>(string)$provinceCode, 'city'=>(string)$cityCode,
                    'barangay'=>(string)$barangayCode, 'street'=>substr($withoutCity, 0, -strlen($suffix))];
                [$canonical, $errors] = voter_selected_address($selection);
                if (!$errors && $canonical === $address) $matches[] = $selection;
            }
        }
    }
    return count($matches) === 1 ? $matches[0] : null;
}
