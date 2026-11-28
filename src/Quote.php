<?php
declare(strict_types=1);

namespace OneGtmLab\SaleshandySmartleadPlanQuote;

use InvalidArgumentException;

/**
 * Plan arithmetic for the OneGTMLab comparison "Saleshandy vs Smartlead"
 * https://www.onegtmlab.dev/tool-directory/compare/saleshandy-vs-smartlead
 * (page verified 25 Oct 2026, read again 28 Nov 2026). US dollars a month.
 * A null value means the page does not state it, and the report says "not stated".
 */
final class Quote
{
    public const SOURCE = 'https://www.onegtmlab.dev/tool-directory/compare/saleshandy-vs-smartlead';
    public const READ = 'page verified 25 Oct 2026, read 28 Nov 2026';

    // Saleshandy: flat plans with unlimited email accounts. API and MCP are on every plan; webhooks and
    // CRM and no-code integrations start on Pro; white-label is on Scale. leadCredits = Lead Finder credits a
    // month (1 per verified email, 6 per phone); null = the page says only "as Scale".
    public const SALESHANDY = [
        ['name' => 'Saleshandy Starter', 'sends' => 6_000, 'prospects' => 2_000, 'monthly' => 41, 'annual' => 34, 'leadCredits' => 1_500, 'webhooks' => false, 'integrations' => false, 'whiteLabel' => false],
        ['name' => 'Saleshandy Pro', 'sends' => 100_000, 'prospects' => 30_000, 'monthly' => 99, 'annual' => 76, 'leadCredits' => 4_000, 'webhooks' => true, 'integrations' => true, 'whiteLabel' => false],
        ['name' => 'Saleshandy Scale 200K', 'sends' => 200_000, 'prospects' => null, 'monthly' => 189, 'annual' => 149, 'leadCredits' => 8_000, 'webhooks' => true, 'integrations' => true, 'whiteLabel' => true],
        ['name' => 'Saleshandy Scale 300K', 'sends' => 300_000, 'prospects' => null, 'monthly' => 299, 'annual' => 239, 'leadCredits' => null, 'webhooks' => true, 'integrations' => true, 'whiteLabel' => true],
        ['name' => 'Saleshandy Scale 600K', 'sends' => 600_000, 'prospects' => null, 'monthly' => 599, 'annual' => 479, 'leadCredits' => null, 'webhooks' => true, 'integrations' => true, 'whiteLabel' => true],
    ];
    public const LEAD_EMAIL_CREDITS = 1;
    public const LEAD_PHONE_CREDITS = 6;

    // Smartlead: priced by sends and stored contacts; the API, webhooks, CRM and client workspaces start on Pro;
    // prospect = verified SmartProspect emails a month included (Smart and Prime).
    public const SMARTLEAD = [
        ['name' => 'Smartlead Base', 'sends' => 6_000, 'prospects' => 2_000, 'monthly' => 39, 'annual' => 32, 'pro' => false, 'included' => 0, 'addon' => 2_000],
        ['name' => 'Smartlead Pro', 'sends' => 90_000, 'prospects' => 30_000, 'monthly' => 94, 'annual' => 78, 'pro' => true, 'included' => 0, 'addon' => 30_000],
        ['name' => 'Smartlead Smart', 'sends' => 150_000, 'prospects' => null, 'monthly' => 174, 'annual' => 144, 'pro' => true, 'included' => 50_000, 'addon' => 0],
        ['name' => 'Smartlead Prime', 'sends' => 500_000, 'prospects' => null, 'monthly' => 379, 'annual' => 315, 'pro' => true, 'included' => 170_000, 'addon' => 0],
    ];
    public const SMARTLEAD_CLIENT = 29;        // a month each from Pro; Prime includes 3 or more
    public const SMARTPROSPECT_FEE = 59;       // flat a month on Base or Pro, monthly billing only

    // API limits as the page states them
    public const SMARTLEAD_LEADS_PER_CALL = 400;
    public const SALESHANDY_ENRICH_PER_CALL = 100;

    /** @param array<string,mixed> $n */
    public static function validate(array $n): void
    {
        if (!is_int($n['sends']) || $n['sends'] <= 0) {
            throw new InvalidArgumentException('sends must be a positive integer');
        }
        foreach (['prospects', 'clients', 'leadEmails', 'leadPhones', 'import'] as $k) {
            if (!is_int($n[$k]) || $n[$k] < 0) {
                throw new InvalidArgumentException("$k must be 0 or more");
            }
        }
        if (!is_int($n['months']) || $n['months'] <= 0) {
            throw new InvalidArgumentException('months must be positive');
        }
    }

    /** @param array<string,mixed> $n */
    public static function monthsPaid(array $n): int
    {
        return $n['annual'] ? 12 : $n['months'];
    }

    /** @param array<string,mixed> $n @return array<string,mixed> */
    public static function saleshandy(array $n): array
    {
        $m = self::monthsPaid($n);
        $credits = $n['leadEmails'] * self::LEAD_EMAIL_CREDITS + $n['leadPhones'] * self::LEAD_PHONE_CREDITS;
        foreach (self::SALESHANDY as $p) {
            if ($p['sends'] < $n['sends']) {
                continue;
            }
            if ($p['prospects'] !== null && $p['prospects'] < $n['prospects']) {
                continue;
            }
            if (($n['webhooks'] && !$p['webhooks']) || ($n['integrations'] && !$p['integrations']) || ($n['whiteLabel'] && !$p['whiteLabel'])) {
                continue;
            }
            if ($p['leadCredits'] !== null && $p['leadCredits'] < $credits) {
                continue;
            }
            $notes = ['API, MCP and CLI are on every plan'];
            if ($p['leadCredits'] === null && $credits > 0) {
                $notes[] = 'Lead Finder credits for this tier are not stated: the page says only "as Scale"';
            }
            if ($n['clients'] > 0) {
                $notes[] = 'client management is in the app and API; the page gives no per-client price: not stated';
            }
            return ['name' => $p['name'], 'monthsPaid' => $m, 'cost' => $p[$n['annual'] ? 'annual' : 'monthly'] * $m, 'status' => 'ok', 'notes' => $notes];
        }
        return ['status' => 'over every listed Saleshandy plan: Scale 600K is the top tier on the page'];
    }

