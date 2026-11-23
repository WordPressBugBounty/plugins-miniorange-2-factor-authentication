=== Two-Factor Authentication (2FA) – Passkey & Google Authenticator ===
Contributors: twofactor, twofactorauthentication, hsn97, cyberlord92
Tags: 2fa, two-factor-authentication, mfa, passkey, security
Requires at least: 5.3.0
Tested up to: 7.1
Requires PHP: 5.3.0
Stable tag: 6.7.0
License: Expat
License URI: https://plugins.miniorange.com/mit-license

Free 2FA plugin for unlimited users with Passkey, Google Authenticator, Email/SMS OTP, Push Notification & passwordless login.

== Description ==

### 2FA (Two-Factor Authentication) for WP

WordPress websites are frequently targeted by brute force attacks, credential stuffing attacks, phishing attempts, and unauthorized login attempts. Passwords alone are no longer sufficient to protect administrator accounts, customer accounts, and sensitive website data. **Which is exactly why 2FA has become essential.**

### What's New in 6.7.0

- **Minor security fixes.**
- **Custom Login URL (Premium)** — change wp-login.php to a custom slug, with a built-in check so a bad slug can't lock you out.
- **Country/Region (Geo) Blocking (Premium)** — block or allow logins by visitor country.
- **Slack Alerts (Premium)** — webhook notifications on successful/failed logins, IP blocks, geo-blocked visitors, and 2FA resets.
- **Limit Login Attempts (automatic brute-force lockout)** — blocks an IP after too many failed login attempts in a configurable window, for a configurable duration.
- **CIDR notation for IP Range Blocking** — block whole network ranges (e.g. 192.168.1.0/24), alongside the existing start-end format.
- **Gravity Forms registration integration**, alongside WooCommerce, User Registration, Ultimate Member, and Registration Magic.
- Multiple security hardening fixes: corrected session-expiry and clock-drift handling, added missing rate limiting on self-service account recovery, and closed a TOTP replay gap.
- **Network Security tab** — a new home for site-hardening settings:
  - **Website Hardening** — Security Headers, Force HTTPS, Hide WordPress Version, Disable Directory Listing, and Block Code Execution in Uploads, each a simple on/off toggle.
  - **Trusted Reverse Proxy / CDN IPs** — for sites behind Cloudflare or a load balancer, so IP Blocking and Automatic Lockout read the real visitor IP instead of the proxy's.
  - **Mixed Content Detection (Premium, All-Inclusive)** — scans your site for HTTP resources on an HTTPS page.
- **Emergency 2FA kill switch** — a `wp-config.php` constant to disable 2FA enforcement site-wide if you're ever locked out without admin access to undo a setting.
- **Encrypted Google Authenticator secrets** — GA secrets are now encrypted at rest instead of stored in plain text.
- Fixed a login-filter priority conflict that could let other security/membership plugins interfere with 2FA enforcement, and fixed a dead AJAX login code path.
- Fixed a race condition in the failed-login attempt counter, added defensive guards around OTP timing and JSON decoding, and fixed a fatal error in the Duo Security integration.
- Scoped IP Blocking checks to login and XML-RPC requests instead of running on every page load.
- Fixed several untranslatable strings on the 2FA OTP challenge popup.
- Fixed a fatal error on sites where another plugin/theme already declared `mo2f_mail_tem()`.

---

### Also in recent releases

- **Disable XML-RPC** — close off xmlrpc.php, a common brute-force and DDoS-amplification target, on sites that don't need it.
- **CAPTCHA on the login screen** — add Google reCAPTCHA v2 or Cloudflare Turnstile to wp-login.php to slow down automated brute-force login attempts.
- **Activity Digest email** — an optional daily/weekly summary of new logins, failed login attempts, and **2FA** resets.
- **Unlimited users on the free plan** — no user cap, no per-seat charge.
- **Passkey (WebAuthn/FIDO2) — free** — passwordless **2FA** with Face ID, Touch ID, Windows Hello, or a hardware security key.
- **Push Notification 2FA (Premium)** — approve the login from your phone with one tap, no code to type.

