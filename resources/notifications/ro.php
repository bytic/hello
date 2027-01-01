<?php

declare(strict_types=1);

return [
    'recoverPassword' => [
        'subject' => 'Parola ta nouă',
        'content' => '<p>Bună, {{user.name}},</p>'
            . '<p>Ai cerut o parolă nouă pentru contul {{user.email}}. Aceasta este:</p>'
            . '<p><strong>{{user.password}}</strong></p>'
            . '<p>Te rugăm să o schimbi după ce te autentifici.</p>',
    ],
    'resetPassword' => [
        'subject' => 'Alege o parolă nouă',
        'content' => '<p>Bună, {{user.name}},</p>'
            . '<p>Cineva a cerut resetarea parolei pentru contul {{user.email}}. Dacă ai fost tu, alege una nouă:</p>'
            . '<p><a href="{{reset.url}}">Alege o parolă nouă</a></p>'
            . '<p>Linkul poate fi folosit o singură dată și expiră în {{reset.minutes}} de minute.</p>'
            . '<p>Dacă nu ai fost tu, ignoră acest e-mail. Parola ta rămâne aceeași.</p>',
    ],
    'accountPasswordChanged' => [
        'subject' => 'Parola ta a fost schimbată',
        'content' => '<p>Bună, {{user.name}},</p>'
            . '<p>Parola contului {{user.email}} a fost schimbată.</p>'
            . '<p>Dacă nu ai fost tu, resetează parola acum și contactează-ne.</p>',
    ],
    'accountCreated' => [
        'subject' => 'Bine ai venit, {{user.name}}',
        'content' => '<p>Bună, {{user.name}},</p>'
            . '<p>Contul tău este gata. Te poți autentifica cu adresa de e-mail {{user.email}}.</p>',
    ],
];
