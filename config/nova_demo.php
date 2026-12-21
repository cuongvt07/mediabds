<?php

/*
 * DEMO RULES — placeholders for preview only.
 *
 * The real commission split (docs/nova/RULES.md: shares total 99%, role mapping unresolved) and the real access policy
 * have NOT been approved. Everything here is made up so customers can see how the screens will behave. It stays OFF
 * unless NOVA_DEMO_RULES=true (the demo server sets it); never enable it on production. Replace these numbers with the
 * approved rules, or delete this file and the NovaDemoRules service, before go-live.
 */
return [
    'enabled' => (bool) env('NOVA_DEMO_RULES', false),

    // Shown in the audit log and Security Center so every decision can be tied to the rule set that made it.
    'policy_version' => 'demo-1.0',

    'commission' => [
        // Fake: total commission as a share of the deal price.
        'rate_of_price' => 0.02,
        // Fake split of that commission, in percent; must total 100.
        'split' => ['source' => 35, 'seller' => 35, 'team_lead' => 5, 'expert' => 5, 'company' => 20],
    ],

    // Fake monthly targets by role (products admitted for source roles, closed deals for consultants).
    'kpi_monthly_target' => ['ctv' => 3, 'team_lead_ctv' => 5, 'expert' => 4, 'team_lead_expert' => 6, 'consultant' => 2],

    // Fake DENY rules. They override any grant, and Admin is exempt.
    'deny' => [
        'high_value_vnd' => 30_000_000_000,
        'quiet_hours' => ['start' => 22, 'end' => 6],
    ],
];
