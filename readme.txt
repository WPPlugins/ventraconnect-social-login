=== VentraConnect Social Login ===
Contributors: fahdaslam, wpventra
Tags: social login, OTP login, login with google, oauth login, passwordless login
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One-click login for WordPress with 15+ social networks - Google, Facebook, X, LinkedIn, Reddit, Discord, and more.

== Description ==

VentraConnect Social Login lets your visitors register and log in to your WordPress site using their existing social accounts (Google, Facebook, X, LinkedIn, Discord, Reddit, etc.) instead of creating yet another username and password.

Instead of forcing users through long registration forms, they can sign up or sign in with a single click using familiar providers. This reduces friction, improves conversion rates, and gives your site a modern SaaS-style login experience.

The free plugin works out-of-the-box with the default WordPress login and registration forms, supports 15+ providers, account linking, profile sync, and includes **new account guardrails** plus **email notifications** when a new account is created via social login.

Integrations with popular plugins (WooCommerce, LMS, and membership plugins), passwordless login (Magic Link & OTP), strict passwordless modes, analytics, and advanced redirect rules are available in the **VentraConnect Social Login Pro** add-on.

| [Setup](https://wpventra.com/docs/what-is-ventraconnect-social-login) | [Docs](https://wpventra.com/docs/) | [Pro Addon](https://wpventra.com/pricing/) |

Social login allows your visitors to log in and register with popular social media accounts using beautiful, theme-friendly buttons. No CSS knowledge is needed.

VentraConnect follows official OAuth standards and connects directly to each provider. There is no third-party tracking and no external servers involved.

== Why use social login on WordPress? ==

* Reduce login friction and abandoned registrations
* Increase successful sign ups and return visits
* Improve security by eliminating weak passwords
* Match modern SaaS-style authentication experiences

== What’s new in the latest version? ==

* **New account guardrails** – Global rule to allow or block new user account creation from the default WordPress login/registration screens when using social login.
* **Email notifications** – Optional emails to both the user and the site admin when a new account is created via social login.
* **UI updates** – Cleaner settings UI and minor layout tweaks for a smoother setup experience.

== Core Features ==

=== 15+ Social Login Providers ===

* Google
* Facebook
* X
* Microsoft
* GitHub
* LinkedIn
* Discord
* Slack
* Twitch
* Spotify
* Reddit
* TikTok
* Amazon
* Yahoo
* WordPress.com
* LINE

More providers are added regularly.

=== WordPress Login and Registration Integration ===

* Works with default WordPress login and registration forms
* Enable or disable providers individually
* Show or hide buttons per form
* Global guardrail rule to allow or block new account creation on the core WordPress login/registration screens

=== Shortcode Support ===

* Add social login buttons anywhere
* Works with custom pages and page builders

=== Account Linking ===

* Link multiple social accounts to a single WordPress user
* Users can unlink providers from their profile

=== Profile Sync ===

* Optionally sync name and avatar from the social provider

=== Button Styles ===

* Light
* Dark
* Minimal (icon plus text)

Designed to work consistently across WordPress themes.

=== Role Friendly ===

* Compatible with standard WordPress user roles
* No role overrides or forced permissions

=== Notifications ===

* Optional email notification to the user when a new account is created via social login
* Optional email notification to the site admin when a new account is created via social login

=== Diagnostics and Logging ===

* Built-in tools to help debug OAuth and login issues

=== Translation Ready ===

* Fully translatable
* Text domain: ventraconnect-social-login

== Designed for Real-World WordPress Sites ==

VentraConnect is built to scale beyond basic social login.

The free version focuses on clean and reliable social authentication, account creation guardrails, and basic notifications.

An optional **VentraConnect Social Login Pro** add-on is available separately for sites that need deeper control and integrations, including:

* Passwordless login using Magic Link and one-time passwords (OTP)
* Advanced passwordless modes (recommended vs strict)
* WooCommerce login and checkout integration
* LMS and membership integrations (e.g. LearnDash, MemberPress, and others)
* Advanced redirect rules and security-focused redirect handling
* Analytics and login insights
* Additional diagnostic tools and logging

You can start simple with the free plugin and add Pro later without switching to a different social login solution.

Learn more at: https://wpventra.com/

== Installation ==

1. Upload the `ventraconnect-social-login` folder to `/wp-content/plugins/`.
2. Activate the plugin.
3. Go to **VentraConnect Social Login** in the WordPress admin.
4. Choose a provider (e.g., Google or Facebook) and add your OAuth credentials.
5. Save changes – social login buttons will appear on the WordPress login and registration screens.

== Frequently Asked Questions ==

= Is VentraConnect Social Login secure? =

Yes. VentraConnect uses official OAuth authentication flows provided by each social network. User credentials are never shared with or stored by your WordPress site. Authentication is handled directly by the provider, and only basic profile data is returned after successful login.

= Does this plugin replace passwords completely? =

No. Social login is optional. Users can continue to log in using their WordPress username and password unless you choose to enforce stricter rules using your own configuration or the Pro add-on.

= Does it work with existing WordPress users? =

Yes. If a user logs in with a social account that matches an existing email address, the social account is linked to that user automatically and no duplicate account is created.

= Does it create new user accounts? =

By default, yes. If the email address does not already exist, a new WordPress user account is created automatically using the social provider profile data.

You can also use the **new account guardrails** to globally allow or block new user creation from the core WordPress login/registration screens when using social login. This makes it easier to prevent unwanted signups on those default screens if you prefer to use a dedicated registration flow.

= What data is stored from social providers? =

Only the provider user ID, name, email address, and avatar URL are stored. No access tokens or passwords are saved. Site owners can output a privacy notice using the `ventraconnect_sl_privacy_notice_html` filter.

= Where do I get OAuth credentials? =

Links to provider developer consoles are available in the plugin settings.

The plugin automatically generates the correct callback URL using WordPress `admin-ajax.php`. On a typical site it will look similar to:

`https://example.com/wp-admin/admin-ajax.php?action=ventraconnect_sl_oauth_callback&provider=PROVIDER`

You should always copy the callback URL shown in the plugin settings instead of hardcoding it.

= Will this slow down my site? =

No. Social login buttons are only loaded where they are displayed, and OAuth requests are made directly between your site and the provider only during login.

= Do you offer a Pro version? =

Yes. VentraConnect Social Login Pro is an optional add-on built for sites that need passwordless login (Magic Link and OTP), deeper integrations (WooCommerce, LMS, membership plugins), advanced redirect control, and analytics.

The free plugin remains fully functional on its own. Pro is not required, but it lets you extend the same social login foundation instead of switching to a different plugin later.

More details: https://wpventra.com/

== External Services ==

VentraConnect Social Login is an OAuth client only.

During login:

1. The user is redirected to the selected provider such as Google or Facebook.
2. The provider authenticates the user.
3. The provider returns an authorization token to your site.
4. VentraConnect retrieves basic profile data:
   * Provider user ID
   * Email address
   * Display name
   * Avatar URL

No user data is sent to or stored on servers owned by the plugin author.
All communication happens directly between your WordPress site and the provider official APIs.

== Provider Domains Used ==

Google  
accounts.google.com  
oauth2.googleapis.com  
people.googleapis.com  

Facebook  
graph.facebook.com  

Microsoft  
login.microsoftonline.com  
graph.microsoft.com  

TikTok  
open.tiktokapis.com  

Reddit  
www.reddit.com  
oauth.reddit.com  

LINE  
access.line.me  
api.line.me  

Slack  
slack.com  

Discord  
discord.com  

Twitch  
id.twitch.tv  
api.twitch.tv  

GitHub  
github.com  
api.github.com  

Amazon  
www.amazon.com  
api.amazon.com  

Yahoo  
api.login.yahoo.com  

WordPress.com  
public-api.wordpress.com  

LinkedIn  
www.linkedin.com  
api.linkedin.com  

Each provider has its own Terms of Service and Privacy Policy. You are responsible for complying with those terms when enabling a provider.

== Screenshots ==

1. Login form with multiple social login button themes (Light, Dark, Minimal).
2. Compact icon-only layout showing 15+ social providers.
3. General plugin settings: login, registration and redirect options.
4. Providers settings screen to enable and configure social providers.

== Changelog ==

= 1.0.3 =
* New: Account guardrail option to allow or block new user creation on core WordPress login/registration screens when using social login.
* New: Email notifications for admin and user when a new account is created via social login.
* Tweak: UI and settings layout improvements in the admin.
* Tweak: Confirmed compatibility with WordPress 6.9.

= 1.0.2 =
* Fix: Prevent rare "Class VentraConnect\SocialLogin\Providers\Facebook not found" fatal on some hosting environments.

= 1.0.1 =
* Fix: Shortcode `redirect_to` parameter is now respected and no longer overridden by the global redirect setting.
* Fix: Default login vs registration redirect URLs are applied correctly after social login.
* Fix: Redirects are now more reliable when HOME/SITEURL or www/non-www hosts differ.
* Tweak: Hardened OAuth callback/state handling to make popup and REST-based flows more robust.

= 1.0.0 =
* Initial release.
