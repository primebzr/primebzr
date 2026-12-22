<?php
/**
 * Marketing content of the public website: feature pages, solution (who it is for) pages and the glossary.
 * Every statement here must match what the product really does. Change the product -> change this file.
 */
if (!defined('PB_CORE_LOADED')) {
    http_response_code(403);
    exit;
}

/** Feature pages, served at /features/<slug>. */
function site_features()
{
    // Plan limits come from Site Settings, so the text always matches the real plans.
    $lim = ['free' => plan_limits('free'), 'basic' => plan_limits('basic'), 'pro' => plan_limits('pro')];
    $n = function ($plan, $key, $word) use ($lim) {
        $v = (int) $lim[$plan][$key];
        return $v > 0 ? number_format($v) . ' ' . $word : 'unlimited ' . $word;
    };
    $exportPlans = implode(' and ', array_map('ucfirst', array_keys(array_filter($lim, function ($l) {
        return (int) $l['export'] === 1;
    }))));
    return [
        'survey-redirects' => [
            'icon' => 'la-exchange-alt', 'name' => 'Survey redirects',
            'title' => 'Survey Redirects: Complete, Terminate, Quota Full',
            'meta' => 'One set of redirect URLs for your client. PrimeBzr records every complete, terminate and quota full and sends each respondent back to the right vendor.',
            'h1' => 'Survey redirects that <span class="pb-grad-text">track themselves</span>',
            'desc' => 'Give your client one set of redirect URLs. PrimeBzr records every complete, terminate, quota full and security terminate and sends each respondent back to the right vendor page with their own ID.',
            'short' => 'Complete, terminate, quota full and security terminate are recorded and sent back to each vendor automatically.',
            'shots' => ['desktop-assign', 'mobile-leads'], 'alt' => 'Assigning a survey project to vendors with redirect URLs in PrimeBzr',
            'points' => [
                ['la-link', 'One set of redirect URLs for the client', 'Your client adds four PrimeBzr URLs to the survey (complete, terminate, quota full, security terminate). They never need each vendor\'s links.'],
                ['la-random', 'Every vendor gets its own page back', 'When a respondent finishes, PrimeBzr finds which vendor sent them and forwards them to that vendor\'s matching redirect URL with the vendor\'s original respondent ID.'],
                ['la-user-secret', 'Vendor IDs stay private', 'The client\'s survey receives a PrimeBzr respondent ID, not the vendor\'s. Your supply sources stay yours.'],
                ['la-sliders-h', 'Per-project overrides', 'Save redirect URLs once on the vendor, or set different ones for a single project when you assign it.'],
                ['la-tachometer-alt', 'Status recorded instantly', 'The result shows in the Leads report, the vendor totals and the charts the moment the respondent lands on the redirect URL.'],
                ['la-info-circle', 'No URL? A clean status page', 'If a vendor has no URL for a status, the respondent sees a simple PrimeBzr page instead of an error.'],
            ],
            'steps' => [
                ['Save the vendor\'s 4 redirect URLs', 'Complete, terminate, quota full and security terminate – with {uid} where the vendor\'s respondent ID goes.'],
                ['Give your client the PrimeBzr URLs', 'Copy them from your dashboard home. They end in ?uid=xxxx – the client replaces xxxx with the respondent ID.'],
                ['Respondents finish the survey', 'The client survey sends them to PrimeBzr; we record the result and forward them to the vendor.'],
            ],
            'faqs' => [
                ['What are the four survey statuses?', 'Complete (qualified and finished), terminate (screened out), quota full (the group they belong to is already full) and security terminate (failed a quality or security check).'],
                ['Does the vendor still get their own respondent ID back?', 'Yes. PrimeBzr stores the ID the vendor sent and puts it back into the vendor\'s redirect URL.'],
                ['Can I use different redirect URLs for one project?', 'Yes. When you assign a project to a vendor you can fill in project-specific URLs. Empty fields use the vendor\'s saved URLs.'],
            ],
            'related' => ['vendor-management', 'live-reports', 'duplicate-protection'],
        ],
        'vendor-management' => [
            'icon' => 'la-store', 'name' => 'Vendor management',
            'title' => 'Survey Vendor & Panel Supplier Management Software',
            'h1' => 'All your sample vendors, <span class="pb-grad-text">in one list</span>',
            'desc' => 'Save each panel vendor once with their redirect URLs, assign them to projects in one click and compare leads, completes and quality per vendor.',
            'short' => 'Save each vendor once, assign in one click and compare lead quality per vendor.',
            'shots' => ['desktop-vendors', 'mobile-vendors'], 'alt' => 'Vendor list with leads, completes and quality in PrimeBzr',
            'points' => [
                ['la-address-card', 'Save a vendor once', 'Name, email and the four redirect URLs. Every new project uses them automatically.'],
                ['la-chart-bar', 'Quality at a glance', 'Leads, completes and a quality percentage for every vendor, for any date range.'],
                ['la-copy', 'Copy-ready links', 'Copy any vendor redirect URL or entry link with one tap – no more typing links into chats.'],
                ['la-filter', 'Jump to their leads', 'Open the Leads report already filtered to one vendor to check their respondents.'],
                ['la-users', 'Many vendors per project', 'Assign the same project to several vendors, each with its own CPI and its own entry link.'],
                ['la-file-export', 'Export the list', 'Download your vendor list and their numbers as CSV' . ($exportPlans !== '' ? ' (' . $exportPlans . ')' : '') . '.'],
            ],
            'faqs' => [
                ['How many vendors can I add?', 'Free includes ' . $n('free', 'vendors', 'vendors') . ', Basic ' . $n('basic', 'vendors', 'vendors') . ' and Pro ' . $n('pro', 'vendors', 'vendors') . '.'],
                ['Can a vendor log in and see their own numbers?', 'Yes. Create a partner login, limit it to that vendor and switch on only the pages and columns they should see.'],
                ['What does the quality percentage mean?', 'It is the share of finished respondents from that vendor that were completes. A low number shows a vendor sending many terminates or security terminates.'],
            ],
            'related' => ['survey-redirects', 'team-permissions', 'live-reports'],
        ],
        'project-management' => [
            'icon' => 'la-folder-open', 'name' => 'Project management',
            'title' => 'Survey Project Management – Links, CPI & Targets',
            'h1' => 'Every survey project, <span class="pb-grad-text">live or paused in one click</span>',
            'desc' => 'Create survey projects with one or many country links, each with its own CPI, target and quota. See live counts per project and pause or close traffic instantly.',
            'short' => 'Multi-country links with their own CPI and target, live counts and one-click pause or close.',
            'shots' => ['desktop-projects', 'mobile-projects'], 'alt' => 'Survey project list with live counts and status tabs in PrimeBzr',
            'points' => [
                ['la-globe', 'Many countries, one project', 'Add a survey link per country, each with its own CPI, target and optimistic quota.'],
                ['la-bullseye', 'Targets that protect you', 'When a link reaches its target, new respondents are sent back to the vendor as quota full – no over-quota surprises.'],
                ['la-pause-circle', 'Pause or close instantly', 'Change the status from the list. New respondents of a paused or closed project go straight back as quota full.'],
                ['la-layer-group', 'Status tabs', 'Live, paused and closed projects in separate tabs with their counts.'],
                ['la-tasks', 'Progress against target', 'A progress bar shows completes against the target for every link.'],
                ['la-file-alt', 'Project brief', 'Keep the client\'s notes and instructions in the project description.'],
            ],
            'faqs' => [
                ['What is an optimistic quota?', 'An extra number you plan for above the target, for example to cover completes that the client may later reject. PrimeBzr shows it next to the target so your team sees both.'],
                ['What happens to respondents of a closed project?', 'They are not sent to the client survey. PrimeBzr sends them back to the vendor\'s quota full page right away.'],
                ['Does the target count completes or entries?', 'It counts entries (respondents who were sent to that survey link). When entries reach the target, new respondents go back as quota full.'],
            ],
            'related' => ['survey-redirects', 'live-reports', 'duplicate-protection'],
        ],
        'live-reports' => [
            'icon' => 'la-chart-area', 'name' => 'Live reports',
            'title' => 'Live Survey Reports – Leads, Completes & Exports',
            'h1' => 'Live reports your team <span class="pb-grad-text">actually reads</span>',
            'desc' => 'Every respondent with the result, by project, vendor or date. Completion rate, estimated earnings, best traffic hours and CSV export with safe date ranges.',
            'short' => 'Leads by project, vendor and date with completion rate, earnings estimate and exports.',
            'shots' => ['desktop-leads', 'mobile-filters'], 'alt' => 'Live leads report with result tiles and filters in PrimeBzr',
            'points' => [
                ['la-th-large', 'Everything on one page', 'Total leads, completion rate, estimated earnings and a tile per result – click a tile to filter.'],
                ['la-search', 'Find any respondent', 'Search by respondent ID or IP, or paste many IDs at once to check a client\'s reconciliation list.'],
                ['la-calendar', 'Filter by date, project or vendor', 'Today, 7 days, 30 days, this month – or any range you pick. Only the table reloads, your place on the page stays.'],
                ['la-chart-line', 'Charts on the home screen', 'Leads in the last 30 days, result mix, top projects, top vendors and the best hours for traffic.'],
                ['la-file-excel', 'Safe exports', 'Export to CSV (opens in Excel) up to 92 days at a time, so even very large accounts never hang. Tables also export to Excel, PDF or print.'],
                ['la-mobile', 'Readable on a phone', 'On a phone every lead becomes a compact card with the same details as on a laptop.'],
            ],
            'faqs' => [
                ['How is the earnings estimate calculated?', 'It adds up the CPI of every complete in the selected period. It is an estimate – your client\'s final reconciliation decides the invoice.'],
                ['Why is export limited to 92 days?', 'A busy account can have hundreds of thousands of leads. Exporting by date range keeps each file fast to build and easy to open.'],
                ['Which plans include export?', ($exportPlans !== '' ? 'Export is included in ' . $exportPlans . '.' : 'Export is available on request.') . ' All reports and charts are available on every plan.'],
            ],
            'related' => ['project-management', 'vendor-management', 'mobile-app'],
        ],
        'team-permissions' => [
            'icon' => 'la-user-shield', 'name' => 'Team & client access',
            'title' => 'Team, Client & Vendor Logins with Exact Permissions',
            'h1' => 'Give access, <span class="pb-grad-text">not your password</span>',
            'desc' => 'Create partner logins for your team, clients or vendors. Choose exactly which pages, actions, columns, projects and vendors each person can see.',
            'short' => 'Partner logins limited by page, action, column, project or vendor.',
            'shots' => ['desktop-permissions', null], 'alt' => 'Partner permission settings with pages, projects and vendors in PrimeBzr',
            'points' => [
                ['la-toggle-on', 'Pages they can open', 'Switch pages on or off – a page that is off disappears from their menu.'],
                ['la-edit', 'Actions they can take', 'Allow view only, or also add, edit and delete.'],
                ['la-columns', 'Columns they can see', 'Hide CPI, URLs or other columns from people who should not see them.'],
                ['la-folder', 'Only their projects', 'Tick projects to limit a client to their own surveys.'],
                ['la-store-alt', 'Only their vendors', 'Tick vendors to let a supplier see only their own respondents.'],
                ['la-id-badge', 'Separate login', 'Partners sign in with their own Partner ID on the partner tab of the login page. You can deactivate them any time.'],
                ['la-check-double', 'Approval before it goes live (Pro)', 'Switch on approvals and the vendors and projects your partners add wait for you to approve them. See what each partner did this week in one feed.'],
            ],
            'faqs' => [
                ['How many partner logins can I create?', 'Free includes ' . $n('free', 'partners', 'partner logins') . ', Basic ' . $n('basic', 'partners', 'partner logins') . ' and Pro ' . $n('pro', 'partners', 'partner logins') . '.'],
                ['Can a client see my vendors or CPIs?', 'Only if you allow it. Turn off the vendor pages and hide the CPI column, and limit the login to the client\'s projects.'],
                ['Can I change permissions later?', 'Yes, at any time. The change applies to the partner\'s next page load.'],
            ],
            'related' => ['vendor-management', 'client-links', 'project-management'],
        ],
        'duplicate-protection' => [
            'icon' => 'la-shield-alt', 'name' => 'Duplicate protection',
            'title' => 'Duplicate Respondent Protection for Survey Projects',
            'h1' => 'Stop repeat respondents <span class="pb-grad-text">before they reach your client</span>',
            'desc' => 'PrimeBzr checks every new respondent against the project. A repeat entry from the same IP is sent back to the vendor instead of entering your client\'s survey again.',
            'short' => 'Repeat entries from the same IP on a project are stopped before they reach the survey.',
            'shots' => ['desktop-leads', null], 'alt' => 'Leads report showing complete, terminate and security terminate results in PrimeBzr',
            'points' => [
                ['la-fingerprint', 'One entry per IP per project', 'If an IP already entered a project, it is not sent to the client survey again.'],
                ['la-undo', 'Sent back with the same result', 'The repeat respondent goes back to the vendor page that matches their first result.'],
                ['la-ban', 'Closed means closed', 'Paused and closed projects and links that reached their target take no new respondents.'],
                ['la-user-lock', 'Security terminates tracked', 'Security terminates from the client\'s checks are counted per vendor, so you see who sends risky traffic.'],
            ],
            'faqs' => [
                ['Does this replace the client\'s own quality checks?', 'No. It stops simple repeat entries before they reach the survey. Your client\'s quality checks still run inside their survey and report security terminates back to you.'],
                ['What if two real people share one IP?', 'The second entry on the same project is treated as a repeat. For most online panels this is the safer choice.'],
            ],
            'related' => ['survey-redirects', 'project-management', 'vendor-management'],
        ],
        'mobile-app' => [
            'icon' => 'la-mobile-alt', 'name' => 'Mobile app',
            'title' => 'Survey Dashboard on Your Phone – Install the App',
            'h1' => 'Your survey dashboard, <span class="pb-grad-text">in your pocket</span>',
            'desc' => 'Install PrimeBzr on your phone from the login page or dashboard. Check leads, pause a project or copy a link from anywhere.',
            'short' => 'Install the dashboard on your phone and manage projects from anywhere.',
            'shots' => ['desktop-home', 'mobile-home'], 'alt' => 'PrimeBzr dashboard home on a laptop and on a phone',
            'points' => [
                ['la-download', 'Install in one tap', 'Open the login page or dashboard on your phone and tap Install app. On iPhone use Share › Add to Home Screen.'],
                ['la-bars', 'Made for thumbs', 'A bottom menu with Home, Projects, Leads and Vendors, compact cards and filters behind one button.'],
                ['la-bolt', 'Fast', 'The app opens like a normal app, without the browser bar.'],
                ['la-sync', 'Always up to date', 'It is the same dashboard as on your laptop – no separate data, no syncing.'],
            ],
            'faqs' => [
                ['Do I need an app store?', 'No. PrimeBzr installs straight from your browser (Chrome, Edge, Samsung Internet or Safari).'],
                ['Can partners install it too?', 'Yes. Partners install it from the partner login page and see only what you allowed.'],
            ],
            'related' => ['live-reports', 'project-management', 'team-permissions'],
        ],
        'vendor-scorecard' => [
            'icon' => 'la-medal', 'name' => 'Vendor scorecard',
            'title' => 'Survey Vendor Scorecard – Rank Panel Suppliers',
            'h1' => 'Know which vendors <span class="pb-grad-text">are worth paying</span>',
            'desc' => 'A Pro plan ranking of your vendors by completion rate and clean traffic, with what each complete really costs you – for any date range.',
            'short' => 'Pro: vendors ranked by completion rate and clean traffic, with cost per complete.',
            'shots' => ['desktop-scorecard', null], 'alt' => 'Vendor scorecard ranking panel suppliers by score in PrimeBzr',
            'points' => [
                ['la-trophy', 'One score out of 100', '70 points for completion rate compared with your best vendor, 30 points for clean traffic (no speeders, IP changes or security terminates).'],
                ['la-rupee-sign', 'Cost per complete', 'Uses the vendor CPI you set when assigning a project, so you see what each complete really costs.'],
                ['la-chart-bar', 'Leads, completes and terminates', 'Every vendor\'s numbers side by side, with the average time from entry to complete.'],
                ['la-flag', 'Fraud flags per vendor', 'See how many risky respondents each vendor sent and open them in Fraud shield with one click.'],
                ['la-calendar', 'Any date range', 'Compare this week, last month or all time.'],
            ],
            'faqs' => [
                ['Which plan includes the scorecard?', 'The Pro plan.'],
                ['Why is a vendor missing from the ranking?', 'A vendor needs at least 10 finished respondents in the selected period before it gets a fair score.'],
            ],
            'related' => ['fraud-shield', 'profit-view', 'vendor-management'],
        ],
        'profit-view' => [
            'icon' => 'la-coins', 'name' => 'Profit view',
            'title' => 'Survey Project Profit – Client CPI minus Vendor CPI',
            'h1' => 'See what every project <span class="pb-grad-text">really earns</span>',
            'desc' => 'A Pro plan view of your margin: client CPI minus what you pay the vendor, for every complete, by project and by vendor.',
            'short' => 'Pro: client CPI minus vendor CPI for every complete – margin by project and vendor.',
            'shots' => ['desktop-profit', null], 'alt' => 'Profit view with revenue, vendor cost and margin per project in PrimeBzr',
            'points' => [
                ['la-plus-circle', 'Revenue', 'Every complete times the client CPI of its survey link.'],
                ['la-minus-circle', 'Vendor cost', 'Every complete times the CPI you agreed with the vendor that sent it.'],
                ['la-balance-scale', 'Margin by project', 'Revenue, cost and margin for each project, so loss-making projects stand out.'],
                ['la-store', 'Top vendors by margin', 'Which suppliers bring you the most profit, not just the most completes.'],
                ['la-exclamation-triangle', 'Missing CPIs flagged', 'Completes from vendors without a CPI are counted and shown, so the totals are never silently wrong.'],
            ],
            'faqs' => [
                ['Which plan includes the profit view?', 'The Pro plan.'],
                ['Is this my final invoice amount?', 'No. It uses the CPIs saved in PrimeBzr. Your client\'s final reconciliation decides what you invoice.'],
            ],
            'related' => ['vendor-scorecard', 'client-links', 'live-reports'],
        ],
        'fraud-shield' => [
            'icon' => 'la-user-shield', 'name' => 'Fraud shield',
            'title' => 'Survey Fraud Detection – Speeders & Repeat IPs',
            'h1' => 'Catch bad respondents <span class="pb-grad-text">before your client does</span>',
            'desc' => 'A Pro plan list of respondents that look risky, with the reason for each, and one click to mark them as security terminates.',
            'short' => 'Pro: flags speeders, IP changes, repeat respondents and IP clusters.',
            'shots' => ['desktop-fraud', null], 'alt' => 'Fraud shield with flagged respondents and rules in PrimeBzr',
            'points' => [
                ['la-running', 'Speeders', 'Completes faster than the minimum time you set (60 seconds unless you change it).'],
                ['la-exchange-alt', 'IP changed', 'The respondent came back from the survey on a different IP than they entered with.'],
                ['la-clone', 'Repeat respondent', 'The same respondent ID from the same vendor entered a project more than once.'],
                ['la-network-wired', 'IP clusters', 'Many entries on one project from the same network (5 unless you change it).'],
                ['la-ban', 'Mark in bulk', 'Tick the respondents and mark them as security terminate in one step. Reports and vendor totals update at once.'],
                ['la-sliders-h', 'Your own rules', 'Set the minimum time and the cluster size that fit your projects.'],
            ],
            'faqs' => [
                ['Which plan includes Fraud shield?', 'The Pro plan.'],
                ['Does it block respondents automatically?', 'No. It shows you who looks risky and why. You decide whom to mark as security terminate.'],
            ],
            'related' => ['duplicate-protection', 'vendor-scorecard', 'live-reports'],
        ],
        'alerts-automation' => [
            'icon' => 'la-bell', 'name' => 'Alerts & auto-pause',
            'title' => 'Survey Quota Alerts, Daily Summary & Auto Pause',
            'meta' => 'Pro e-mail alerts when a project nears its target or a vendor sends too many terminates, a daily summary, and an automatic pause at target.',
            'h1' => 'Hear about it <span class="pb-grad-text">before it becomes a problem</span>',
            'desc' => 'Pro plan e-mail alerts when a project nears or hits its target or a vendor sends too many terminates, a daily summary, and an automatic pause when the target is reached.',
            'short' => 'Pro: e-mail alerts, a daily summary and automatic pause at target.',
            'shots' => ['desktop-alerts', null], 'alt' => 'Alert and automation settings in PrimeBzr',
            'points' => [
                ['la-bullseye', '80% and target reached', 'An e-mail when a project reaches 80% of its target and another when it reaches it.'],
                ['la-pause-circle', 'Auto-pause at target', 'When completes reach the project target, the project is paused, so new respondents go back to vendors as quota full.'],
                ['la-exclamation-circle', 'Vendor quality alert', 'An e-mail when a vendor\'s terminates and security terminates pass your limit in the last 24 hours (70% unless you change it).'],
                ['la-envelope-open-text', 'Daily summary', 'One e-mail after 7 pm your time with the day\'s leads, completes, terminates, completion rate and top projects.'],
                ['la-toggle-on', 'Your choice', 'Switch each alert on or off, and send alerts to a different e-mail address if you like.'],
            ],
            'faqs' => [
                ['Which plan includes alerts and auto-pause?', 'The Pro plan.'],
                ['Can I get alerts on WhatsApp?', 'Not yet. Alerts are sent by e-mail.'],
                ['Can I set a paused project live again?', 'Yes. Change its status in All Projects whenever the client wants more completes.'],
            ],
            'related' => ['project-management', 'vendor-scorecard', 'live-reports'],
        ],
        'client-links' => [
            'icon' => 'la-share-square', 'name' => 'Client links & invoices',
            'title' => 'Live Survey Progress Link for Clients & Invoices',
            'h1' => 'Stop sending <span class="pb-grad-text">"how many completes?"</span> updates',
            'desc' => 'Pro plan: share a live progress page with your client and print an invoice for a project in a few clicks.',
            'short' => 'Pro: a live progress page for your client and a ready-to-print invoice.',
            'shots' => ['desktop-client-report', 'mobile-client-report'], 'alt' => 'Live client progress page for a survey project in PrimeBzr',
            'points' => [
                ['la-link', 'One private link per project', 'Your client sees status, completes against target, today\'s completes and progress by country – nothing about your vendors or CPIs.'],
                ['la-chart-bar', 'Completes per day', 'A simple chart of the last 14 days.'],
                ['la-unlink', 'Switch it off any time', 'Turn the link off and it stops working straight away.'],
                ['la-share-alt', 'Share in one tap', 'Copy the link or send it on WhatsApp.'],
                ['la-file-invoice', 'Invoice in a few clicks', 'Completes times CPI for each survey link, with your own invoice number, dates, tax and notes. Print it or save it as PDF.'],
            ],
            'faqs' => [
                ['Which plan includes client links and invoices?', 'The Pro plan.'],
                ['Does my client need to log in?', 'No. They open the private link. Only people who have the link can see the page.'],
            ],
            'related' => ['team-permissions', 'profit-view', 'project-management'],
        ],
        'api-webhooks' => [
            'icon' => 'la-code', 'name' => 'API & webhooks',
            'title' => 'Survey Panel API & Webhooks for Your Own Tools',
            'h1' => 'Connect PrimeBzr <span class="pb-grad-text">to your own tools</span>',
            'desc' => 'Pro plan: a read-only API for your projects, vendors and leads, and webhooks that send every new respondent and result to your server.',
            'short' => 'Pro: read-only API and instant webhooks for every respondent and result.',
            'shots' => ['desktop-developers', null], 'alt' => 'API key, webhooks and API reference in PrimeBzr',
            'points' => [
                ['la-key', 'Your own API key', 'Create, replace or remove it any time. It is shown once and stored only as a hash.'],
                ['la-database', 'Projects, vendors and leads', 'JSON for your projects with targets and survey links, your vendors and your leads by date (up to 92 days and 500 leads per page).'],
                ['la-bolt', 'Webhooks', 'We POST JSON to your HTTPS address when a respondent starts and when a result comes in.'],
                ['la-signature', 'Signed and retried', 'Every webhook is signed with your secret (HMAC SHA-256). If your server does not answer, we try again up to 5 times.'],
            ],
            'faqs' => [
                ['Which plan includes the API?', 'The Pro plan.'],
                ['Can the API change my data?', 'No. It is read-only.'],
                ['Are there limits?', 'Up to 120 requests a minute per account.'],
            ],
            'related' => ['live-reports', 'client-links', 'team-permissions'],
        ],
    ];
}

