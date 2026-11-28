# saleshandy-smartlead-plan-quote

A PHP command-line tool for the comparison
[Saleshandy vs Smartlead](https://www.onegtmlab.dev/tool-directory/compare/saleshandy-vs-smartlead) in the OneGTMLab tool directory.
Give it the emails you send a month, the prospects you keep active, and whether you need the API, webhooks, CRM integrations, white-label, agency client workspaces or the vendors' own lead data. It prints the cheapest plan on each vendor that covers the job, what that costs over the period, and how many API calls it takes to load your leads.
The page was verified on 25 Oct 2026 and read again on 28 Nov 2026; where it is silent the tool prints "not stated".

What the page says, and what the tool does with it:

- **Saleshandy** has flat plans with unlimited email accounts and the API, MCP and CLI on every plan: Starter $41 a month or $34 annual (6,000 emails, 2,000 active prospects, 1,500 Lead Finder credits), Pro $99 or $76 (100,000 emails, 30,000 prospects, 4,000 credits, webhooks and CRM integrations), Scale 200K $189 or $149 (unlimited prospects, 8,000 credits, white-label), Scale 300K $299 or $239 and Scale 600K $599 or $479. A verified email is 1 Lead Finder credit and a phone 6. The page says only "as Scale" for the credits on the 300K and 600K tiers, so the tool prints "not stated" there.
- **Smartlead** is priced by sends and stored contacts: Base $39 or $32 annual (6,000 sends, 2,000 contacts, no API), Pro $94 or $78 (90,000 sends, 30,000 contacts, API, webhooks and CRM), Smart $174 or $144 (150,000+ sends, unlimited contacts, 50,000 verified prospect emails), Prime $379 or $315 (500,000+ sends, 170,000 verified prospect emails, 3 or more client workspaces). Client workspaces are $29 a month each from Pro. SmartProspect is a flat $59 a month on Base or Pro, monthly billing only. The tool picks the cheapest plan whose total covers the job.
- **Auth and limits:** Saleshandy takes the key in an `x-api-key` header; Smartlead takes it as `?api_key=` in the URL, so keep request URLs out of logs. Smartlead imports up to 400 leads a request and documents 60 or 120 requests a minute without saying which plans get which. Saleshandy's prospect import is async (it returns a requestId to poll), its enrichment takes up to 100 records a call, and it publishes no rate limit, so the tool prints "not stated".

```bash
php bin/plan-quote --sends 5000 --api --annual
php bin/plan-quote --sends 80000 --prospects 20000 --clients 4 --lead-emails 3000 --import 6000 --months 3
php bin/plan-quote --sends 150000 --white-label --integrations --json
```

Prices change; re-read the page before you rely on a figure. PHP 8.1 or later, no dependencies.

## Install

```bash
composer require jaizendra-netizen/saleshandy-smartlead-plan-quote
```

## Test

```bash
php tests/run.php
```

The send volumes and counts in `examples/` are made up for illustration. MIT licensed.
