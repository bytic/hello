<?php

declare(strict_types=1);

return [
    'hello-notifications.recoverPassword.subject' => 'Parola ta nouă',
    'hello-notifications.recoverPassword.content' => '<h1>Parola ta nouă</h1>'
        . '<p>Bună, {{user.name}},</p>'
        . '<p>Ai cerut o parolă nouă pentru contul {{user.email}}. Aceasta este:</p>'
        . '<p><strong>{{user.password}}</strong></p>'
        . '<p>Te rugăm să o schimbi după ce te autentifici.</p>',

    'hello-notifications.resetPassword.subject' => 'Alege o parolă nouă',
    'hello-notifications.resetPassword.content' => '<h1>Alege o parolă nouă</h1>'
        . '<p>Bună, {{user.name}},</p>'
        . '<p>Cineva a cerut resetarea parolei pentru contul {{user.email}}. Dacă ai fost tu, alege una nouă:</p>'
        . '<p><a class="button" href="{{reset.url}}">Alege o parolă nouă</a></p>'
        . '<p>Linkul poate fi folosit o singură dată și expiră în {{reset.minutes}} de minute.</p>'
        . '<p>Dacă nu ai fost tu, ignoră acest e-mail. Parola ta rămâne aceeași.</p>',

    'hello-notifications.accountPasswordChanged.subject' => 'Parola ta a fost schimbată',
    'hello-notifications.accountPasswordChanged.content' => '<h1>Parola ta a fost schimbată</h1>'
        . '<p>Bună, {{user.name}},</p>'
        . '<p>Parola contului {{user.email}} a fost schimbată.</p>'
        . '<p>Dacă nu ai fost tu, resetează parola acum și contactează-ne.</p>',

    'hello-notifications.accountCreated.subject' => 'Bine ai venit, {{user.name}}',
    'hello-notifications.accountCreated.content' => '<h1>Contul tău este gata</h1>'
        . '<p>Bună, {{user.name}},</p>'
        . '<p>Te poți autentifica cu adresa de e-mail {{user.email}}.</p>',

    'hello-notifications.verifyEmail.subject' => 'Confirmă adresa de e-mail',
    'hello-notifications.verifyEmail.content' => '<h1>Confirmă adresa de e-mail</h1>'
        . '<p>Bună, {{user.name}},</p>'
        . '<p>Confirmă că {{user.email}} este adresa ta de e-mail:</p>'
        . '<p><a class="button" href="{{verify.url}}">Confirmă adresa</a></p>'
        . '<p>Linkul poate fi folosit timp de {{verify.hours}} ore. Dacă nu ai creat tu acest cont, ignoră acest e-mail.</p>',

    'hello-notifications.verifyExistingEmail.subject' => 'Confirmă adresa de e-mail până pe {{verify.deadline}}',
    'hello-notifications.verifyExistingEmail.content' => '<h1>Confirmă adresa de e-mail</h1>'
        . '<p>Bună, {{user.name}},</p>'
        . '<p>Ca să te poți autentifica și după {{verify.deadline}}, confirmă că {{user.email}} este adresa ta de e-mail:</p>'
        . '<p><a class="button" href="{{verify.url}}">Confirmă adresa</a></p>'
        . '<p>Linkul poate fi folosit până pe {{verify.deadline}}. Dacă ai confirmat deja, ignoră acest e-mail.</p>',
];