/** Solution pages, served at /solutions/<slug>. */
function site_solutions()
{
    return [
        'panel-companies' => [
            'icon' => 'la-users', 'name' => 'Panel companies',
            'title' => 'Survey Software for Panel Companies & Sample Suppliers',
            'h1' => 'Built for <span class="pb-grad-text">panel companies</span>',
            'desc' => 'Route respondents from many vendors into client surveys, track every complete and terminate, and show clients only their own projects.',
            'lead' => 'You buy sample from vendors and deliver completes to research clients. PrimeBzr sits in the middle and keeps every link, redirect and count in order.',
            'pains' => ['Redirect links copied by hand into every vendor chat', 'Vendors and clients asking for counts all day', 'No quick way to see which vendor sends poor quality', 'Over-quota completes nobody will pay for'],
            'gains' => [
                ['la-link', 'Unique entry link per vendor, created when you assign the project.'],
                ['la-exchange-alt', 'One set of redirect URLs for the client; vendors get their own pages back automatically.'],
                ['la-chart-bar', 'Quality percentage per vendor to decide who gets the next project.'],
                ['la-bullseye', 'Targets and one-click pause that stop over-quota traffic.'],
                ['la-user-shield', 'View-only client logins limited to their own projects.'],
            ],
            'shots' => ['desktop-vendors', 'mobile-leads'], 'alt' => 'Vendors and leads of a panel company in PrimeBzr',
            'features' => ['survey-redirects', 'vendor-management', 'team-permissions'],
        ],
        'market-research-agencies' => [
            'icon' => 'la-chart-pie', 'name' => 'Research agencies',
            'title' => 'Fieldwork Software for Market Research Agencies',
            'h1' => 'Fieldwork control for <span class="pb-grad-text">research agencies</span>',
            'desc' => 'Run multi-country fieldwork with several sample vendors, watch live completes against target and give clients a read-only view.',
            'lead' => 'Your team runs fieldwork for many studies at once. PrimeBzr gives you one live view of every study, every country and every supplier.',
            'pains' => ['Studies spread across sheets, emails and supplier portals', 'Country quotas checked by hand', 'Clients waiting for status updates', 'Reconciliation lists checked one ID at a time'],
            'gains' => [
                ['la-globe', 'One project with a link per country, each with its own CPI and target.'],
                ['la-tasks', 'Progress bars of completes against target for every link.'],
                ['la-search', 'Paste a client\'s list of IDs to check them all at once.'],
                ['la-file-excel', 'CSV, Excel, PDF and print exports for reports and invoices.'],
                ['la-id-badge', 'Team logins with exact permissions per person.'],
            ],
            'shots' => ['desktop-projects', 'mobile-projects'], 'alt' => 'Multi-country survey projects with targets in PrimeBzr',
            'features' => ['project-management', 'live-reports', 'team-permissions'],
        ],
        'fieldwork-teams' => [
            'icon' => 'la-clipboard-list', 'name' => 'Project managers',
            'title' => 'Survey Project Dashboard for Fieldwork & Ops Teams',
            'h1' => 'A calmer day for <span class="pb-grad-text">survey project managers</span>',
            'desc' => 'See which projects are live, which vendors are sending traffic and which links are close to target – on your laptop and on your phone.',
            'lead' => 'You launch links, watch quotas and answer "how many completes?" all day. PrimeBzr puts those answers on one screen.',
            'pains' => ['Launching a project takes many copy-paste steps', 'Watching quotas means refreshing many tabs', 'Pausing a vendor needs a message and a wait', 'Answering status questions from the phone is hard'],
            'gains' => [
                ['la-rocket', 'Assign a project to a vendor and copy the entry link in seconds.'],
                ['la-pause-circle', 'Pause or close a project from the list – traffic stops at once.'],
                ['la-th-large', 'Result tiles and charts show the state of every project.'],
                ['la-mobile', 'Install the dashboard on your phone for quick checks.'],
                ['la-history', 'Filters reload only the table, so you never lose your place.'],
            ],
            'shots' => ['desktop-leads', 'mobile-home'], 'alt' => 'Project manager view of leads and results in PrimeBzr',
            'features' => ['project-management', 'live-reports', 'mobile-app'],
        ],
        'freelancers' => [
            'icon' => 'la-user-graduate', 'name' => 'Freelancers & beginners',
            'title' => 'Free Survey Project Tool for Freelancers & Beginners',
            'h1' => 'Your first survey projects, <span class="pb-grad-text">done right</span>',
            'desc' => 'Start free with real projects and vendors. A getting-started checklist and plain-language guides explain CPI, IR, LOI and redirects as you go.',
            'lead' => 'New to survey operations or working on your own? Start on the Free plan and learn on real projects without spreadsheets.',
            'pains' => ['Not sure how redirects and vendor links work', 'Too many terms: CPI, IR, LOI, quota full', 'Paid tools are too expensive to start', 'Mistakes in links cost money'],
            'gains' => [
                ['la-gift', 'Free forever plan with projects, vendors and a partner login.'],
                ['la-list-ol', 'A 5-step getting-started checklist inside the dashboard.'],
                ['la-book-open', 'Free guides and a glossary that explain every term.'],
                ['la-copy', 'Copy-ready redirect URLs, so links are never typed by hand.'],
                ['la-arrow-up', 'Upgrade only when you grow. Nothing is deleted if a plan ends.'],
            ],
            'shots' => ['desktop-home', 'mobile-home'], 'alt' => 'PrimeBzr dashboard home for a new user',
            'features' => ['survey-redirects', 'live-reports', 'mobile-app'],
        ],
    ];
}

