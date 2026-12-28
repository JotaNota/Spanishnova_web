# Study account setup

Account synchronization is opt-in. Existing guest data stays in its browser and is transferred to an account only when the learner accepts it in My study.

1. In Settings > General, enable **SpanishNova study accounts**. If `SPANISHNOVA_STUDY_ACCOUNTS` is defined, that constant overrides the setting.
2. Email registration on the SpanishNova page only needs step 1 and always creates Subscribers. **Anyone can register** is not needed, not even for Google. Test email registration, the welcome email and password reset (WordPress must be able to send mail).
3. Install and activate [Nextend Social Login](https://wordpress.org/plugins/nextend-facebook-connect/). Its default settings are enough: the theme handles the role, the Terms, the emails and the redirect.
4. Follow the [Google provider instructions](https://social-login.nextendweb.com/documentation/providers/google/): create a Google OAuth web client for the site's real HTTPS URL, enter exactly the redirect URI shown by Nextend, enter the client ID and secret in its settings (never in Git), verify and enable the provider. Publish the Google OAuth app for public access. Local .local domains may not be valid redirect URIs; test Google on the HTTPS staging/production domain with its own appropriate client configuration.
5. Sign in and Create account use the SpanishNova page at `/?sn_tool=account`, with Google (when Nextend is configured) or email. Registration asks for name, email and password, signs the learner in and sends a welcome email. In LocalWP, that email appears in Mailpit. The password reset screens remain the native WordPress ones. After signing in, My study offers to add the lessons saved in that browser to the account.
6. Before opening production registration, enable anti-abuse protection, update the privacy policy, exclude authenticated users and My study from page/CDN caching, and test logged-out versus logged-in views. Verify two separate Subscriber accounts cannot access each other's study data. Test saving and completing lessons, signing out and reopening on another browser/device. Check that Google login returns to My study and creates a Subscriber, and that existing users are not duplicated.

No production settings, user accounts, or database records are changed by the theme update.
