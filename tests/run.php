<?php
declare(strict_types=1);

require __DIR__ . '/../src/Quote.php';

use OneGtmLab\SaleshandySmartleadPlanQuote\Quote;

$fail = 0;
$n = 0;
function check(string $name, $got, $want): void
{
    global $fail, $n;
    $n++;
    if ($got !== $want) {
        $fail++;
        fwrite(STDERR, "FAIL $name: got " . var_export($got, true) . ' want ' . var_export($want, true) . "\n");
    }
}

$q = Quote::quote(['sends' => 5_000]);
check('entry saleshandy', [$q['saleshandy']['name'], $q['saleshandy']['cost']], ['Saleshandy Starter', 41]);
check('entry smartlead', [$q['smartlead']['name'], $q['smartlead']['cost']], ['Smartlead Base', 39]);

$q = Quote::quote(['sends' => 5_000, 'annual' => true]);
check('annual is twelve months of the annual rate', [$q['saleshandy']['cost'], $q['smartlead']['cost']], [34 * 12, 32 * 12]);

$q = Quote::quote(['sends' => 5_000, 'api' => true]);
check('api: saleshandy stays on Starter', $q['saleshandy']['name'], 'Saleshandy Starter');
check('api: smartlead needs Pro', [$q['smartlead']['name'], $q['smartlead']['cost']], ['Smartlead Pro', 94]);

$q = Quote::quote(['sends' => 5_000, 'webhooks' => true]);
check('webhooks: both on Pro', [$q['saleshandy']['name'], $q['saleshandy']['cost'], $q['smartlead']['name'], $q['smartlead']['cost']], ['Saleshandy Pro', 99, 'Smartlead Pro', 94]);

$q = Quote::quote(['sends' => 50_000, 'integrations' => true, 'months' => 3]);
check('integrations over three months', [$q['saleshandy']['cost'], $q['smartlead']['cost']], [99 * 3, 94 * 3]);

$q = Quote::quote(['sends' => 5_000, 'prospects' => 10_000]);
check('prospect cap pushes both up', [$q['saleshandy']['name'], $q['smartlead']['name']], ['Saleshandy Pro', 'Smartlead Pro']);

$q = Quote::quote(['sends' => 5_000, 'clients' => 4]);
check('clients: smartlead Pro + 4 x $29', $q['smartlead']['cost'], 94 + 29 * 4);
check('clients: saleshandy price not stated', str_contains(implode(' ', $q['saleshandy']['notes']), 'not stated'), true);

$q = Quote::quote(['sends' => 5_000, 'whiteLabel' => true]);
check('white-label needs Scale on Saleshandy', [$q['saleshandy']['name'], $q['saleshandy']['cost']], ['Saleshandy Scale 200K', 189]);

$q = Quote::quote(['sends' => 5_000, 'leadEmails' => 1_800, 'leadPhones' => 40]);
check('lead credits 1,800 + 240 = 2,040 exceed Starter 1,500', $q['saleshandy']['name'], 'Saleshandy Pro');
check('smartprospect add-on on Base', [$q['smartlead']['name'], $q['smartlead']['cost']], ['Smartlead Base', 39 + 59]);

$q = Quote::quote(['sends' => 140_000, 'leadEmails' => 40_000]);
check('smart includes 50,000 prospect emails', [$q['smartlead']['name'], $q['smartlead']['cost']], ['Smartlead Smart', 174]);

$q = Quote::quote(['sends' => 250_000, 'leadEmails' => 100]);
check('300K lead credits not stated', str_contains(implode(' ', $q['saleshandy']['notes']), 'not stated'), true);
check('250k sends: smartlead Prime', $q['smartlead']['name'], 'Smartlead Prime');

$q = Quote::quote(['sends' => 400_000, 'clients' => 5]);
check('prime beyond three workspaces', str_contains(implode(' ', $q['smartlead']['notes']), 'price of 2 more is not stated'), true);

$q = Quote::quote(['sends' => 900_000]);
check('over the top plan', [$q['saleshandy']['status'] !== 'ok', $q['smartlead']['status'] !== 'ok'], [true, true]);

$q = Quote::quote(['sends' => 1_000, 'import' => 1_000]);
check('import calls', $q['import'], ['smartleadCalls' => 3, 'smartleadMinutesAt60' => 1, 'smartleadMinutesAt120' => 1, 'saleshandyEnrichCalls' => 10]);

try {
    Quote::quote(['sends' => 0]);
    check('rejects zero sends', 'no exception', 'exception');
} catch (InvalidArgumentException $e) {
    check('rejects zero sends', true, true);
}

echo $fail === 0 ? "ok: $n checks passed\n" : "$fail of $n checks failed\n";
exit($fail === 0 ? 0 : 1);
