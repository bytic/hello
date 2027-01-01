<?php

declare(strict_types=1);

return [
    'hello-notifications.recoverPassword.subject' => 'Your new password',
    'hello-notifications.recoverPassword.content' => '<h1>Your new password</h1>'
        . '<p>Hello {{user.name}},</p>'
        . '<p>You asked for a new password for your account {{user.email}}. It is:</p>'
        . '<p><strong>{{user.password}}</strong></p>'
        . '<p>Please change it after you sign in.</p>',

    'hello-notifications.resetPassword.subject' => 'Choose a new password',
    'hello-notifications.resetPassword.content' => '<h1>Choose a new password</h1>'
        . '<p>Hello {{user.name}},</p>'
        . '<p>Somebody asked to reset the password of your account {{user.email}}. If it was you, choose a new one:</p>'
        . '<p><a class="button" href="{{reset.url}}">Choose a new password</a></p>'
        . '<p>The link works once, for {{reset.minutes}} minutes.</p>'
        . '<p>If it was not you, ignore this e-mail. Your password stays the same.</p>',

    'hello-notifications.accountPasswordChanged.subject' => 'Your password was changed',
    'hello-notifications.accountPasswordChanged.content' => '<h1>Your password was changed</h1>'
        . '<p>Hello {{user.name}},</p>'
        . '<p>The password of your account {{user.email}} was changed.</p>'
        . '<p>If it was not you, reset your password now and contact us.</p>',

    'hello-notifications.accountCreated.subject' => 'Welcome, {{user.name}}',
    'hello-notifications.accountCreated.content' => '<h1>Your account is ready</h1>'
        . '<p>Hello {{user.name}},</p>'
        . '<p>Sign in with the e-mail address {{user.email}}.</p>',

    'hello-notifications.verifyEmail.subject' => 'Confirm your e-mail address',
    'hello-notifications.verifyEmail.content' => '<h1>Confirm your e-mail address</h1>'
        . '<p>Hello {{user.name}},</p>'
        . '<p>Confirm that {{user.email}} is your e-mail address:</p>'
        . '<p><a class="button" href="{{verify.url}}">Confirm my address</a></p>'
        . '<p>The link works for {{verify.hours}} hours. If you did not make this account, ignore this e-mail.</p>',

    'hello-notifications.verifyExistingEmail.subject' => 'Confirm your e-mail address by {{verify.deadline}}',
    'hello-notifications.verifyExistingEmail.content' => '<h1>Confirm your e-mail address</h1>'
        . '<p>Hello {{user.name}},</p>'
        . '<p>To keep signing in after {{verify.deadline}}, confirm that {{user.email}} is your e-mail address:</p>'
        . '<p><a class="button" href="{{verify.url}}">Confirm my address</a></p>'
        . '<p>The link works until {{verify.deadline}}. If you confirmed already, ignore this e-mail.</p>',
];
