<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PPFinances\Wealthsimple\WealthsimpleAPI;

final class SymbolLookupAPI extends WealthsimpleAPI
{
    public array $lookups = [];
    public array $response = [];

    public function __construct()
    {
    }

    protected function doGraphQLQuery(string $query_name, array $variables, string $data_response_path, string $expect_type, ?callable $filter = NULL, bool $load_all_pages = FALSE)
    {
        return $this->response;
    }

    protected function securityIdToSymbol(string $security_id): string
    {
        $this->lookups[] = $security_id;
        return strtoupper($security_id);
    }
}

$api = new SymbolLookupAPI();
$api->response = json_decode('[{"custodianAccounts":[{"financials":{"balance":[{"securityId":"sec-1","quantity":1},{"securityId":"sec-c-cad","quantity":10}]}},{"financials":{"balance":[{"securityId":"sec-1","quantity":2}]}}]}]');
if ($api->getAccountBalances('account-1') !== ['SEC-1' => 2, 'sec-c-cad' => 10] || $api->lookups !== ['sec-1']) {
    throw new RuntimeException('Balances should resolve each security once and leave cash keys unchanged.');
}

$api->response = [
    (object) ['type' => 'DIVIDEND', 'subType' => 'CASH', 'securityId' => 'sec-1'],
    (object) ['type' => 'STOCK_DIVIDEND', 'subType' => 'STOCK', 'securityId' => 'sec-1'],
    (object) ['type' => 'DIVIDEND', 'subType' => 'CASH', 'securityId' => 'sec-2'],
];
for ($i = 0; $i < 2; $i++) {
    $api->lookups = [];
    $activities = $api->getActivities('account-1');
    if (array_column($activities, 'description') !== ['Dividend: SEC-1', 'Stock Dividend: SEC-1', 'Dividend: SEC-2'] || $api->lookups !== ['sec-1', 'sec-2']) {
        throw new RuntimeException('Activities should resolve each security once per call.');
    }
}
