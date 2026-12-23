=== Ad Network Credits ===
Contributors: bignall
Tags: ads, credits, points, ad exchange, advertising
Requires at least: 6.4
Tested up to: 6.9
Requires PHP: 8.1
Requires Plugins: ad-network
Stable tag: 1.1.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Credits and an ad exchange for Ad Network: members earn credits, spend them to run their ads, and show each other's ads on their own websites.

== Description ==

An add-on for Ad Network 0.26.0 or later.

* Credits: every member has a balance and a full history. Call them whatever you like (points, coins...).
* Earning: for becoming a member, daily visits, approved comments, published posts and ads seen on their posts, plus an allowance every day, week, month, year or number of days, and gifts from you.
* Spending: members' ads pay per 1,000 views and per click, with daily and total budgets. An ad pauses by itself when its member runs out or it has spent its budget, and members get an email.
* The exchange: members add their own websites, which show members' ads and earn a share of what the advertisers pay. Only the site running the exchange needs this add-on: partner sites show its ads with Ad Network alone.

Spending, earning from ads and the exchange need Ad Network's tracking turned on.

Coming from Ad Network 0.24.0 or earlier, where these were built in? Nothing is lost: the add-on picks up your balances, history, budgets, partner sites and settings when it's activated.

== Changelog ==

= 1.1.1 =
* Fixed: when Ad Network was missing or too old, sites that show debug messages printed a notice on every page, which could stop redirects such as cloaked links from working.

= 1.1.0 =
* Partner sites no longer need this add-on: showing ads from an exchange is part of Ad Network 0.26.0, under Ads → Settings → Exchange. This add-on now only runs exchanges. Needs Ad Network 0.26.0.
* A member's own ads now also show on their own partner site, free: nothing is charged and the site earns nothing from them.
* "Any size" ad spots on partner sites now get exchange ads.

= 1.0.0 =
* First release: credits, earning, spending and the exchange, moved out of Ad Network 0.24.0 and working as they did there.
* The settings are on their own page, Ads → Credits Settings (named after what credits are called).
* Picks up everything from Ad Network 0.24.0 or earlier when activated: balances, history, budgets, partner sites and settings.
* A new option to delete all credits data when the add-on is deleted (off by default).
