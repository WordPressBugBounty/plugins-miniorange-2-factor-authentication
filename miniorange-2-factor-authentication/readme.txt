=== 2FA (Two-factor authentication) for WP - Google Authenticator & Passkey ===
Contributors: twofactor, twofactorauthentication, hsn97, cyberlord92
Tags: 2fa, two factor authentication, authenticator, 2-factor authentication, google authenticator
Requires at least: 5.3.0
Tested up to: 7.1
Requires PHP: 7.0
Stable tag: 6.7.2
License: Expat
License URI: https://plugins.miniorange.com/mit-license

WordPress two-factor (2FA) authentication with Google Authenticator, Passkey, Email/SMS OTP, Push Notification. Free for unlimited users.

== Description ==

### WordPress 2FA: The Complete Two-Factor Authentication Plugin

**WordPress 2FA in minutes: miniOrange 2FA adds two-factor authentication to your login page.** After entering a password, each user confirms it's really them with a second step: a passkey, a 6-digit code from Google Authenticator, or a one-time passcode (OTP) sent by email, SMS, or WhatsApp. A leaked, guessed, or phished password is no longer enough to get in.

The plugin is free for unlimited users. It works with WooCommerce, Elementor, Ultimate Member, and custom login forms, and lets you enforce 2-factor authentication for every user or only for selected roles. Use it as simple 2FA, or combine several methods for full multi-factor authentication (MFA).

### What's New in 6.7.2

- **Minor security fixes.** Recommended update.
- **Fixed valid Authenticator App codes being rejected** for users who set up the app before 6.7.0. If the server clock is off, setup now says so instead of rejecting the code.
- **Passwordless "Log in with a passkey" button** on the login form.
- **Exclude users or roles from 2FA** in Access Rules.
- **Unlock locked-out users, see each user's 2FA status, and reset 2FA in bulk** from the Users screen.
- Front-end 2FA setup now supports every free method, can email backup codes, and lets you choose where users go after setup.
- Email OTP can be used without a miniOrange account.
- Grace period: users see their deadline, and reminders can be shown as a dashboard notice instead of on the login page.
- The setup wizard now includes login method selection and setting up your own account.
- IP Blocking now works on sites behind a proxy or CDN, with a "My site is behind Cloudflare" option, and manual blocks apply to the whole site.
- "Send test email" button for email templates.
- Accessibility and translation improvements.

### Quick Links

<a href="https://plugins.miniorange.com/2-factor-authentication-for-wordpress-wp-2fa" target="_blank">Official Website</a> | <a href="https://plugins.miniorange.com/wordpress-two-factor-authentication-setup-guides" target="_blank">Setup Guides</a> | <a href="https://plugins.miniorange.com/2-factor-authentication-for-wordpress-wp-2fa#pricing" target="_blank">Plans & Pricing</a> | <a href="https://plugins.miniorange.com/2-factor-authentication-for-wordpress-wp-2fa#contact-form#demo-form" target="_blank">Book a Demo</a>

### Watch: WordPress 2FA Plugin Explained in Minutes