/** Survey industry glossary (term => [short definition, longer explanation, related feature slug or '']). */
function site_glossary()
{
    return [
        'Complete' => ['A respondent who qualified and finished the survey.', 'Completes are what the client pays for. PrimeBzr records a complete when the client\'s survey sends the respondent to your complete redirect URL.', 'survey-redirects'],
        'Terminate' => ['A respondent who was screened out because they did not qualify.', 'Also called a screen-out. Most surveys terminate a share of respondents in the first questions.', 'survey-redirects'],
        'Quota full' => ['A respondent who qualified, but the group (quota) they belong to is already full.', 'Also called over-quota. PrimeBzr also sends respondents back as quota full when a project is paused or closed or a link reached its target.', 'project-management'],
        'Security terminate' => ['A respondent removed by a quality or security check.', 'For example a speeder, a straight-liner, a duplicate or a failed attention check. Tracked per vendor so you can see who sends risky traffic.', 'duplicate-protection'],
        'Redirect URL' => ['The address a respondent is sent to at the end of the survey.', 'There is usually one per status: complete, terminate, quota full and security terminate. The URL tells the vendor or platform how the respondent finished.', 'survey-redirects'],
        'Entry link' => ['The link a vendor sends respondents to.', 'In PrimeBzr every vendor gets its own entry link per project. It ends in uid=xxxx where the vendor puts the respondent ID.', 'vendor-management'],
        'Respondent ID (RID / UID)' => ['The unique ID of one respondent in one survey.', 'The vendor adds its own ID to the entry link. PrimeBzr keeps it and passes a separate ID to the client survey.', 'survey-redirects'],
        'CPI' => ['Cost per interview – the price paid for one complete.', 'CPI depends on the country, the audience, the incidence rate and the survey length.', 'project-management'],
        'IR (incidence rate)' => ['The share of respondents who qualify for the survey.', 'An IR of 20% means 2 in 10 people who start are eligible. A low IR usually means a higher CPI.', ''],
        'LOI (length of interview)' => ['How many minutes the survey takes on average.', 'Longer surveys usually cost more and see more drop-outs.', ''],
        'Target' => ['The number of respondents a survey link should receive.', 'In PrimeBzr new respondents go back as quota full when a link reaches its target.', 'project-management'],
        'Optimistic quota' => ['An extra number planned above the target.', 'Used to cover completes that the client may reject later during reconciliation.', 'project-management'],
        'Sample vendor' => ['A company that supplies respondents, often from its own panel.', 'Also called a sample supplier or panel partner.', 'vendor-management'],
        'Panel' => ['A group of people who agreed to take part in surveys.', 'Panel companies invite members to surveys that match their profile.', ''],
        'Fieldwork' => ['The phase in which respondents actually take the survey.', 'Fieldwork ends when all quotas are full or the deadline is reached.', 'project-management'],
        'Soft launch' => ['Opening a survey to a small number of respondents first.', 'Used to check the survey, the IR and the LOI before full launch.', ''],
        'Reconciliation' => ['Agreeing with the client which completes are accepted for payment.', 'The client sends a list of accepted or rejected IDs; PrimeBzr can search many IDs at once to check them.', 'live-reports'],
        'Completion rate' => ['Completes divided by all finished respondents.', 'PrimeBzr shows it on the leads page and per vendor as a quality signal.', 'live-reports'],
        'Speeder' => ['A respondent who answers far faster than possible.', 'Usually removed by the client\'s quality checks as a security terminate.', 'duplicate-protection'],
        'Straight-liner' => ['A respondent who gives the same answer to every question in a grid.', 'Another common reason for a security terminate.', 'duplicate-protection'],
        'Duplicate' => ['The same person entering the same survey more than once.', 'PrimeBzr stops repeat entries from the same IP on a project.', 'duplicate-protection'],
        'Drop-out' => ['A respondent who started but did not finish the survey.', 'In PrimeBzr these stay "in progress" because they never reached a redirect URL.', 'live-reports'],
    ];
}

