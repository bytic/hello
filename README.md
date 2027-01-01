# hello
Auth Module for bytic framework 

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bytic/hello.svg?style=flat-square)](https://packagist.org/packages/bytic/hello)
[![Latest Stable Version](https://poser.pugx.org/bytic/hello/v/stable)](https://packagist.org/packages/bytic/hello)
[![Latest Unstable Version](https://poser.pugx.org/bytic/hello/v/unstable)](https://packagist.org/packages/bytic/hello)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)

[![Build Status](https://img.shields.io/travis/bytic/hello/master.svg?style=flat-square)](https://travis-ci.org/bytic/framework)
[![Quality Score](https://img.shields.io/scrutinizer/g/bytic/hello.svg?style=flat-square)](https://scrutinizer-ci.com/g/bytic/hello)
[![StyleCI](https://styleci.io/repos/175367650/shield?branch=master)](https://styleci.io/repos/175367650)
[![Total Downloads](https://img.shields.io/packagist/dt/bytic/hello.svg?style=flat-square)](https://packagist.org/packages/bytic/hello)

### INSPIRATION
* https://github.com/rhertogh/yii2-oauth2-server/tree/master
* https://github.com/bshaffer/oauth2-server-php
* https://github.com/authbucket/oauth2-php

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