    /** @param array<string,mixed> $n @return array<string,mixed> */
    public static function smartlead(array $n): array
    {
        $m = self::monthsPaid($n);
        $needsPro = $n['api'] || $n['webhooks'] || $n['integrations'] || $n['clients'] > 0 || $n['whiteLabel'];
        $best = null;
        foreach (self::SMARTLEAD as $p) {
            if ($p['sends'] < $n['sends'] || ($p['prospects'] !== null && $p['prospects'] < $n['prospects']) || ($needsPro && !$p['pro'])) {
                continue;
            }
            $cost = $p[$n['annual'] ? 'annual' : 'monthly'] * $m;
            $notes = [];
            if ($n['clients'] > 0) {
                if ($p['name'] === 'Smartlead Prime') {
                    $notes[] = 'Prime includes 3 or more client workspaces' . ($n['clients'] > 3 ? '; the price of ' . ($n['clients'] - 3) . ' more is not stated' : '');
                } else {
                    $cost += self::SMARTLEAD_CLIENT * $n['clients'] * $m;
                }
            }
            if ($n['leadEmails'] > 0) {
                if ($n['leadEmails'] <= $p['included']) {
                    $notes[] = 'verified prospect emails included (' . number_format($p['included']) . ' a month)';
                } elseif ($n['leadEmails'] <= $p['addon']) {
                    $cost += self::SMARTPROSPECT_FEE * $m;
                    $notes[] = 'SmartProspect add-on $59 a month, monthly billing only';
                } else {
                    continue;
                }
            }
            if ($n['leadPhones'] > 0) {
                $notes[] = 'phones from SmartProspect are not stated on the page';
            }
            if ($best === null || $cost < $best['cost']) {
                $best = ['name' => $p['name'], 'monthsPaid' => $m, 'cost' => $cost, 'status' => 'ok', 'notes' => $notes];
            }
        }
        return $best ?? ['status' => 'over every listed Smartlead plan: Prime is 500,000+ sends and the page lists no higher tier'];
    }

    /** @param array<string,mixed> $n @return array<string,int|string>|null */
    public static function importLoad(array $n): ?array
    {
        if ($n['import'] === 0) {
            return null;
        }
        $sl = intdiv($n['import'] + self::SMARTLEAD_LEADS_PER_CALL - 1, self::SMARTLEAD_LEADS_PER_CALL);
        $sh = intdiv($n['import'] + self::SALESHANDY_ENRICH_PER_CALL - 1, self::SALESHANDY_ENRICH_PER_CALL);
        return [
            'smartleadCalls' => $sl, 'smartleadMinutesAt60' => intdiv($sl + 59, 60), 'smartleadMinutesAt120' => intdiv($sl + 119, 120),
            'saleshandyEnrichCalls' => $sh,
        ];
    }

    /** @param array<string,mixed> $n @return array<string,mixed> */
    public static function quote(array $n): array
    {
        $n += ['prospects' => 0, 'api' => false, 'webhooks' => false, 'integrations' => false, 'whiteLabel' => false, 'clients' => 0,
            'leadEmails' => 0, 'leadPhones' => 0, 'annual' => false, 'months' => 1, 'import' => 0];
        self::validate($n);
        return ['source' => self::SOURCE, 'read' => self::READ, 'saleshandy' => self::saleshandy($n), 'smartlead' => self::smartlead($n), 'import' => self::importLoad($n)];
    }

    public static function money(int $v): string
    {
        return '$' . number_format($v);
    }

    /** @param array<string,mixed> $q */
    public static function render(array $q): string
    {
        $out = ['Source: ' . $q['source'] . ' (' . $q['read'] . ')', ''];
        foreach (['saleshandy' => 'Saleshandy', 'smartlead' => 'Smartlead'] as $k => $label) {
            $r = $q[$k];
            if ($r['status'] === 'ok') {
                $out[] = $r['name'] . ': ' . self::money($r['cost']) . ' for ' . $r['monthsPaid'] . ' months';
                foreach ($r['notes'] as $note) {
                    $out[] = '  - ' . $note;
                }
            } else {
                $out[] = $label . ': ' . $r['status'];
            }
        }
        $out[] = '';
        $out[] = 'Auth: Saleshandy takes the key in an x-api-key header; Smartlead takes it as ?api_key= in the URL, so keep request URLs out of logs.';
        if ($q['import'] !== null) {
            $i = $q['import'];
            $out[] = 'Lead load by API: Smartlead ' . $i['smartleadCalls'] . ' import calls (400 each), ' . $i['smartleadMinutesAt60'] . ' min at 60 a minute or '
                . $i['smartleadMinutesAt120'] . ' min at 120 a minute (the docs do not say which plans get which tier); Saleshandy prospect import is async and returns a requestId to poll, '
                . 'its batch size and rate limit are not stated, and enrichment takes up to 100 records a call (' . $i['saleshandyEnrichCalls'] . ' calls).';
        }
        return implode("\n", $out) . "\n";
    }
}
