# Study account setup

Account synchronization is opt-in. Existing guest data stays in its browser and is not automatically transferred to an account.

1. In Settings > General, enable **SpanishNova study accounts**. If `SPANISHNOVA_STUDY_ACCOUNTS` is defined, that constant overrides the setting.
2. Set New User Default Role to **Subscriber** before enabling **Anyone can register**. Test native email registration, password setup and password reset (WordPress must be able to send mail).
3. Install and activate [Nextend Social Login](https://wordpress.org/plugins/nextend-facebook-connect/). In its settings, set Membership to WordPress default and keep the registration role Subscriber. Set the default login and registration redirect URLs to My study.
4. Follow the [Google provider instructions](https://social-login.nextendweb.com/documentation/providers/google/): create a Google OAuth web client for the site's real HTTPS URL, enter exactly the redirect URI shown by Nextend, enter the client ID and secret in its settings (never in Git), verify and enable the provider. Publish the Google OAuth app for public access. Local .local domains may not be valid redirect URIs; test Google on the HTTPS staging/production domain with its own appropriate client configuration.
5. The header displays Sign in for guests when account synchronization is enabled and Register when public registration is open. Both use the native WordPress authentication screens, including the Google provider if configured. My study renders Nextend's Google button when the plugin/provider is available and registration is open. Native WordPress login accepts email and password; registration uses its built-in username/email form.
6. Before opening production registration, enable anti-abuse protection, update the privacy policy, exclude authenticated users and My study from page/CDN caching, and test logged-out versus logged-in views. Verify two separate Subscriber accounts cannot access each other's study data. Test saving and completing lessons, signing out and reopening on another browser/device. Check that Google login returns to My study and creates a Subscriber, and that existing users are not duplicated.

No production settings, user accounts, or database records are changed by the theme update.
