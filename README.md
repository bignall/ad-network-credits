# Ad Network Credits

An add-on for [Ad Network](https://github.com/bignall/ad-network). Members earn credits, spend
them to run their ads, and show each other's ads on their own websites (the exchange).

Until Ad Network 0.25.0 these features were part of Ad Network itself. They moved here to keep Ad
Network simple for sites that only run their own ads.

## Requirements

- **Ad Network 0.26.0 or later**, active. Without it the add-on does nothing except show a notice
  saying what it needs.
- **Tracking turned on in Ad Network** for spending, earning from ads on members' posts, and the
  exchange: views and clicks are what's charged and paid. Turn it on with
  `define( 'ADN_FEATURES', 'tracking,stats' );` in `wp-config.php`, then deactivate and activate
  Ad Network once so its tables are created.
- Members (the Advertiser role) and the review queue are Ad Network's own, and the add-on builds on
  them.

## Coming from Ad Network 0.24.0 or earlier

Nothing is lost and nothing needs converting. The add-on uses the same database tables
(`{prefix}adn_ledger`, `{prefix}adn_exchange_sites`), options, user and ad meta, cron hooks and
exchange addresses (`/wp-json/adn/v1/exchange/…`) that Ad Network used.

The one thing that moves is the settings. They were part of Ad Network's `adn_settings`; the add-on
keeps them in its own option (`adn_credits_settings`). The first time the add-on runs, it takes them
from what Ad Network 0.25.0 put aside (`adn_credits_carryover`), or straight from `adn_settings` if
Ad Network hasn't been updated yet. It doesn't matter which plugin is installed or updated first.

Partner sites that joined an exchange keep working without joining again, whichever version they
joined with.

## Where things are

- **Ads → Credits:** balances, history, giving and taking, partner sites and members' budgets (as
  before).
- **Ads → Credits Settings:** the Credits tab (the name, earning, spending, the allowance,
  uninstall) and the Exchange tab. The page is named after what credits are called, so with
  "points" it's **Ads → Points Settings**.

## Credits

Members hold credits, earn them and spend them on their ads. (Built into Ad Network 0.21.0 to
0.24.0.)

- **The ledger.** Every change is a row in its own table (`{prefix}adn_ledger`): who, how much,
  the balance after it, what kind of change, a note, who made it and when. Rows are never edited
  or deleted, so the history always adds up. The latest balance is also kept in user meta
  (`_adn_credits`) for showing it cheaply.
- **Never below zero.** Taking more than a member has is refused. On **Ads → Credits** an
  administrator can tick **Allow taking the balance below zero** to do it anyway; a negative
  balance can then only go up. Credits don't expire.
- **Ads → Credits** (administrators): give or take credits with a note the member sees, give
  every member the same amount, every member's balance with a total, and the full history or one
  member's. Automatic entries show "Automatic" as who made them.
- **What members see.** Their balance in the admin bar (on the site too), a **Your credits** box
  at the top of their Dashboard, and **Ads → Credits** with their balance and history.
- **The name.** "Credits" unless renamed under **Ads → Credits Settings** ("points", "coins"...),
  with a word for one of them. Every screen uses the name.
- **Earning from activity** (amounts under **Ads → Credits Settings**; 0 turns one off). Only
  members earn; editors and administrators don't.
  - **Becoming a member:** once, when someone gets the Advertiser role or a ticked role.
  - **Daily visit:** the first time a member is on the site or in wp-admin each day (site time).
  - **Approved comment:** Pulse Question answers included. Taken back if the comment is
    unapproved, marked spam, trashed or deleted.
  - **Published post:** the first time a member's post is published. Taken back if it's trashed.
  - **Daily limit:** the most visits, comments and posts together can earn one member in a day.
  - Taking back never takes a balance below zero.
- **Earning from ads on their posts** (needs tracking). An amount per 1,000 views and per click of
  ads on posts a member wrote, added up every hour (`adn_credits_hourly`) into one entry per
  member, with fractions of a credit carried over. Views by the post's author, and of the author's
  own ads, don't count. Counting starts when the setting is first used, not from old views.
- **Allowance.** Every member gets an amount every day, week, month, year or number of days, at
  the start of each period (midnight; the first day of the week; the 1st; 1 January). The first
  payment is at the start of the next period after the allowance is set or changed; a missed one
  is paid once. The settings show the next payment.
- **Give to everyone.** On **Ads → Credits**, give every member the same amount with one note.
- **Spending.** Members' ads pay a site-wide price per 1,000 views and per click (**Ads → Credits
  Settings**). Ads by editors and administrators are free; with both prices at 0 members' ads are
  free too.
  - **Counting:** each view or click adds its price, in thousandths of a credit, to what the ad and
    the member owe (single SQL updates, so busy pages lose none).
  - **Billing:** every hour, each ad's whole credits owed become one ledger entry ("“Spring sale”:
    1,240 views, 3 clicks"), fractions carried over. A charge never takes a balance below zero;
    what can't be paid is let go.
  - **Pausing:** an ad isn't served while its member has nothing left (balance less what's owed),
    while it has spent its daily budget (until midnight) or its total budget, or, with prices set,
    while tracking is off ("Waiting for tracking"). It's checked every time ads are picked, so
    pausing and starting again are immediate. The Ads list shows why an ad is paused.
  - **Budgets:** members set a daily and a total budget per ad under **Ads → Credits → Ads and
    budgets** (administrators can for any member). Budgets aren't reviewed and apply at once.
  - **Emails:** once when a member's balance falls below the warning level, and once when their
    ads pause for lack of credits; each can come again after the balance goes back up.
  - **Sharing:** members' ads are left out of the ads feed shared with other sites.
