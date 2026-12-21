<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PPFinances\Wealthsimple\WealthsimpleAPI;

final class OptionChainTestAPI extends WealthsimpleAPI {
    public array $calls = [];

    public function __construct() {}

    public static function query(string $name): string {
        return parent::getGraphQLQuery($name);
    }

    protected function doGraphQLQuery(string $query_name, array $variables, string $data_response_path, string $expect_type, ?callable $filter = NULL, bool $load_all_pages = FALSE) {
        $this->calls[] = compact('query_name', 'variables', 'data_response_path', 'expect_type', 'load_all_pages');
        return [];
    }
}

function checkOption($expected, $actual): void {
    if ($expected !== $actual) {
        throw new RuntimeException('Expected ' . var_export($expected, TRUE) . ', got ' . var_export($actual, TRUE));
    }
}

$api = new OptionChainTestAPI();
$api->getOptionExpirationDates('sec-1', '2026-12-21', '2029-12-21');
checkOption(['securityId' => 'sec-1', 'minDate' => '2026-12-21', 'maxDate' => '2029-12-21'], $api->calls[0]['variables']);
checkOption('security.optionExpirationDates.expirations', $api->calls[0]['data_response_path']);
$api->getOptionExpirationDates('sec-1');
$today = new DateTimeImmutable('now', new DateTimeZone('America/New_York'));
checkOption($today->format('Y-m-d'), $api->calls[1]['variables']['minDate']);
$max = $today->setDate((int) $today->format('Y') + 3, (int) $today->format('n'), min((int) $today->format('j'), $today->format('m-d') === '02-29' ? 28 : 31));
checkOption($max->format('Y-m-d'), $api->calls[1]['variables']['maxDate']);
$api->getTwoSidedOptionChain('sec-1', '2026-12-28');
checkOption(['id' => 'sec-1', 'expiryDate' => '2026-12-28', 'realTimeQuote' => TRUE, 'includeGreeks' => TRUE, 'includeQuotes' => TRUE, 'settlementTime' => 'PM'], $api->calls[2]['variables']);
checkOption('security.twoSidedOptionChain.edges', $api->calls[2]['data_response_path']);
checkOption(TRUE, $api->calls[2]['load_all_pages']);
$api->getOptionChain('sec-1', '2026-12-28', 'CALL', NULL, FALSE, FALSE, FALSE, 50, FALSE);
checkOption(['id' => 'sec-1', 'expiryDate' => '2026-12-28', 'optionType' => 'CALL', 'realTimeQuote' => FALSE, 'includeGreeks' => FALSE, 'includeQuotes' => FALSE, 'first' => 50], $api->calls[3]['variables']);
checkOption('security.optionChain.edges', $api->calls[3]['data_response_path']);
checkOption(FALSE, $api->calls[3]['load_all_pages']);
foreach (['FetchOptionExpirationDates', 'FetchTwoSidedOptionChain', 'FetchOptionChain'] as $name) {
    checkOption(TRUE, str_contains(OptionChainTestAPI::query($name), 'query ' . $name));
}
echo "OptionChainTest passed\n";
