<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Self Registration
    |--------------------------------------------------------------------------
    |
    | When enabled, employees can create their own account from the login
    | screen. New accounts always get the "employee" role; administrators
    | promote people to department head or executive.
    |
    */

    'allow_registration' => (bool) env('ALLOW_REGISTRATION', true),

    /*
    |--------------------------------------------------------------------------
    | Notification events
    |--------------------------------------------------------------------------
    |
    | Every ticket notification belongs to one of these events. Administrators
    | choose per event whether it rings / pops up and whether it is emailed.
    |
    */

    'events' => [
        'new_ticket' => ['label' => 'New ticket received', 'description' => 'A ticket is raised with (or transferred to) a department — sent to its head.'],
        'assigned' => ['label' => 'Ticket assigned to me', 'description' => 'A head assigns or reassigns a ticket to an executive.'],
        'status' => ['label' => 'Ticket status updates', 'description' => 'Requester is told their ticket was assigned, resolved, put on hold, closed or reopened.'],
        'reply' => ['label' => 'Replies & internal notes', 'description' => 'Someone replies on a ticket you raised or work on.'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Setting defaults
    |--------------------------------------------------------------------------
    |
    | Used until an administrator saves a value on the Settings page.
    |
    */

    'defaults' => [
        'alerts.popup' => true,
        'alerts.sound' => true,
        'alerts.sound_type' => 'chime',
        'alerts.volume' => 70,
        'alerts.repeat' => 2,
        'alerts.poll_seconds' => 15,
        'alerts.desktop' => true,
        'alerts.ring.new_ticket' => true,
        'alerts.ring.assigned' => true,
        'alerts.ring.status' => false,
        'alerts.ring.reply' => false,

        'mail.enabled' => true,
        'mail.event.new_ticket' => true,
        'mail.event.assigned' => true,
        'mail.event.status' => true,
        'mail.event.reply' => true,

        'mail.mailer' => env('MAIL_MAILER', 'log'),
        'mail.host' => env('MAIL_HOST', '127.0.0.1'),
        'mail.port' => (int) env('MAIL_PORT', 587),
        'mail.encryption' => 'tls',
        'mail.username' => env('MAIL_USERNAME'),
        'mail.password' => null,
        'mail.from_address' => env('MAIL_FROM_ADDRESS', 'helpdesk@example.com'),
        'mail.from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'ServiceDesk')),
    ],

    'sound_types' => [
        'chime' => 'Chime (two soft notes)',
        'bell' => 'Bell (ring)',
        'ding-dong' => 'Ding-dong (doorbell)',
        'beep' => 'Beep (three short beeps)',
    ],

];