/** Slug of a glossary term (for #anchors). */
function site_term_slug($term)
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($term)), '-');
}

/** Phrases that point a blog post to a feature page (first one is the strongest). */
function site_feature_keywords()
{
    return [
        'survey-redirects' => ['redirect (?:links?|URLs?)', 'redirects?', 'quota ?full', 'security terminate', 'end links?'],
        'vendor-management' => ['vendor management', '(?:sample|panel) (?:suppliers?|vendors?)', 'vendors?'],
        'project-management' => ['project management', 'survey projects?', 'project status'],
        'live-reports' => ['live (?:reports?|counts?)', 'real[- ]time (?:reports?|counts?|data)', 'completion rate', 'incidence rate', 'reporting'],
        'team-permissions' => ['permissions?', 'client access', 'team members?', 'access control'],
        'duplicate-protection' => ['duplicate (?:entries|responses|respondents|IPs?)', 'duplicates?', 'survey fraud', 'fraud(?:ulent)?'],
        'mobile-app' => ['mobile app', 'phone app', 'on (?:your|the) phone', 'mobile'],
    ];
}

/** The features a text talks about most, best first: [slug => score]. */
function site_features_in($text, $limit = 3)
{
    $text = ' ' . strip_tags((string) $text) . ' ';
    $score = [];
    foreach (site_feature_keywords() as $slug => $words) {
        $s = 0;
        foreach ($words as $i => $w) {
            $s += preg_match_all('/\b' . $w . '\b/i', $text) * ($i === 0 ? 3 : 1);
        }
        if ($s > 0) {
            $score[$slug] = $s;
        }
    }
    arsort($score);
    return array_slice($score, 0, $limit, true);
}

