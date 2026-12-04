@php
    $hierarchy = $gridConfig['hierarchy'] ?? false;
    $addressGroup = ['title' => 'Address', 'fields' => ['address' => 'Address', 'postcode' => 'Postcode', 'city' => 'City', 'state' => 'State']];
    $groups = [
        ['title' => 'Property', 'fields' => ['name' => 'Property Name', 'ownerId' => 'Owner', 'propertyType' => 'Type']],
        $addressGroup,
    ];
    $requiredColumns = array_fill_keys(['name', 'propertyType', 'parentKey', 'unitNo', 'roomNo', 'roomType'], 'Required for changed records.');
    $fieldLengths = ['name' => 255, 'address' => 255, 'postcode' => 5, 'city' => 100, 'state' => 100, 'electricityNo' => 12, 'waterNo' => 16, 'indahWaterNo' => 50];
    $propertyOwners = $ownerOptions;
    $propertyOwners[''] = 'No owner';
    $unitOwners = $ownerOptions;
    $unitOwners[''] = 'Use property owner';
    $selectColumns = [
        'state' => ['options' => ['' => 'Not specified'] + \App\WorldCountries::worldCountries(), 'placeholder' => 'Select a State'],
        'ownerId' => ['options' => $propertyOwners, 'placeholder' => 'No owner'],
        'propertyType' => ['options' => \App\Models\Property::propertyTypes(), 'placeholder' => 'Choose type'],
    ];
    $sheets = [
        'property' => ['label' => 'Properties', 'groups' => $groups, 'selectColumns' => $selectColumns],
        'unit' => ['label' => 'Units', 'groups' => [
            ['title' => 'Unit', 'fields' => ['parentKey' => 'Property', 'unitNo' => 'Unit No.', 'ownerId' => 'Owner', 'unitType' => 'Type']],
            ['title' => 'Details', 'fields' => ['block' => 'Block', 'floor' => 'Floor', 'sqft' => 'Sqft']],
            $addressGroup,
            ['title' => 'Utilities', 'fields' => ['electricityNo' => 'Electricity Account', 'waterNo' => 'Water Account', 'indahWaterNo' => 'Indah Water Account']],
        ], 'requiredColumns' => array_intersect_key($requiredColumns, array_flip(['parentKey', 'unitNo'])),
            'selectColumns' => [
                'parentKey' => ['parentEntity' => 'property', 'placeholder' => 'Choose property'],
                'ownerId' => ['options' => $unitOwners, 'placeholder' => 'Use property owner'],
                'state' => $selectColumns['state'],
            ]],
        'room' => ['label' => 'Rooms', 'groups' => [
            ['title' => 'Room', 'fields' => ['parentKey' => 'Property / Unit', 'roomNo' => 'Room No.', 'roomType' => 'Room Type']],
        ], 'selectColumns' => ['parentKey' => ['parentEntity' => 'unit', 'placeholder' => 'Choose unit']]],
    ];
    if ($gridConfig['canManageWaterMeters'] ?? false) {
        foreach ($sheets as &$sheet) {
            $sheet['groups'][] = ['title' => 'Water Meter', 'fields' => [
                'waterHasMeter' => 'Has Physical Meter?', 'waterMeterNumber' => 'Physical Meter Number',
                'waterOpeningReading' => 'Opening Reading (m³)', 'waterOpeningDate' => 'Opening Reading Date',
            ]];
            $sheet['selectColumns']['waterHasMeter'] = ['options' => ['0' => 'No', '1' => 'Yes']];
        }
        unset($sheet);
    }
    if ($hierarchy) $sheets = array_filter($sheets, fn ($sheet, $entity) => $gridConfig['permissions'][$entity]['view'], ARRAY_FILTER_USE_BOTH);
    $editorFactory = 'propertyBulkEditor';
    $permissionModule = 'property';
    $routePrefix = 'admin.properties';
    $modalPrefix = 'property-bulk';
    $recordTitle = 'Properties';
    $recordSingular = 'Property';
    $recordPlural = 'records';
    $showContacts = false;
@endphp
<x-app-layout>
    @include('components.bulk.editor')
</x-app-layout>
