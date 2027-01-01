# Changelog

## 2.1.0 - Unreleased

### Added

- E-mails for a forgotten password, a changed password and a new account, sent by `bytic/notifier-builder` 2.2. The
  migrations put them in the database, in English or Romanian, and an admin edits them and turns them on or off. The last
  two are off at first. Each topic is linked to a notification class of hello, which the application can extend.
- `password_recovery.method` in `config/hello.php`: `link` sends a link to choose a new password, which works once and
  expires. `password`, as before, is the default.
- `ResetPasswordControllerTrait`, `ResetPasswordFormTrait` and a view for the page behind the link.

### Fixed

- The registration form without a captcha key refused everybody. It has no captcha now.
- On a strict MySQL, the first sign-in failed while it created the client for personal access.
- The service provider failed if the application had routes of Symfony, such as those from attributes.

### Not changed

- An application with the class `User_Email_Recover` sends that e-mail.
