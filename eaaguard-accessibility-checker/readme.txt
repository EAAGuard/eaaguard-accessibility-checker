=== EAAGuard Accessibility Checker ===
Contributors: eaaguard
Tags: accessibility, wcag, eaa, woocommerce, accessibility checker
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See the accessibility problems of your website in the admin area and open the editor of the page. Needs a paid EAAGuard plan.

== Description ==

**This plugin needs an EAAGuard account with a paid plan (Starter, Pro or Business).** The plugin itself is free. The scans run on the EAAGuard servers, and the plugin shows the results. Without a paid plan it only shows examples of what you would see.

EAAGuard opens the pages of your website in a real browser, once as wide as a computer screen and once as wide as a phone, and checks them with axe-core against WCAG. The scan is repeated on a schedule, so you notice when a theme update or a new page brings a problem back.

= What you see in WordPress =

* The figures of the latest scan: critical, serious, moderate and minor problems.
* The list of problems, the most serious first. Places with the same cause are grouped together.
* For each place the page, the element, its code and what to change.
* The link "Edit this page" for posts, pages and WooCommerce products.
* A note when a problem is on every checked page, because then it is probably in the theme.
* The date of the next scan, and a button to start one yourself.
* The draft of your accessibility statement, which you can turn into a page.

= What it does not do =

The plugin changes nothing on your website by itself. It adds no toolbar for visitors and no script to your pages. You repair the problems in the editor, in the theme or in the plugin they come from.

An automatic check finds only the problems that can be detected in the code. A result without problems does not mean that the website complies with the European Accessibility Act or with WCAG.

= External service =

The plugin gets the results from EAAGuard, https://eaaguard.com. It sends nothing before you press "Connect".

* When you press "Connect", it sends the address of the website and of the page of the plugin in your admin area, and your browser opens EAAGuard. After you have allowed the connection there, the plugin receives a key for this one website.
* EAAGuard then reads one small file from your website to check that the website is yours.
* When you open the page of the plugin or the dashboard, it fetches the results from EAAGuard. They are kept for 15 minutes, or for 30 seconds while a scan is running.
* It also contacts EAAGuard when you press a button to start a scan, to create a page from the draft of the statement or to disconnect.

It sends no data about your visitors, customers or orders, and visitors who open your pages cause no requests to EAAGuard.

[Terms of Service](https://eaaguard.com/legal/tos/), [Privacy Policy](https://eaaguard.com/legal/privacy/)

== Installation ==

1. Install and activate the plugin.
2. Open EAAGuard in the menu of the admin area and press "Connect".
3. Sign in at EAAGuard or create an account. Choose a paid plan if you have none.
4. Allow the connection. You are back in WordPress and can start the first scan.

The website has to use HTTPS, and EAAGuard has to be able to reach it from the internet.

== Frequently Asked Questions ==

= Is the plugin free? =

The plugin is, but the service behind it is paid: you need the EAAGuard plan Starter, Pro or Business. The prices are on https://eaaguard.com/compare/.

= Does it repair my website? =

No. It shows what is wrong and where, and links to the editor. You make the change yourself, because a script on top of a page does not remove the barrier in its code.

= Does it make my website comply with the European Accessibility Act? =

No software can do that. The scan finds what can be detected in the code. A person has to judge the rest, for example whether a description fits its picture.

= Does it slow down my website? =

No. The plugin loads nothing for visitors. It contacts EAAGuard only from its own page and from the dashboard.

= Can I use it for a copy of my website? =

A copy at another address does not use the key of the original. To scan the copy too, connect it separately.

= What happens when I delete the plugin? =

The key stops working, and everything the plugin has stored is removed. Pages you created from the draft of the statement stay, and so do the results in your EAAGuard account.

= In which languages is it available? =

In English, German, French, Spanish, Italian and Dutch.

== Screenshots ==

1. The latest scan in figures and the list of problems.
2. One problem with its places and the links to the editor.
3. The page before you connect, with examples.

== Changelog ==

= 1.0.0 =
* First version.