- **For developers.** Add an entry from your own code:

  ```php
  use AdNetworkCredits\Credits\Ledger;

  $id = Ledger::record( $user_id, 25, 'my_bonus', 'Welcome bonus' ); // WP_Error if refused.
  $balance = Ledger::balance( $user_id );
  ```

  Name your kind with the `adn_ledger_kinds` filter, and react to new entries with the
  `adn_ledger_recorded` action.

## The exchange

A site can run an exchange: members' own websites show members' ads and earn a share of
what the advertisers pay. The site that runs it is the **hub**; members' websites are **partners**.

Only the hub needs this add-on. Showing an exchange's ads is part of Ad Network itself (0.26.0), so
partner sites don't deal with credits at all: the hub counts, charges and pays.

- **On the hub:** **Ads → Credits Settings → Exchange → Run an exchange on this site**, and the share
  partners earn (70% by default). It needs tracking: the hub counts every view and click itself.
- **Adding a website:** a member adds it under **Ads → Credits → Your sites in the exchange** and
  gets a key, shown once (only a hash is kept). Administrators can add and remove members' sites
  from the member's page there.
- **Joining:** on the partner site, **Ads → Settings → Exchange** in Ad Network 0.26.0 or later
  (or 0.24.0; on 0.25.0 it was in this add-on's settings): the hub's address and the key. Saving sends the key to the hub once
  (`POST /wp-json/adn/v1/exchange/join`, key in `X-ADN-Key`); the hub checks it and that the
  partner's address matches the one the key was made for.
- **Which ads:** members' ads marked **Also show** under Ads → Credits → Ads and budgets. They pay
  the same prices on partner sites, from the same budgets, and pause the same way. A member's own
  ads also go on their own partner site, **free**: nothing is charged for them there, the site earns
  nothing from them, and they show even when the member is out of credits or over budget. Not
  shown on partners: HTML ads with third-party code, and ads
  limited by "Only show on" targeting (that's about the hub's pages; phones-or-desktops still
  applies). Ads by editors and administrators aren't in the exchange.
- **Showing:** the partner's loader asks the hub (`POST /wp-json/adn/v1/exchange/serve`, by size
  only; an "Any size" spot takes an exchange ad of any size) for spots the partner has no ad for, and, with **Exchange ads in N% of spots**, for that
  share of spots first; a spot either side leaves empty asks the other. The hub only answers
  browsers on the partner's own address (their `Origin`), records each serve as placement `x:{site}`,
  and the ad reports its view and click to the hub. Partners count and store nothing.
- **Paying:** each view or click of an exchange ad charges the advertiser as usual and adds the
  partner's share (in thousandths of a credit, rounded down) to what its site is owed. Every hour
  each site's whole credits become one entry in its member's history ("My blog: 1,240 views, 3
  clicks"), fractions carried over. Removing a site pays what it's owed first.

## How it plugs into Ad Network

It uses Ad Network's hooks:

| Hook | What the add-on does with it |
| --- | --- |
| `adn_servable_ads` | Holds back members' ads that can't pay now (out of credits, budget spent, waiting for tracking) |
| `adn_feed_ad_ids` | Leaves members' ads out of the sharing feed |
| `adn_event_recorded` | Charges for views and clicks, and adds partner sites' shares |
| `adn_ready` | Starts the add-on after Ad Network |

It also calls these Ad Network classes directly: `Ads`, `Members`, `Features`, `Review`, `Caps`,
`Rest`, `Schedule`, `Sizes`, `Targeting`, `Serving\Selector`, `Serving\Renderer`,
`Tracking\Events`, `Tracking\Tokens` and `Admin\SettingsPage::url()`.

## Hooks

| Hook | Type | Purpose |
| --- | --- | --- |
| `adn_ledger_kinds` | filter | Labels of credit ledger entry kinds (`kind => label`) |
| `adn_ledger_recorded` | action | A credit ledger entry was saved (`$row`: id, user_id, amount, balance, kind, ref_id, note, by_user, created_at) |
| `adn_credits_ready` | action | The add-on has started (after its requirements pass) |

## Uninstalling

Deleting the add-on keeps all its data unless **Ads → Credits Settings → Uninstall** is ticked.
With it ticked, balances, history, partner sites, budgets and the add-on's settings are deleted.
Ad Network's own ads and settings are never touched.

## Roadmap

| Version | Scope | Status |
| --- | --- | --- |
| 1.0.0 | Credits, earning, spending and the exchange, moved from Ad Network 0.24.0 unchanged | Done |
| 1.1.0 | Showing exchange ads moves to Ad Network 0.26.0 (partners need no add-on); a member's own ads on their own partner site, free; "Any size" spots filled from the exchange | **Done** |
| 2.0.0 | Buying credits and placements (Ad Network's old phase 5) | Planned |

## Development

```bash
composer install
composer test
```

The unit tests load Ad Network's classes from a checkout next to this one (`../ad-network`, with
`composer install` run there). Set `ADN_PATH` to use one somewhere else.

Pushing a tag such as `v1.0.0` that matches the `Version:` header builds the zip and publishes a
GitHub release with it attached. Release notes come from `release-notes/<tag>.md`.
