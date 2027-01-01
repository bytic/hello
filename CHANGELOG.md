# Changelog

## 2.1.0 - Unreleased

### Added

- E-mails for a forgotten password, a changed password and a new account, sent by `bytic/notifier-builder` 2.2. Their first
  texts are in English and Romanian, and the application can change them or turn them off. The last two are off at first.
- `password_recovery.method` in `config/hello.php`: `link` sends a link to choose a new password, which works once and
  expires. `password`, as before, is the default.
- `ResetPasswordControllerTrait`, `ResetPasswordFormTrait` and a view for the page behind the link.

### Fixed

- The registration form without a captcha key refused everybody. It has no captcha now.
- The service provider failed if the application had routes of Symfony, such as those from attributes.

### Not changed

- An application with the class `User_Email_Recover` sends that e-mail.
