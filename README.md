# hello
Auth Module for bytic framework 

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/hello.svg?style=flat-square)](https://packagist.org/packages/bytic/hello)
[![Latest Stable Version](https://poser.pugx.org/bytic/hello/v/stable)](https://packagist.org/packages/bytic/hello)
[![Latest Unstable Version](https://poser.pugx.org/bytic/hello/v/unstable)](https://packagist.org/packages/bytic/hello)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)

[![Tests](https://github.com/bytic/hello/actions/workflows/tests.yml/badge.svg)](https://github.com/bytic/hello/actions/workflows/tests.yml)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/hello.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/hello)
[![StyleCI](https://styleci.io/repos/175367650/shield?branch=master)](https://styleci.io/repos/175367650)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/hello.svg?style=flat-square)](https://packagist.org/packages/bytic/hello)

### INSPIRATION
* https://github.com/rhertogh/yii2-oauth2-server/tree/master
* https://github.com/bshaffer/oauth2-server-php
* https://github.com/authbucket/oauth2-php

## E-mails to users

With [bytic/notifier-builder](https://github.com/bytic/notifier-builder) 2.2 the application sends these e-mails without
code of its own, in the layout of [bytic/mail-templates](https://github.com/bytic/mail-templates):

| Topic of `users` | Class in `ByTIC\Hello\Notifications\Users` | When | At first |
|---|---|---|---|
| `recoverPassword` | `RecoverPasswordNotification` | the user forgot the password and gets a new one (method `password`) | on |
| `resetPassword` | `ResetPasswordNotification` | the user forgot the password and gets a link to choose one (method `link`) | on |
| `accountPasswordChanged` | `PasswordChangedNotification` | the user changed the password | off |
| `accountCreated` | `AccountCreatedNotification` | the user made an account | off |
| `verifyEmail` | `VerifyEmailNotification` | the user has to confirm the address (see [below](#confirm-the-e-mail-address)) | on |
| `verifyExistingEmail` | `VerifyExistingEmailNotification` | the same, for a user from before, who has until a date (see [below](#users-from-before)) | on |

```sh
composer require bytic/notifier-builder:^2.2
```

The model of the users has `UserTrait`, and `HelloServiceProvider` is among the providers. hello has no tables of its own
for this. It uses those of notifier-builder:

- **With the tables**, each e-mail is a topic in `notifications-topics`, linked to its class. An admin edits its text and
  turns it on or off. notifier-builder creates a missing topic when its e-mail is first needed. To have them all from the
  start, run `php vendor/bin/bytic notifier-builder:topics:sync`. Neither changes a text that is there already.
- **Without them**, the e-mails have the generic texts of the translations, in the language of the visitor.

An application that has the class `User_Email_Recover` keeps sending that one. Delete the class to use the new e-mail.

### A link instead of a new password

This is the recommended way: no password is in an e-mail, and nobody can change the password of somebody else by asking for
a new one. In `config/hello.php`:

```php
'password_recovery' => ['method' => 'link', 'expires' => 3600],
```

1. Set `APP_SECRET` in the environment and `app.url` in `config/app.php`. The link never uses the host of the request,
   which a visitor can fake.
2. Add the page, next to that of `RecoverControllerTrait`:

   ```php
   class ResetPasswordController extends AbstractAuthenticationController
   {
       use ResetPasswordControllerTrait;
   }
   ```

3. Add its route, named `frontend.reset_password` (or the name in `password_recovery.route`).
4. Change the text `recoverPassword.success` of the users, if it says that a new password was sent.

The link works once and until it expires. Nothing about it is stored. For a form of the application, use
`ResetPasswordFormTrait` in it and override `newResetPasswordForm()` in the controller.

### Confirm the e-mail address

It is off until `config/hello.php` turns it on:

```php
'email_verification' => ['mode' => 'required'],
```

- `required`: the user cannot sign in before opening the link that was sent to the address.
- `reminder`: the user can sign in, and the application checks `$user->needsEmailValidation()` to show a message or to
  close some pages.

1. Run the migrations. One of them finds the table of the users through their repository and its connection, and adds the
   JSON column `metadata` if there is none. It is empty at first, and a user without values has nothing to confirm. If the
   migration of the application creates the users later than that, call `MetadataColumn::create()` at the end of it.
2. Set `app.url` in `config/app.php`, and install notifier-builder as above.
3. Add the page, and its route with the name `frontend.verify_email` (or the one in `email_verification.route`):

   ```php
   class VerifyEmailController extends AbstractAuthenticationController
   {
       use VerifyEmailControllerTrait;
   }
   ```

The user gets the link at registration (`$user->register()`) and after each change of the address. It works once, for 24
hours (`expires`), and the page sends another one on request, at most one a minute (`resend_after`). Nobody has to confirm
an address that Google or another provider checked, or after using the link to reset the password.

#### Users from before

They have nothing to confirm, unless `grace` gives them a time, in seconds:

```php
'email_verification' => ['mode' => 'required', 'grace' => 10 * 86400],
```

At the next sign-in the user gets a link that works until the last day, at 23:59. Until then the user can sign in, and the
login box and the page after the sign-in show that day. After it the sign-in is refused until the user confirms, with
another link. Who signs in with Google or another provider that checked the address is confirmed at once. Who is signed in
already is asked only at the next sign-in.

`required` is for every sign-in with a password through bytic/auth, also on a page of the application. There it looks like
a wrong password, unless the page checks `$user->isBlockedByEmailValidation()`. Who is signed in already stays so.

`UserTrait` has the trait `HasMetadata`, so `$user->metadata` is a `UserMetadata` object for any value, which `$user->update()` saves:

```php
$user->metadata->isEmailValidated(); // false only while the user has to confirm
$user->metadata->getEmailValidationCode(); // when the last link expires and the hash of its code, or null
$user->metadata->set('newsletter', true);
```

To add methods, extend `UserMetadata` and put your class in the cast of the user:

```php
protected $casts = ['metadata' => AsMetadataObject::class . ':json,' . MyUserMetadata::class];
```

Another cast that the application has for its own column `metadata`, such as `array`, stays too.

### Change the e-mails

- **The texts, and which ones are sent**: in the administration pages of notifier-builder, at
  `/admin/notifications-topics`. Its guide has the three controllers to add.
- **The generic texts**, which are also the first ones in the tables: in the translations of the application, in English
  and Romanian here. The keys are in `resources/lang/en/hello-notifications.php`:

  ```php
  'hello-notifications.accountCreated.subject' => 'Welcome to our shop',
  ```

  The tables keep one language, that of `app.locale.default` or `hello.notifications.locale`.
- **What is on at first**, and always without the tables: in `config/notifier-builder.php`. A `subject` or `content` there
  wins over the translations.

  ```php
  'topics' => ['users' => ['accountCreated' => ['user' => ['active' => true]]]],
  ```

- **The values in the texts**: `{{user.name}}`, `{{user.email}}`, `{{site.name}}`, `{{site.url}}`, `{{reset.url}}`,
  `{{reset.minutes}}`, `{{verify.hours}}`, `{{verify.url}}` only in `verifyEmail` and `verifyExistingEmail`,
  `{{verify.deadline}}` only in `verifyExistingEmail` and `{{user.password}}` only in `recoverPassword`. Add others in the model:

  ```php
  public static function notificationMergeFields(): array
  {
      return ['user.phone' => static fn (self $user) => $user->phone] + self::helloMergeFields();
  }
  ```

- **The layout**, with the logo and the links: `config/mail-templates.php`.
- **The class**, for another channel or other values. Extend the one of hello and give it the name that notifier-builder
  looks for:

  ```php
  namespace App\Notifications\Users\AccountCreated;

  class UsersNotification extends \ByTIC\Hello\Notifications\Users\AccountCreatedNotification
  {
  }
  ```

  Or keep any name and link it in `config/notifier-builder.php`:
  `'users' => ['accountCreated' => ['user' => ['notification' => WelcomeNotification::class]]]`.

If the channel stores the e-mails in the database, such as `emailDb`, the new password or the link is there too. Delete old
e-mails regularly.

## Login box for other applications

An application can show a login box and a login modal of the hello application in its own pages, if both are on the same root
domain and share the session.

In the hello application, add a controller for `/connect` and its actions:

```php
class ConnectController extends AbstractAuthenticationController // uses AbstractAuthenticationControllerTrait
{
    use ConnectControllerTrait;
}
```

In the pages of the other application:

```html
<div data-hello-connect data-locale="ro">
    <template><strong>Keep all your registrations in one place.</strong> Sign in or create an account.</template>
</div>
<script src="https://hello.example.com/connect/sdk" async></script>
```

- The page loads again after the user signs in or out. Listen for `hello:login` and `hello:logout` on the element and call
  `event.preventDefault()` to do something else.
- Write the text of the box in the `<template>`, with any HTML. It is shown only to the users that are not signed in. Without
  a template, the box has a general text from the translations `hello-connect.messages.optional` and `required`.
- Add `data-required` if the user cannot continue without an account. This only changes the box: **the application must also
  check the user on its server** and not show or save the form without one.
- The box has the classes `hello-connect-box` and `hello-connect-text`. Any CSS of the application for them wins.
- In a page embedded in the site of somebody else the login cannot work, because browsers do not send the session there. An
  optional box does not show, and a required one has a button that opens the page in a new window.
- Only the same root domain can show the login pages in an iframe (`ByTIC\Hello\Connect\Display`).
- Google and Facebook open in a window of their own, because they refuse to be in an iframe.
- A login page of the application that has its own view for the social buttons must do what `modules/social/oauth-btn.php` does
  for `connectDisplay`.

## External OAuth authorization server

`ByTIC\Hello\Oauth\External\Server` supports a public client using the authorization code grant with
S256 PKCE and rotating refresh tokens. It serves one configured resource and scope per instance.
The external integration uses League OAuth2 Server 9, PHP 8.2+ with MySQLi and a PSR-16 cache.
It is independent of the internal personal access server.

- Run the package's Phinx migrations, including `20261223000100`, and insert the application's scope into
  `oauth_scopes`. The migration keeps existing client IDs and secrets, defaults old clients to confidential,
  expands grant types and adds grant references and refresh revocation. Keep the migration history.
- Pass the same MySQLi connection used by the Hello repositories to `Authorizations` and `ClientMetadata`.
  Configure exact HTTPS client metadata URLs and callback allowlists. Provide an HTTPS JSON loader with
  TLS verification, bounded time and response size, and redirects disabled. Only configured URLs are fetched.
- Configure a dedicated RSA signing key, Defuse encryption key, HTTPS issuer and resource. Pass a callback
  `(string $subject, array $context): ?array` that rechecks the approved context and returns trusted token
  claims or `null` to deny permission. Keep the context small and free of secrets.
- Publish `Server::metadata()` as OAuth authorization server metadata. Validate before login, keep request
  parameters server-side, validate again on resume and protect approval with a session-bound CSRF token.
  Call `complete()` with the signed-in user and approved context, or `null` for denial. Use `error()` for
  League exceptions to preserve the issuer in callback URLs.
- Route form POSTs to `exchange()` and `revoke()`. Use `forUser()` and `revoke()` on `Authorizations` to
  manage connections. A transaction locks the grant during redemption. Refresh replay revokes the grant.
  Five-minute RS256 access tokens carry `iss`, `aud`, `sub`, `jti`, `client_id`, `authorization_id` and
  `scope`. Resource servers must verify the signature, type, time, issuer, audience and permissions.
  Local validation permits issued tokens to remain valid until expiry.

For integration tests, migrate a disposable local MySQL database named `oauth_test_*`. The lifecycle test
writes fixture rows. Configure `HELLO_MYSQL_USER` and `HELLO_MYSQL_PASSWORD` if required.

```sh
HELLO_MYSQL_TEST_DATABASE=oauth_test_flow php8.4 vendor/bin/phpunit tests/src/Oauth/External
```
