<?php

require_once __DIR__ . '/../src/autoload.php';

use BulkOrderAssignment\Database;
use BulkOrderAssignment\Repositories\CourierRepository;

$db = Database::getInstance();
$repo = new CourierRepository($db);

echo "Checking courier availability...\n\n";

$locations = ['New York', 'Brooklyn', 'Queens', 'Manhattan', 'Bronx'];

foreach ($locations as $location) {
    $result = $repo->getAvailable($location, 1, 10);
    echo "$location: " . count($result['couriers']) . " available couriers\n";

    if (count($result['couriers']) > 0) {
        foreach ($result['couriers'] as $courier) {
            echo "  - {$courier->name}: {$courier->getAvailableCapacity()} capacity\n";
        }
    }
}

echo "\nAll couriers (no filter):\n";
$result = $repo->getAvailable(null, 1, 20);
echo "Total: " . count($result['couriers']) . " available couriers\n";

foreach ($result['couriers'] as $courier) {
    echo "  - {$courier->name}: " . implode(', ', $courier->serviceable_locations) . " ({$courier->getAvailableCapacity()} capacity)\n";
}
