=== Prostyle Cookie Banner ===
Contributors: prostylemedia
Tags: cookie banner, cookie consent, gdpr, dsgvo, consent mode
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.7.20
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cookie consent that blocks first and asks later: scripts, iframes and fonts of third parties wait until your visitors agree.

== Description ==

Prostyle Cookie Banner works from the first page view. It holds back scripts, iframes and fonts of third parties and the tracking pixels of known services **before** they load, and only releases them when a visitor agrees. Scripts and iframes from servers that are not on its list stay blocked as well, until you decide about them.

= What it does =

* **Blocks before consent:** scripts, iframes and stylesheets of third parties and the tracking pixels of known services are held back in the page code, not only hidden. Images from unknown servers are listed in the site check so you can decide about them.
* **Live guard:** services that themes or plugins add later with JavaScript are held back as well.
* **Placeholders:** YouTube, Vimeo, Google Maps and other embeds show a friendly placeholder with a "Load" button.
* **Equal choice:** "Accept all" and "Reject all" have the same size and position; the settings are one click away. Visitors choose every category on their own.
* **Change of mind:** a small cookie icon lets visitors change or withdraw their choice at any time.
* **Google Consent Mode v2** and Microsoft UET consent are set for you.
* **Consent records:** every choice is stored on your own server, with a shortened IP address only if you want it. You can download all records as a CSV file at any time.
* **Four languages:** German, English, French and Spanish, matched to the visitor's browser, or one fixed language of your choice.
* **Your own texts:** change the heading and text of the banner for every language, with a live preview.
* **Site check:** the plugin checks your pages and lists the services it found, with provider, country and cookies.
* **Your decision on unknown servers:** classify a server as a service that needs consent (name, provider, purpose, country and category, shown in the banner), allow it because your site needs it, or keep it blocked. Services can be moved to other categories, and cookies set before consent can be marked essential.
* **Setup in two minutes:** an assistant walks you through the check, the services and your legal pages.
* **No emoji script from WordPress.org:** while the banner is live, WordPress' emoji script (which loads images from s.w.org) is switched off. You can switch it on again under Advanced.
* **Support package:** one ZIP file with everything that helps when something does not work. No visitor data, no passwords.

= Optional credit =

During setup the plugin asks whether you would like to show the logo and name "Prostyle Cookie Banner" in your banner, linked to prostylecookiebanner.de. This is **off by default** and only appears if you switch it on (Settings › "Show Prostyle Cookie Banner in the banner").

= Please note =

The plugin is a technical tool and does not give legal advice. No plugin can make a website compliant on its own. Which services your website may use, and what your privacy policy has to say, depends on your website; if in doubt, ask a lawyer or your data protection officer.

= Privacy =

The plugin does not send data about your site or your visitors to Prostylemedia or anybody else. Consent records stay in your WordPress database.

== External services ==

This plugin does not rely on any external service and needs no account.

* **Lists of known services:** the code contains host names of well-known third parties (for example googletagmanager.com, connect.facebook.net, youtube.com, maps.googleapis.com, fonts.googleapis.com, gravatar.com). They are only used to recognise these services in your pages and hold them back until a visitor agrees. The plugin never loads anything from these hosts itself. Links to their privacy policies are shown to your visitors in the banner settings.
* **Site check:** when you start the check, your server requests pages of your own website, like the loopback requests of WordPress' own Site Health. No other server is contacted.
* **Links:** the dashboard links to prostylemedia.de (the author) and to the support forum on wordpress.org. Your visitors only see a link to prostylecookiebanner.de if you turn on the optional credit.
* **Page caches:** after changes, and when you click "Empty cache", the plugin asks the cache plugins installed on your site (for example WP Rocket, LiteSpeed Cache or the Cloudflare plugin) to empty their cache through their own functions. Whether such a plugin then contacts its own service is up to that plugin and its terms.

== Source code ==

All JavaScript and CSS files in this plugin are human-readable source code. Nothing is minified, compiled or bundled, so there is nothing to rebuild. You can read and change every file directly in the plugin folder.

== Installation ==

1. Install the plugin under Plugins › Add New Plugin and activate it.
2. Open "Cookie Banner" in the menu and start the setup assistant. It checks your pages, shows the services it found and asks for your legal pages.
3. Click "Go live". The banner is now active on your website.

== Frequently Asked Questions ==

= Does the banner block Google Analytics and Google Fonts before consent? =

Yes. Analytics, Tag Manager, Ads, Facebook Pixel, YouTube, Maps, Google Fonts linked in your pages and many more are recognised and wait for consent. Scripts and iframes from unknown servers are blocked, too.

= Does it work with page caches? =

Yes. The banner is the same for every visitor and the choice is stored in the visitor's browser, so cached pages work. After changes the plugin empties common page caches for you.

= Can I change the texts and the language? =

Yes. Under "Texts" you change the heading and text of the banner for each language and choose whether the banner follows the visitor's browser or always shows one language.

== Screenshots ==

1. The banner on a website, bottom left: equal buttons for "Reject all" and "Accept all".
2. The settings window: visitors choose every category on their own.
3. Overview in the dashboard: what is protected and what is left to do.
4. Services found on the website, with provider, country and cookies.
5. Texts: your own heading and text for every language, with a live preview.

== Credits ==

The icons in the dashboard and the banner are from [Lucide](https://lucide.dev) (ISC License; partly Feather, MIT License). The full texts of both are in assets/icons-license.txt.

== Changelog ==

= 0.7.20 =
* First release.
