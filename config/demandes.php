<?php

/*
|--------------------------------------------------------------------------
| Module Demandes
|--------------------------------------------------------------------------
*/

return [

    'notifications' => [
        // Notifications internes (cloche, toujours actives) et e-mail à chaque étape du circuit,
        // activé par défaut. Les e-mails partent par le mailer configuré (MAIL_MAILER) ;
        // en local, MAIL_MAILER=log les écrit dans storage/logs/laravel.log.
        // DEMANDES_NOTIFICATIONS_MAIL=false pour ne garder que la cloche.
        'mail' => (bool) env('DEMANDES_NOTIFICATIONS_MAIL', true),
    ],

];