The miniOrange **2-Factor Authentication** plugin adds an additional layer of security to WordPress logins by requiring users to verify their identity using a second authentication factor. Even if a password is compromised, unauthorized users cannot access accounts without completing the **2FA** verification process.

The **2FA** plugin supports multiple **Two-Factor Authentication (2FA)** and **Multi-Factor Authentication (MFA)** methods, including **Google Authenticator**, **Microsoft Authenticator**, **Authy**, **Passkey**, **Email OTP**, **SMS OTP**, **WhatsApp OTP**, **Telegram OTP**, **Push Notification**, backup codes, security questions, and hardware token authentication.

Whether you manage a **WooCommerce** store, membership website, LMS platform, enterprise portal, educational institution, government website, or agency-managed environment, **2FA** helps secure user accounts and reduce the risk of account compromise.

The **free** plan supports **unlimited users** with Google Authenticator (TOTP), **Passkey**, Email OTP, and Security Questions. **Premium** adds more 2FA methods (SMS OTP, WhatsApp OTP, **Push Notification**, email verification link, and more), enforcement policies, trusted devices, multisite support, custom branding, and more.

---

### Why Use 2FA (Two-Factor Authentication)?

**Protect Administrator Accounts**
Administrator accounts are the primary target of attackers. **2FA** ensures that only verified users can access administrative dashboards.

**Prevent Unauthorized Access**
Even if passwords are stolen through phishing attacks or data breaches, additional **authentication** requirements help prevent unauthorized access.

**Improve Login Security**
**MFA** strengthens login security by combining passwords with additional verification methods.

**Reduce Account Takeover Risks**
**Multi-factor authentication** significantly reduces the likelihood of successful account takeover attempts.

**Secure WooCommerce Customer Accounts**
Protect customer profiles, order information, payment details, and store management accounts using **WooCommerce Two-Factor Authentication (2FA)**.