A quick overview of how this plugin adds two factor authentication to your WordPress login, and what it can do for your site.
[youtube https://youtu.be/rE-awZZt13Q]

### Key features of the WordPress 2FA plugin

* **Passkeys (Free)** – users sign in with Face ID, Touch ID, Windows Hello, Android biometrics, or a hardware security key. Passkeys are phishing-resistant and verified on your own site, with no external calls.
* **Google Authenticator (Free)** – time-based 6-digit codes from Google Authenticator, Microsoft Authenticator, Authy, LastPass Authenticator or any other TOTP app.
* **Email OTP, security questions and backup codes (Free)** – simple options for users who don't want an authenticator app, plus a way back in if a phone is lost.
* **SMS, WhatsApp and Telegram OTP (Premium)** – one-time codes delivered to the user's phone, with support for a custom SMS gateway.
* **Push notification and hardware tokens (Premium)** – approve a login with one tap, or use a dedicated hardware token.
* **Magic link login (Free)** – sign in with a one-time link sent by email instead of a password. Fully passwordless login with a passkey or one-time code is available on Premium.
* **Role-based 2FA policies (Free)** – require 2FA for all users or selected roles, set grace periods, and force setup at next login.
* **WooCommerce 2FA (Free)** – protect store staff and customer accounts on WooCommerce login and account pages.
* **Remember device (Free)** – after a successful 2FA login, the browser is remembered for 7 days. Per-login consent, custom expiry and device limits are available on Premium.
* **Login security (Free)** – limit login attempts, CAPTCHA, IP blocking, website hardening, and an option to disable XML-RPC. Custom login URL and geo-blocking are available on Premium.
* **Login reports and alerts (Free)** – recent logins, IP alerts and an activity digest email. Slack notifications and advanced reporting are available on Premium.
* **Built for teams and agencies (Premium)** – custom branding and white-labelling, multisite support and advanced reporting.

### Free passkey login

Many 2FA plugins limit free users or keep their strongest methods behind an upgrade. Here, passkeys and Google Authenticator are free for every user.
A passkey is stored on the user's device and only works on your domain, so it can't be entered on a fake login page or leaked in a data breach. Users register a passkey from their profile, then log in with a fingerprint, face scan or security key. Each user can register several passkeys, with backup codes as a fallback. Passkeys can be used as the second step after a password, or, on Premium, for fully passwordless login.

### Google Authenticator for WordPress

Google Authenticator is familiar to most users and works offline. Users scan a QR code in the app and enter the 6-digit code to confirm. From then on, each login asks for the current code.
Google Authenticator runs entirely on your site, with no calls to external services. Authenticator secrets are stored encrypted, and each code is accepted only once, so a code that has been seen or intercepted can't be reused.

### Designed for a smooth 2FA rollout

Rolling out 2-factor authentication shouldn't create a flood of support tickets. The plugin is built around how sites actually adopt 2FA:

1. A setup wizard guides you through choosing and testing your first method.
2. Require 2FA for administrators and editors first, with a grace period for each role.
3. When the grace period ends, choose whether to enforce setup or block the login.
4. Extend 2FA to more roles when you're ready.

If a user loses their phone, they can sign in with a backup code or the email verification recovery option, and administrators can reset any user's 2FA from the dashboard. The free Remember Device option reduces how often users are asked for a code on browsers they have already verified.

### Two-factor authentication for WooCommerce stores

Shop manager accounts can see orders, issue refunds and change prices, so they're the accounts most worth protecting. WooCommerce 2FA is free. The Quick Setup screen includes a "Protect Staff, Not Shoppers" preset that turns on 2FA for Administrator, Editor, Author and Shop Manager while leaving customers out, so checkout works exactly as before. You can add customers at any time.

### Integrations: WooCommerce, Elementor, Ultimate Member and more

Two-factor authentication works on the default WordPress login page and on the login forms of the plugins your site already uses. Integrations are included in the free version unless marked Premium:

* **WooCommerce** – login and My Account pages, for staff and customers
* **Elementor** – login forms built with Elementor
* **Ultimate Member** – member login pages
* **BuddyPress** – community site logins
* **Theme My Login** – themed login pages
* **LoginPress** – customized login pages
* **Gravity Forms (Premium)** – OTP verification on registration forms, added in version 6.6.0
* **Slack (Premium)** – alerts for login and security events
* **Custom login forms (Premium)** – 2FA on theme and custom-built login forms
* **Multisite (Premium)** – 2FA across a WordPress multisite network

The 2FA plugin is used by WooCommerce stores, membership websites, LMS platforms, enterprise portals, educational institutions, government websites and agencies managing client sites.

### Login security included

2FA protects against stolen passwords. These features, included in the free version unless marked Premium, reduce the attacks that reach your login page in the first place:

* Limit login attempts, with IP lockout after repeated failures
* Rate limiting of failed 2FA codes for each account
* CAPTCHA on the login form
* Option to disable XML-RPC
* IP/CIDR range blocking
* Custom login URL and geo-blocking (Premium)
* Custom redirects after login
* Network Security tab and an emergency kill switch

### Free vs Premium

**Free**

* Unlimited users
* Passkey (WebAuthn/FIDO2)
* Google Authenticator
* Email OTP
* Security questions
* Backup codes
* Magic link login
* Remember device for 7 days after a successful 2FA login
* Role-based 2FA policies, grace periods and setup wizard
* WooCommerce 2FA and "Protect Staff, Not Shoppers" preset
* Integrations with Elementor, Ultimate Member, BuddyPress, Theme My Login and LoginPress
* Login security: limit login attempts, CAPTCHA, IP blocking, website hardening
* Login reports, IP alerts and activity digest email

**Premium**

* Everything in Free
* SMS OTP, WhatsApp OTP and Telegram OTP
* Push Notification
* Hardware tokens
* Email verification link
* Passwordless login (passkey or OTP, no password)
* Advanced trusted devices: per-login consent, custom expiry and device limits
* Custom login URL and geo-blocking
* Slack alerts
* 2FA on custom login forms and OTP verification on registration forms, including Gravity Forms
* Custom SMS gateway
* Custom branding and white-labelling
* Multisite 2FA
* Advanced reporting

[Compare plans and pricing](https://plugins.miniorange.com/2-factor-authentication-for-wordpress-wp-2fa#pricing)

### Need help?

Ask in the [support forum](https://wordpress.org/support/plugin/miniorange-2-factor-authentication/), where our team responds quickly. For private or enterprise questions, email **mfasupport@xecurify.com** or use the Contact Support button inside the plugin.

* [Step-by-step setup guide](https://plugins.miniorange.com/step-by-step-guide-for-wordpress-2-factor-authentication)
* [Knowledge base and FAQs](https://faq.miniorange.com/)

### External services

Passkeys and authenticator apps such as Google Authenticator run entirely on your website. They make no external calls, and no data is sent to miniOrange when users log in with these methods.
When an administrator configures or a user uses SMS, WhatsApp, Telegram, email delivery through miniOrange, or Push Notification, the plugin connects to miniOrange's services to send or verify the one-time code or login request. These services are used only for the 2FA method that requires them.

* Terms of Use: https://www.miniorange.com/usecases/miniOrange_User_Agreement.pdf
* Privacy Policy: https://www.miniorange.com/privacypolicy

== Installation ==

1. In your WordPress dashboard, go to **Plugins > Add New**, search for "miniOrange 2FA" or "Two Factor Authentication", click **Install Now**, then **Activate**.
2. Open the miniOrange 2FA settings page from the dashboard.
3. Follow the setup wizard to choose a method, such as Passkey, Google Authenticator or Email OTP, and test it on your own account.
4. Choose which roles must use 2FA, set grace periods and backup methods, then turn on enforcement.
5. Optional: set up WooCommerce 2FA and Magic Link login.

== Frequently Asked Questions ==

= What is two-factor authentication in WordPress? =
Two-factor authentication (2FA) adds a second check after the password. Users verify their identity with something they have, such as a phone or security key, or something they are, such as a fingerprint. Someone who only knows the password can't log in.

= How do I add 2FA to WordPress? =
Install and activate the plugin, then follow the setup wizard. Choose a method, test it on your own account, and select the users or roles that must use 2FA.

= Is this WordPress 2FA plugin free? =
Yes. The free plan covers unlimited users with Passkey, Google Authenticator, Email OTP, security questions, backup codes, role-based policies, WooCommerce 2FA, remember device and magic link login. Premium adds SMS, WhatsApp, Telegram, push notifications, passwordless login, advanced trusted-device options, custom branding, and multisite support.

= Does it support Google Authenticator? =
Yes, for free. Users scan a QR code with the Google Authenticator app and enter the 6-digit code when they log in.

= Does it support Microsoft Authenticator, Authy, or LastPass Authenticator? =
Yes, for free. The authenticator app method uses standard time-based codes, so these apps work the same way as Google Authenticator.

= Does it support passkey login? =
Yes, for free. Passkeys use the WebAuthn/FIDO2 standard, so users can sign in with biometrics or a security key. Passkey login without a password is available on Premium.

= Can I require 2FA only for administrators? =
Yes, for free. Role-based policies let you require 2FA for administrators only, for any other role, or for all users.

= Can I require 2FA for WooCommerce staff without affecting checkout? =
Yes, for free. The "Protect Staff, Not Shoppers" preset on the Quick Setup screen turns on 2FA for Administrator, Editor, Author, and Shop Manager and leaves customers out. You can add customers manually.

= Does it support SMS, WhatsApp or Telegram OTP? =
Yes, on Premium. Users receive a one-time code by SMS, WhatsApp or Telegram to complete login.

= Does it support Push Notification authentication? =
Yes, on Premium. Users approve or deny the login request on their registered phone, with no code to type.

= Does it support passwordless login? =
Magic link login is free: users sign in with a one-time link sent by email. Passwordless login with a passkey or one-time code is available on Premium.

= Does this plugin limit login attempts? =
Yes, for free. Under Network Security > Limit Login Attempts, you can block an IP after a set number of failed attempts within a time window. Failed 2FA codes are also rate-limited for each account.

= What is the difference between 2FA and MFA? =
2FA uses exactly two factors, usually a password plus one more. Multi-factor authentication (MFA) uses two or more. The plugin supports both.

= Is my 2FA data sent to miniOrange's servers? =
Not for Passkey or authenticator apps, which run entirely on your site. SMS, WhatsApp, Telegram and Push Notification use miniOrange's services, because delivering the code requires it.

= I already use a security suite with 2FA. Should I switch? =
If you need more 2FA methods, role-based enforcement with grace periods, or WooCommerce staff protection, a dedicated 2FA plugin gives you more control. Turn off the 2FA feature in your other plugin so users aren't asked for two codes.

= How do I report a security vulnerability? =
Email mfasupport@xecurify.com with "Security" in the subject line rather than disclosing it publicly. Fixed security issues are listed in the changelog with the version that resolved them.

= I'm locked out because of 2FA. How do I get back in? =
First, use a backup code or the email verification recovery option. If neither works and you have FTP or file manager access, add the `MO2F_DISABLE_2FA_ENFORCEMENT` constant to `wp-config.php` above the "stop editing" line. This turns off 2FA enforcement for all users, and a banner in wp-admin reminds you to remove the line once you're back in.

== Screenshots ==
1. The WordPress 2FA dashboard, where you manage all two factor authentication methods.
2. Users set up Google Authenticator by scanning a QR code.
3. miniOrange account details.
4. Quick settings to require 2FA for selected user roles.
5. Reset a user's 2FA configuration if they lose their phone.
6. Custom 2FA email templates with your own branding (Premium).
7. SMS OTP setup for two-factor authentication (Premium).
8. Test any 2FA method on your own account before requiring it.

== Changelog ==

= 6.7.2 =
* Minor security fixes.
* Fixed: Valid Authenticator App codes rejected for users who set up the app before 6.7.0.
* Improvement: Authenticator App setup reports when the server clock is out of sync.
* Feature: Passwordless "Log in with a passkey" button on login forms.
* Feature: Exclude specific users or roles from 2FA in Access Rules.
* Feature: Unlock locked-out users, 2FA status column and bulk 2FA reset on the Users screen.
* Feature: Front-end 2FA setup for all free methods, backup codes by email, and a setting for where users go after setup.
* Feature: Email OTP without a miniOrange account.
* Feature: Grace period deadline shown to users, with an optional dashboard notice reminder style.
* Feature: Login methods and own-account setup steps in the setup wizard.
* Feature: "My site is behind Cloudflare" option for Trusted Reverse Proxy, plus IPv6 ranges.
* Feature: "Send test email" button for email templates.
* Fixed: IP Blocking not blocking visitors on sites behind a proxy or CDN; manual IP blocks now apply site-wide.
* Fixed: Expired 2FA login sessions now return to the login page.
* Fixed: Setup 2FA page offered methods that were turned off under login methods.
* Fixed: Reminder email link, reset on reactivation, and zero email quota handling.
* Improvement: Accessibility labels on the 2FA login popups and more translatable admin text.
* Improvement: Security question answers accept apostrophes and non-English letters.

= 6.7.1 =
* Minor security fixes.
* Feature: Optional setting to let users turn on two-factor authentication for themselves, with a "Turn off" option.
* Feature: `[mo2f_2fa_setup]` shortcode and WooCommerce My Account "Two-factor authentication" tab for front-end 2FA setup.
* Feature: Copy and Print buttons for backup codes.
* Feature: Admin notice when another two-factor plugin is active alongside this one.
* Improvement: Authenticator App secret key is always shown with a Copy button; new keys are 160-bit.
* Improvement: User profile shows the active 2FA method with a "Change method" button.
* Improvement: One-time code autofill support on the login code boxes; backup code option hidden while a lockout is active.
* Improvement: OTP emails fall back to WordPress mail if delivery through miniOrange fails.
* Improvement: Dashboard lists the available login methods by name and explains when login reporting is turned off.
* Fixed: Access Rules role selection could be lost when "Enable 2FA" was toggled just before saving.
* Fixed: WooCommerce My Account 2FA notice now reflects whether 2FA is already set up.
* Fixed: Broken Authenticator App icon and Test/Configure buttons on the Setup 2FA page.
* Fixed: "[object Object]" shown instead of a proper wait message when an account is temporarily locked out during Authenticator App setup or login.
* Improvement: Account lockout during login is now shown as a dedicated page instead of a message inside the login popup.
* Improvement: Added a fallback message if the Authenticator App QR code can't be generated or displayed, so the secret key is still reachable.
* Improvement: OTP input fields now bring up a numeric keypad on mobile.
* Improvement: Renamed "Google Authenticator" to "Authenticator App" in a few places, since the method also works with Authy, Microsoft Authenticator, and others.
* Fixed: Debug Logs Download and Delete actions looking in the wrong folder, so they always reported "file not found" even though the log existed.
* Improvement: Added more detailed debug logging across the Authenticator App setup/login flow for easier troubleshooting.

= 6.7.0 =
* New: Network Security tab, with Website Hardening (Security Headers, Force HTTPS, Hide WordPress Version, Disable Directory Listing, Block Code Execution in Uploads) and Trusted Reverse Proxy/CDN IP detection for IP Blocking and Automatic Lockout.
* New: Mixed Content Detection (Premium, All-Inclusive) preview under the Network Security tab.
* New: Emergency `wp-config.php` kill switch (`MO2F_DISABLE_2FA_ENFORCEMENT`) to disable 2FA enforcement site-wide if locked out.
* Security: Google Authenticator secrets are now encrypted at rest instead of stored in plain text.
* Fixed: A login-filter priority conflict that could let other plugins interfere with 2FA enforcement, plus a dead AJAX login code path.
* Fixed: A race condition in the failed-login attempt counter, missing guards around OTP timing/JSON decoding, and a fatal error in the Duo Security integration.
* Improvement: IP Blocking checks now run only on login/XML-RPC requests instead of every page load.
* Fixed: Several untranslatable strings on the 2FA OTP challenge popup.
* Fixed: A fatal error on sites where another plugin/theme already declared `mo2f_mail_tem()`.
* Improvement: Grouped the Role-Based Method Selection (Premium) upsell with the other premium method tiles.

= 6.6.1 =
* Minor security fixes.

= 6.6.0 =
* New: Custom Login URL -- change wp-login.php to a custom slug, with a loopback check before saving so a bad slug can't lock you out. (Premium)
* New: Country/Region (Geo) Blocking -- block or allow logins by visitor country. (Premium, Starter plan+)
* New: Slack Alerts -- webhook notifications on successful/failed logins, IP blocks, geo-blocked visitors, and 2FA resets. (Premium, All-Inclusive plan)
* New: Gravity Forms registration integration, alongside the existing WooCommerce/User Registration/Ultimate Member/Registration Magic tiles.
* New: Automatic brute-force lockout -- blocks an IP after a configurable number of failed login attempts within a time window, for a configurable duration, extending the existing IP Blocking feature.
* New: CIDR notation support (e.g. 192.168.1.0/24) for IP Address Range Blocking, alongside the existing start-end range format.
* Security: Fixed a regression where the Enterprise build's "Disable XML-RPC" setting didn't actually block XML-RPC requests the way the free build did.
* Security: Fixed missing replay protection for Google Authenticator codes -- a valid TOTP code could be reused multiple times within its 30-second window.
* Security: Added rate limiting to the Enterprise build's self-service 2FA account-recovery email, matching the limits already applied elsewhere.
* Security: The Enterprise build's session-expiry toggle didn't actually gate anything -- disabling it had no effect, and an unconfigured install got a flat 14-day login cookie regardless of Remember Me. Fixed to respect the toggle and fall back to WordPress's own default.
* Security: Removed a dead, crash-prone admin-notification option left over from an older product line; enabling it (possible via a migrated database) fataled the next time an IP was blocked.
* Fixes: Corrected an Enterprise build outbound API call timeout that was set to ~2.8 hours instead of 10 seconds.
* Improvement: Widened Google Authenticator's clock-drift tolerance to +/-60 seconds in the Enterprise build, matching the free build.
* Fixes: Removed stray PHP warnings logged by the self-service 2FA reset endpoint when handling a stale/orphaned reset token.
* Fixes: Several internal classes (settings handlers, IP blocking, AJAX handling, and the 2FA reconfiguration-link handler) were being constructed twice per request due to a duplicate-initialization pattern, causing some of their actions to run twice; corrected across 8 classes.
* Fixes: Corrected a UI spacing issue between the Geo Blocking "Countries" field and the row above it, and between the navbar's "2FA + Website Security" toggle and the elements before it.
* Fixes: Moved the "IP Blocking" sidebar menu item to sit above Reports instead of always appearing at the very end of the menu.
* Fixes: Restyled the IP Blocking tab (Advanced Blocking / IP Blacklist) to match the rest of the redesigned admin UI, and fixed the AJAX-refreshed tables reverting to legacy styling immediately after blocking, unblocking, whitelisting, or removing an IP.
* Fixes: The "2FA + Website Security" toggle in the admin header required a manual page refresh before the change (e.g. the IP Blocking menu item appearing/disappearing) was reflected.
* Improvement: Visually separated the Advanced Features tab's heading from its settings list, and grouped related settings -- including the new automatic brute-force lockout setting -- so each renders as its own distinct, separated block instead of blending together.
* Security: Fixed a timing issue in the per-attempt 2FA lockout counter where it could silently expire mid-challenge -- most noticeable with Passkey, since a fingerprint/security-key prompt often takes longer than the window allowed -- locking an account out after only 2-3 tries instead of the intended budget.
* Security: Neither the IP Blacklist nor the IP Range/CIDR blocking tools stopped you from blocking your own current IP, which locks you out of the entire site with no way back in. Both now refuse to save an entry that matches your own current IP.
* Fixes: A missing user lookup during a failed login attempt could log a confusing error and silently skip the failed-login notification email.
* Improvement: Passkey now appears directly after Authenticator App in the 2FA method list during setup, ahead of the OTP-based methods.

= 6.5.0 =
* New: Optional daily/weekly Activity Digest email summarizing new logins, failed login attempts, and 2FA resets, sent to configured recipients or all administrators by default.
* New: Optional CAPTCHA (Google reCAPTCHA v2 or Cloudflare Turnstile) on the wp-login.php login form, to slow down automated brute-force login attempts.
* Security: Added a "Disable XML-RPC" option under 2FA Configurations > Advanced Features, to close off xmlrpc.php as a brute-force and DDoS-amplification vector on sites that don't need it. Off by default so existing Jetpack/mobile-app integrations keep working after upgrade.
* New: Self-service 2FA account recovery can now be restricted to specific roles, and the site admin can optionally get an email whenever a user resets their own 2FA this way. Also now recorded in the Compliance Log alongside admin-initiated resets.
* Improvement: The miniOrange account creation screen now explains what the account is used for (SMS/WhatsApp delivery, plan management), with a "Skip for now" option.
* Improvement: Modernized the admin sidebar navigation -- refreshed icons and hover/active states.

= 6.4.0 =
* New: Magic Link Login — a passwordless "email me a login link" option at wp-login.php, with Off / Optional / Mandatory modes.
* New: Trusted Devices (free) — a recognized browser skips repeat 2FA prompts for 7 days after a successful challenge.
* New: Recent Logins panel — self-service login history (date, IP, success/failure) on each user's own profile.
* New: 2FA Adoption dashboard widget showing how many required users have 2FA configured.
* New: Optional 2FA setup reminder emails for users who are required to set up 2FA but haven't yet.
* New: Security alert email sent to a user when their 2FA method is changed, or reset by an admin.
* New: "Protect Staff, Not Shoppers" one-click WooCommerce role preset on the Quick Setup screen (Administrator, Editor, Author, Shop Manager; Customer left unchecked).
* New: Optional security note on the WooCommerce My Account dashboard, shown only when WooCommerce is active.
* New: Per-role grace periods, and a per-role action (enforce vs. block) for when a role's grace period expires, in addition to the existing site-wide default.
* New: Compliance Log report under Reports — records admin-initiated 2FA resets (who, whom, when) for PCI DSS / GDPR / cyber-insurance documentation. Export is a Premium feature.
* Improvement: Plugin emails (OTP, verification links, backup codes, setup reminders, and more) now send through miniOrange's cloud relay instead of the site's local SMTP, so delivery no longer depends on the site having SMTP configured.
* Improvement: Redesigned admin UI — the 2FA Configurations screen is now split into focused Access Rules, Login Experience, Methods, Notifications, and Advanced pages with WordPress-native styling.
* Improvement: Backup codes are now generated and validated locally instead of via a remote service call.
* Security: Closed a gap where the free plugin's SMS and Email-Verification-Link methods could be used on the backend despite being premium-locked in the UI.
* Security: Fixed missing rate limiting on backup-code validation, which allowed unlimited guesses; it now uses the same account lockout as every other 2FA method.
* Security: Added rate limiting (a short per-request cooldown, an hourly cap per user/IP/destination, and a site-wide daily cap) to every email the plugin sends on demand -- OTP over email, backup-code resends, and account-recovery link resends -- so none of them can be used to spam a user's inbox or exhaust the site's email quota.
* Security: Fixed a sanitization-ordering bug where a request URL was written to the audit log before, not after, being passed through esc_url_raw().
* Security: Added a missing capability check on the setup-wizard "skip" action, which was reachable by an unauthenticated visitor via the nonce embedded in the public login-challenge popup.
* Security: Removed a minor information disclosure where the account-recovery email failure message differed depending on whether the target account could manage_options.

= 6.3.2 =
* Security fixes and improvements.

= 6.3.1 =
* Fixed unauthenticated arbitrary WordPress option deletion via the email-verification link handler.
* Fixed 2FA attempt-lockout bypass (client-controlled counter) and added missing rate limiting to the 2FA configuration-validation endpoint.

= 6.3.0 =
* Compatibility with WordPress 7.1

= 6.2.9 =
* Free 2FA now supports **unlimited users** completing two-factor authentication setup.
* Introduced **Passkey** as a new 2FA method in the free version.
* Introduced **Push Notification** as a new premium 2FA method.
* Performance optimizations across the 2FA plugin.

= 6.2.8 =
* Bug fixes for TOTP method and KBA method
* Minor bug fixes and improvements.

= 6.2.7 =
* Added rate limiting
* other bug fixes

= 6.2.6 =
* Readme changes.
* Security fixes.

= 6.2.5 =
* Increased the free 2FA setup limit so up to **5 users** can complete two-factor authentication configuration.
* Updated account recovery email behavior so the recovery link can be sent without checking remaining email transactions.
* UI Improvements in 2FA plugin.
* 2FA plugin readme changes.
* Compatibility with WordPress 7.0

= 6.2.4 =
* Bug fixes in WP 2FA plugin
* Readme updates in 2FA plugin

= 6.2.3 =
* Readme updates in 2FA plugin

= 6.2.2 =
* Readme updates in 2FA plugin

= 6.2.1 =
* Security fixes in 2FA plugin
* Readme updates in 2FA plugin

= 6.2.0 =
* UI Updates – 2FA Settings

= 6.1.7 =
* Minor Fixes – 2FA User Profile

= 6.1.5 =
* Security fixes in 2FA plugin
* Code optimization changes

= 6.1.4 =
* Bug fixes – 2FA login flow
* Code optimization changes in WP 2FA

= 6.1.3 =
* Vulnerability fixes – Admin XSS/MITM risk via IP Lookup

= 6.1.2 =
* Vulnerability fixes – Broken Access Control

= 6.1.1 =
* Vulnerability fixes – Session Hijacking & Replay Attack (Google Authentication)

= 6.1.0 =
* UI/UX Improvements – 2FA popups
* Vulnerability fixes – 2FA Bypass and Weak Question & Answer Validation (KBA)
* Bug fixes – Low Transactions Notice
* Added Debug Log Feature
* Setup Guides Links added in Forms tab
* Code optimization in 2FA plugin

= 6.0.9 =
* Bug fixes – 2FA Backup Code Validation

= 6.0.8 =
* Compatibility with WordPress 6.8
* Bug fixes – 2FA Login Transaction Report

= 6.0.7 =
* UI/UX Improvements – miniOrange user Login & Registration form | Sync Transactions button
* Bug fixes – Login Report feature
* Updates – Users' 2FA Status table | .pot file

= 6.0.6 =
* Improvements – 2FA admin dashboard UI/UX
* Auto file inclusion added
* Added separate tab for 2FA reports
* Updated Email Verification popup

= 6.0.5 =
* Updated Button CSS
* Updated Custom Logo Branding on 2FA Popup Settings UI
* General CSS Improvements
* 2FA Pricing Page Removed

= 6.0.4 =
* Improvement – Updated Login Transaction Report UX
* 2FA Pricing Plan updates

= 6.0.3 =
* Bug fixes – Google Authentication CSS-JS loading issue in login

= 6.0.2 =
* Setup Wizard flow changes
* Bug fix in Setup Wizard flow

= 6.0.1 =
* Bug fixes for UI/UX 2FA plugin release

= 6.0.0 =
* Updated UI/UX of the 2FA plugin
* Added configuration for customizations of all email templates
* Added 2FA reconfiguration link via email as backup method
* Added Custom Redirect URL after login
* Extended grace period functionality
* Removed miniOrange and DUO Authenticator 2FA methods

= 5.8.4 =
* Updated jquery jquery.dataTables.min.js version to the latest version
* Bug fixes – Getting error on user account creation on WooCommerce

= 5.8.3 =
* Compatibility with WordPress 6.5
* Fixed redirection issue on activation with WordPress 6.5
* Changed refund Policy link
* Updated miniOrange portal links

= 5.8.2 =
* Bug fix – Log out the users when the grace period is enabled
* Improvement – Added SMTP checks for email verification
* Improvement – Updated UX for Email Verification method
* Fixed – Warnings in the error logs in 2FA

= 5.8.1 =
* Bug fix – Show backup codes to users after configuring Email Verification
* Updated UI for Google Authenticator user configuration screens
* Updated UI of Setup Wizard

= 5.8 =
* Bug fix – 2FA method was getting updated when updating a user on the user-edit page
* Updated UI for OTP over SMS, OTP over Email and OTP over Telegram configuration screens
* Added Email Verification method

= 5.7.5 =
* Compatibility with WordPress 6.4

= 5.7.4 =
* Bug fix – Keep end users' 2FA configuration when the plugin is deactivated
* Bug fix – Attempts left for the OTP-based methods
* Bug fix – Display App Key for Google Authenticator in 2FA inline registration

= 5.7.3 =
* Bug fixes for registration forms
* Compatibility with WordPress 6.3

= 5.7.2 =
* Updated flow of 2FA on registration form
* Minor bug fixes

= 5.7.1 =
* Fixes: User can configure/reconfigure/reset cloud method, SMS transactions credited on registration, fixed email sync issue
* Added: Resend OTP button – SMS, Telegram, Email OTP method
* Improvement: Forced reconfiguration after backup code login, 2FA prompt if TOTP is unset for admins

For older changelog entries, please see the [additional changelog.txt file](https://plugins.svn.wordpress.org/miniorange-2-factor-authentication/trunk/changelog.txt) provided with the plugin.

== Upgrade Notice ==

= 6.7.2 =
* Minor security fixes, a fix for valid Authenticator App codes being rejected, passkey login button, 2FA exclusions, and IP Blocking fixes for sites behind a proxy or CDN. Recommended update.

= 6.7.1 =
* Minor security fixes, self-service 2FA for users, front-end 2FA setup shortcode and WooCommerce tab, and several Authenticator App improvements. Recommended update.

= 6.7.0 =
* Adds a Network Security tab (Website Hardening, Trusted Reverse Proxy support), encrypts Google Authenticator secrets at rest, adds an emergency 2FA kill switch, and fixes several login-security and reliability issues. Recommended update.

= 6.6.1 =
* Minor security fixes. Recommended update.

= 6.5.0 =
* Adds an optional XML-RPC disable switch, login-screen CAPTCHA, role-restricted self-service 2FA recovery, an Activity Digest email, and admin UI polish. Recommended update.

= 6.4.0 =
* Adds Magic Link Login, Trusted Devices, Recent Logins, a 2FA Adoption widget, setup reminder emails, cloud-relay email delivery (no SMTP required), and a redesigned admin UI, plus several security fixes. Recommended update.

= 6.3.2 =
* Security fixes and improvements.

= 6.3.1 =
* Fixed unauthenticated arbitrary WordPress option deletion via the email-verification link handler.
* Fixed 2FA attempt-lockout bypass (client-controlled counter) and added missing rate limiting to the 2FA configuration-validation endpoint.

= 6.3.0 =
* Compatibility with WordPress 7.1

= 6.2.9 =
* Free 2FA now supports **unlimited users** completing two-factor authentication setup.
* Introduced **Passkey** as a new 2FA method in the free version.
* Introduced **Push Notification** as a new premium 2FA method.
* Performance optimizations across the 2FA plugin.

= 6.2.8 =
* Bug fixes for TOTP method and KBA method
* Minor bug fixes and improvements.

= 6.2.7 =
* Added rate limiting
* other bug fixes

= 6.2.6 =
* Readme changes.
* Security fixes.

= 6.2.5 =
* Increased free 2FA setup limit to 5 users.
* Recovery email link now sent without checking email transactions.
* UI improvements and readme updates.
* Compatibility with WordPress 7.0

= 6.2.4 =
* Bug fixes in WP 2FA plugin
* Readme updates in 2FA plugin

= 6.2.3 =
* Readme updates in 2FA plugin

= 6.2.2 =
* Readme updates in 2FA plugin

= 6.2.1 =
* Security fixes in 2FA plugin
* Readme updates in 2FA plugin

= 6.2.0 =
* UI Updates – 2FA Settings

= 6.1.7 =
* Minor Fixes – 2FA User Profile

= 6.1.5 =
* Security fixes in 2FA plugin
* Code optimization changes

= 6.1.4 =
* Bug fixes – 2FA login flow
* Code optimization changes in WP 2FA

= 6.1.3 =
* Vulnerability fixes – Admin XSS/MITM risk via IP Lookup

= 6.1.2 =
* Vulnerability fixes – Broken Access Control

= 6.1.1 =
* Vulnerability fixes – Session Hijacking & Replay Attack (Google Authentication)

= 6.1.0 =
* UI/UX Improvements – 2FA popups
* Vulnerability fixes – 2FA Bypass and Weak Question & Answer Validation (KBA)
* Bug fixes – Low Transactions Notice
* Added Debug Log Feature
* Setup Guides Links added in Forms tab
* Code optimization in 2FA plugin

= 6.0.9 =
* Bug fixes – 2FA Backup Code Validation

= 6.0.8 =
* Compatibility with WordPress 6.8
* Bug fixes – 2FA Login Transaction Report

= 6.0.7 =
* UI/UX Improvements – miniOrange user Login & Registration form | Sync Transactions button
* Bug fixes – Login Report feature
* Updates – Users' 2FA Status table | .pot file

= 6.0.6 =
* Improvements – 2FA admin dashboard UI/UX
* Auto file inclusion added
* Added separate tab for 2FA reports
* Updated Email Verification popup

= 6.0.5 =
* Updated Button CSS
* Updated Custom Logo Branding on 2FA Popup Settings UI
* General CSS Improvements
* 2FA Pricing Page Removed

= 6.0.4 =
* Improvement – Updated Login Transaction Report UX
* 2FA Pricing Plan updates

= 6.0.3 =
* Bug fixes – Google Authentication CSS-JS loading issue in login

= 6.0.2 =
* Setup Wizard flow changes
* Bug fix in Setup Wizard flow

= 6.0.1 =
* Bug fixes for UI/UX 2FA plugin release

= 6.0.0 =
* Updated UI/UX of the 2FA plugin
* Added configuration for customizations of all email templates
* Added 2FA reconfiguration link via email as backup method
* Added Custom Redirect URL after login
* Extended grace period functionality
* Removed miniOrange and DUO Authenticator 2FA methods

= 5.8.4 =
* Updated jquery jquery.dataTables.min.js version to the latest version
* Bug fixes – Getting error on user account creation on WooCommerce

= 5.8.3 =
* Compatibility with WordPress 6.5
* Fixed redirection issue on activation with WordPress 6.5
* Changed refund Policy link
* Updated miniOrange portal links

= 5.8.2 =
* Bug fix – Log out the users when the grace period is enabled
* Improvement – Added SMTP checks for email verification
* Improvement – Updated UX for Email Verification method
* Fixed – Warnings in the error logs in 2FA

= 5.8.1 =
* Bug fix – Show backup codes to users after configuring Email Verification
* Updated UI for Google Authenticator user configuration screens
* Updated UI of Setup Wizard

= 5.8 =
* Bug fix – 2FA method was getting updated when updating a user on the user-edit page
* Updated UI for OTP over SMS, OTP over Email and OTP over Telegram configuration screens
* Added Email Verification method

= 5.7.5 =
* Compatibility with WordPress 6.4

= 5.7.4 =
* Bug fix – Keep end users' 2FA configuration when the plugin is deactivated
* Bug fix – Attempts left for the OTP-based methods
* Bug fix – Display App Key for Google Authenticator in 2FA inline registration

= 5.7.3 =
* Bug fixes for registration forms
* Compatibility with WordPress 6.3

= 5.7.2 =
* Updated flow of 2FA on registration form
* Minor bug fixes

= 5.7.1 =
* Fixes: User can configure/reconfigure/reset cloud method, SMS transactions credited on registration, fixed email sync issue
* Added: Resend OTP button – SMS, Telegram, Email OTP method
* Improvement: Forced reconfiguration after backup code login, 2FA prompt if TOTP is unset for admins
