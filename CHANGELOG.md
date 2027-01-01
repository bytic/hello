# Changelog

## 2.3.0 - 2027-01-02

### Added

- `email_verification.grace` in `config/hello.php`: with the mode `required`, the users from before the verification get a
  link at their next sign-in and can still sign in for this time, in seconds. The e-mail is the new topic
  `verifyExistingEmail`. The login box and the page after the sign-in show the last day. It is off by default.
- A user who is refused because the address is not confirmed, and whose link expired, gets another link.
- The page that asks to confirm the e-mail address has a link to sign in. It keeps `display` and `redirect`, so the user
  can continue in the login modal after opening the link from the e-mail.

## 2.2.2 - 2027-01-02

### Fixed

- The sign-in with Google or Facebook used the class `Nip\Session\Utility\Session`, which bytic/session 2 does not have.
  It uses `Bytic\Session\Utility\Session` now, and bytic/session 2 is required.

## 2.2.1 - 2027-01-01

### Changed

- The default texts of the e-mails to users have a title, and a button instead of a plain link. They go with the new look
  of bytic/mail-templates 2.2. Texts that are already in the tables of notifier-builder stay as they are.

## 2.2.0 - 2027-01-01

### Added

- `email_verification` in `config/hello.php`: the user confirms the e-mail address with a link, before the first sign-in
  (`required`) or later (`reminder`). It is off by default. `VerifyEmailControllerTrait` is the page for it.
- A migration that adds the JSON column `metadata`, empty at first, to the table of the users, if there is none.
- The trait `HasMetadata`, which `UserTrait` has: `$user->metadata` is a `UserMetadata` object that is saved in that
  column. It extends `Metadata` of bytic/data-objects.

### Fixed

- A token without scopes stopped the next sign-in of its user if the column `scopes` was NULL.

## 2.1.0 - 2027-01-01

### Added

- E-mails for a forgotten password, a changed password and a new account, sent by `bytic/notifier-builder` 2.2. An admin
  edits them and turns them on or off in its tables. Without those tables they have the texts of the translations, in
  English or Romanian. The last two are off at first. Each topic is linked to a notification class of hello, which the
  application can extend.
- `password_recovery.method` in `config/hello.php`: `link` sends a link to choose a new password, which works once and
  expires. `password`, as before, is the default.
- `ResetPasswordControllerTrait`, `ResetPasswordFormTrait` and a view for the page behind the link.

### Fixed

- The registration form without a captcha key refused everybody. It has no captcha now.
- On a strict MySQL, the first sign-in failed while it created the client for personal access.
- The service provider failed if the application had routes of Symfony, such as those from attributes.
- A translation of the application wins over that of hello for the same key.

### Not changed

- An application with the class `User_Email_Recover` sends that e-mail.