Quick Links:
[Setup Guide](https://plugins.miniorange.com/step-by-step-guide-for-wordpress-2-factor-authentication) |
[Features](https://plugins.miniorange.com/2-factor-authentication-for-wordpress-wp-2fa) |
[Pricing Plans](https://plugins.miniorange.com/2-factor-authentication-for-wordpress-wp-2fa#pricing) |
[Support](https://faq.miniorange.com/)

### 2FA Plugin Explained in Minutes

[youtube https://youtu.be/rE-awZZt13Q]

---

### Passkey 2FA — Free

**Passkey** replaces the password with a cryptographic key stored on the user's device. Nothing is typed, so nothing can be phished — making Passkey one of the strongest **2FA** methods available today, and it's free in this plugin.

- Register a **Passkey** from the user profile in seconds
- Works with Face ID, Touch ID, Windows Hello, and Android biometrics
- Works with hardware security keys such as YubiKey, Titan, and SoloKey
- Use **Passkey** as passwordless login or as the second **2FA** step
- Multiple passkeys per user, with backup codes as fallback
- No external calls — **Passkey** verification happens entirely on your own site

---

### Push Notification 2FA — Premium

**Push Notification 2FA** sends a login approval request directly to the user's phone. They tap Approve and the login completes — no six-digit code, no SMS delay, no copy-paste. It's one of the fastest **2FA** methods for teams that log in many times a day.

---

### 2FA Core Features

miniOrange provides comprehensive **2FA (Two-Factor Authentication)** and **Multi-Factor Authentication (MFA)** capabilities for websites of all sizes.

---

### Google Authenticator and OTP Authentication for 2FA

Secure WordPress logins using multiple **2FA** authentication methods:

- **Google Authenticator** (TOTP-based 2FA)
- **Passkey** Authentication (WebAuthn/FIDO2, passwordless & phishing-resistant)
- **Email OTP** Verification
- Security Questions (KBA)
- Backup Codes
- **Microsoft Authenticator** *(Premium)*
- **Authy Authenticator** *(Premium)*
- **LastPass Authenticator** *(Premium)*
- **SMS OTP** Verification *(Premium)*
- **WhatsApp OTP** Authentication *(Premium)*
- **Telegram OTP** Authentication *(Premium)*
- **Push Notification** Authentication *(Premium)*
- Email Verification Link *(Premium)*
- Hardware Token Authentication *(Premium)*

---

### 2FA / MFA Policies and User Authentication

- Enforce **2FA** for all users
- Role-based **authentication** policies
- User-specific **MFA** settings
- Trusted device support
- Grace period configuration
- Backup authentication methods
- Force **2FA** setup on login

---

### 2FA (Two-Factor Authentication) for WooCommerce

Protect WooCommerce stores with enhanced login **security** and customer account protection.

- Secure customer accounts with **WooCommerce 2FA**
- Protect store managers and administrators
- Improve customer **WooCommerce login security**
- Compatible with WooCommerce login and account pages

---

### Passwordless 2FA Login

Allow users to securely access WordPress without traditional passwords.

- **Passkey** passwordless login
- Magic Link Login
- OTP Login (without password)
- Email Verification Login

---

### Login Security and Account Protection

Improve overall **login security** using advanced **2FA** controls.

- Secure user verification
- Trusted device management
- Backup authentication options
- Account recovery methods
- Strong access control policies
- Login reports & IP alerts
- Custom redirects after login
- Custom SMS gateway integration *(Premium)*
- Custom branding & white labeling *(Premium)*
- Multisite support *(Premium)*

---

### Works with Popular Plugins

Compatible with:
- WooCommerce
- Elementor
- Ultimate Member
- BuddyPress
- Theme My Login
- LoginPress
- Custom login forms

---

### Free vs Premium

**Free** — unlimited users, **Passkey**, **Google Authenticator** (and other TOTP apps), **Email OTP**, backup codes, security questions, role-based **2FA**, **WooCommerce 2FA**, passwordless login.

**Premium** — **Push Notification 2FA**, **SMS OTP**, **WhatsApp OTP**, **Telegram OTP**, hardware tokens, trusted devices, custom SMS gateway, custom branding & white-labelling, multisite **2FA**, advanced reporting.

---

### External Services

Some **2FA** methods require communication with miniOrange services to send or verify OTP, SMS, email, push, or account-related requests. These services are used only when you configure or use the related **2FA** method.

**Passkey** and **Google Authenticator** (TOTP) are verified entirely on your own site and make no external calls.

Service links:
[miniOrange Terms](https://www.miniorange.com/usecases/miniOrange_User_Agreement.pdf) |
[miniOrange Privacy Policy](https://www.miniorange.com/privacypolicy)

---

### Other Plugins by miniOrange

**[Secure MCP Server](https://wordpress.org/plugins/miniorange-secure-mcp-server/)** — Turn your WordPress site into a secured MCP (Model Context Protocol) server, so AI agents and assistants can connect to it with proper authentication and access control instead of standing wide open.

---

== Installation ==

= Install and Configure 2FA =

**Step 1: Install the 2FA Plugin**

1. Go to Plugins → Add New
2. Search for **miniOrange 2FA** or **Two Factor Authentication**
3. Click Install and then Activate the plugin
4. Navigate to the miniOrange **2FA** settings page from the WordPress dashboard

**Step 2: Configure Google Authenticator or OTP Authentication**

5. Select your preferred **2FA** method — **Google Authenticator**, **Microsoft Authenticator**, **Email OTP**, **SMS OTP**, **WhatsApp OTP**, or **Telegram OTP**
6. Complete the verification process and configure your **two-factor authentication** settings
7. Test your **WordPress Two-Factor Authentication** setup

**Step 3: Configure WordPress MFA Policies**

8. Enable **Multi-Factor Authentication** for administrators, editors, customers, or other WordPress user roles
9. Configure role-based **authentication** policies, trusted devices, and backup **2FA** methods
10. Enforce **WordPress 2FA** policies across your website

**Step 4: Configure WooCommerce Two-Factor Authentication** *(optional)*

11. Protect WooCommerce customers, store managers, and administrators with additional **2FA** verification
12. Enable **passwordless login** (Magic Link, Email Verification, or OTP Login) if needed

---

== Frequently Asked Questions ==

= What is WordPress Two-Factor Authentication? =
**WordPress Two-Factor Authentication (2FA)** is a login security mechanism that requires users to provide two forms of identity verification before access is granted. The miniOrange **2FA** plugin integrates **multi-factor authentication** directly into the WordPress login process, supporting **Passkey**, **Google Authenticator**, **Email OTP**, **SMS OTP**, **WhatsApp OTP**, **Telegram OTP**, and more.

= Does this plugin support Google Authenticator? =
Yes. The plugin fully supports **Google Authenticator** and all TOTP-based authenticator apps, including **Microsoft Authenticator**, **Authy**, and **LastPass Authenticator**.

= Does this 2FA plugin support Microsoft Authenticator? =
Yes. The plugin supports **Microsoft Authenticator** and any TOTP-compatible authenticator app for **WordPress two-factor authentication**.

= Can I enforce 2FA for all users? =
You can choose which roles should require **2FA** and which accounts must complete setup. The **free** plan supports **unlimited users** completing setup with Google Authenticator, Passkey, Email OTP, or Security Questions. **Premium** adds more 2FA methods along with trusted devices, stronger enforcement, and multisite support.

= Does this plugin limit login attempts? =
Yes. Under **Network Security > Limit Login Attempts**, you can block an IP address after a configurable number of failed login attempts within a configurable time window, for a configurable duration -- the same protection offered by dedicated "limit login attempts" plugins. Separately, failed **2FA** code attempts are rate-limited per account, independent of the IP-based lockout.

= Help, I'm locked out of my site by 2FA! =
If you still have FTP or hosting file-manager access to your site, open `wp-config.php` and add `define( 'MO2F_DISABLE_2FA_ENFORCEMENT', true );` above the line that says `/* That's all, stop editing! */`. This immediately disables 2FA/magic-link enforcement for every user, so you can log in with just your username and password. A warning banner appears in wp-admin for as long as this is set, as a reminder to remove the line again once you've sorted out your account.

= Does this plugin support Passkey login? =
Yes. **Passkey** authentication is available in the **free** version, letting users sign in using device biometrics (fingerprint, face recognition) or security keys based on the WebAuthn/FIDO2 standard. It provides a fast, passwordless, and phishing-resistant **2FA** experience.

= Does this plugin support Push Notification authentication? =
Yes, as a **premium** **2FA** method. Users simply approve or deny a **push notification** sent to their registered mobile device to complete login, without manually entering an OTP.

= Can I enable 2FA for administrators only? =
Yes. The plugin supports role-based **authentication** policies, allowing you to enforce **2FA** exclusively for administrators, editors, or any specific WordPress user role.

= How do I add 2FA to WordPress? =
Install and activate this plugin, open the miniOrange **2FA** dashboard, choose which users or roles should use **two-factor authentication**, and select a method (**Google Authenticator**, **Email OTP**, **SMS OTP**, and more). The built-in setup wizard walks you through each configuration step.

= Is WordPress 2FA free with this plugin? =
Yes. The free plan supports **unlimited users** with Google Authenticator, Passkey, Email OTP, and Security Questions. **Premium** unlocks more 2FA methods (SMS, WhatsApp, Push Notification, email verification link, and more) plus trusted devices, custom branding, multisite support, and other advanced **authentication** options.

= Does this plugin support WooCommerce Two-Factor Authentication? =
Yes. You can protect **WooCommerce** login and related flows so customers and shop staff complete **2FA** verification wherever you enable it. Full **WooCommerce Two-Factor Authentication** is supported.

= Does this plugin support WhatsApp OTP Authentication? =
Yes. **WhatsApp OTP authentication** is available as a premium **2FA** method. Users receive a one-time password via WhatsApp to complete the **two-factor authentication** process.

= Does this 2FA plugin support Passwordless Login? =
Yes. The plugin supports **passwordless login** for WordPress, including Magic Link Login, **Email OTP** login, and other verification-based login flows that do not require a traditional password.

= What is the difference between Two-Factor Authentication and Multi-Factor Authentication? =
**Two-Factor Authentication (2FA)** uses exactly two verification factors: typically a password plus one additional factor. **Multi-Factor Authentication (MFA)** uses two or more factors and is a broader term. The miniOrange plugin supports both **2FA** and **MFA** configurations for WordPress.

= What if I get locked out? =
You can use backup codes, the email verification recovery option, or disable the plugin via FTP to regain access.

= Is my 2FA data sent to miniOrange's servers? =
Not for every method. **Passkey (WebAuthn/FIDO2)** and the **Authenticator app (TOTP)** are verified entirely on your own site — no data is sent to miniOrange for these two methods. SMS, WhatsApp, Telegram, and Push Notification (Premium methods) route through miniOrange's service, since delivering an SMS, chat message, or push notification requires it.

= How do you handle security vulnerability reports? =
Every fixed security issue is listed in this plugin's changelog, including the version it shipped in. If you believe you've found a vulnerability, please report it privately to mfasupport@xecurify.com (subject: "Security") rather than disclosing it publicly, so it can be investigated and patched first.

= Can I require 2FA for my WooCommerce staff without slowing down checkout for customers? =
Yes. The **Quick Setup** screen includes a one-click "Protect Staff, Not Shoppers" preset when WooCommerce is active — it selects Administrator, Editor, Author, and Shop Manager for **2FA**, and leaves the Customer role unchecked so checkout stays frictionless. You can still enable it for customers manually if your store needs that.

= How does miniOrange 2FA compare to Wordfence's built-in two-factor authentication? =
Wordfence bundles a basic TOTP/Passkey **2FA** option inside its full security suite (firewall, malware scanning, and more). miniOrange is a **2FA** specialist: it supports more methods out of the box (Passkey, Authenticator app, Email OTP, Security Questions free; SMS, WhatsApp, Telegram, Push Notification, and hardware tokens on Premium) without the overhead of a bundled firewall or scanner.

= How does miniOrange 2FA compare to WP 2FA? =
Both are focused, single-purpose **2FA** plugins. miniOrange supports a wider range of verification methods — including SMS, WhatsApp, Telegram, Push Notification, and hardware tokens on Premium — plus a dedicated WooCommerce "Protect Staff, Not Shoppers" role preset.

= I'm moving away from Solid Security (formerly iThemes Security) or Kadence Security — will this cover what I need? =
For **two-factor authentication** specifically, yes: role-based enforcement, per-role grace periods with per-role actions (enforce vs. block), backup codes, and account-recovery options are all available without bundling an unrelated site-builder or firewall suite.

---

== Screenshots ==

1. WordPress Two-Factor (2FA) Authentication Dashboard
2. Google Authenticator setup as Two-step authentication (2FA)
3. miniOrange User Account Details
4. 2-Factor Authentication (2FA) Plugin – Quick Settings
5. Reset User 2FA configuration from the 2FA Plugin
6. Custom Email Templates – Whitelabelling with your Brand | WP 2FA
7. Two-Factor setup for SMS Verification with OTP (WP 2FA Plugin)
8. Test WP 2FA Plugin

== Changelog ==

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