/**
 * Links the first mention of each feature in an article to its feature page.
 * Only plain text inside <p> or <li> is touched; links, headings and code are left alone.
 */
function site_link_features($html, $max = 4)
{
    $features = site_features();
    $keys = site_feature_keywords();
    $done = [];
    $parts = preg_split('/(<[^>]+>)/', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    $inText = 0;
    $skip = 0;
    foreach ($parts as $i => $part) {
        if ($part === '') {
            continue;
        }
        if ($part[0] === '<') {
            if (preg_match('#^<(/?)(p|li|a|h[1-6]|code|pre|script|style|button|figcaption|strong|b)\b#i', $part, $t)) {
                $tag = strtolower($t[2]);
                $d = $t[1] === '/' ? -1 : 1;
                if ($tag === 'p' || $tag === 'li') {
                    $inText = max(0, $inText + $d);
                } elseif ($tag !== 'strong' && $tag !== 'b') {
                    $skip = max(0, $skip + $d);
                }
            }
            continue;
        }
        if (!$inText || $skip || count($done) >= $max) {
            continue;
        }
        foreach ($keys as $slug => $words) {
            if (isset($done[$slug]) || count($done) >= $max || !isset($features[$slug])) {
                continue;
            }
            $re = '/\b(' . implode('|', $words) . ')\b/i';
            if (preg_match($re, $part, $m, PREG_OFFSET_CAPTURE)) {
                $url = main_url() . '/features/' . $slug;
                $link = '<a href="' . e($url) . '" class="pb-flink" title="' . e($features[$slug]['name']) . '">' . $m[1][0] . '</a>';
                // Split so a later feature never matches inside this new link.
                $parts[$i] = substr($part, 0, $m[1][1]) . "\x01" . count($done) . "\x02" . substr($part, $m[1][1] + strlen($m[1][0]));
                $done[$slug] = $link;
                $part = $parts[$i];
            }
        }
    }
    $out = implode('', $parts);
    $n = 0;
    foreach ($done as $link) {
        $out = str_replace("\x01" . $n . "\x02", $link, $out);
        $n++;
    }
    return $out;
}
