<?php
return [
    'name' => 'Optique Services',
    'phones' => [
        ['tel' => '+22376882712', 'display' => '76 88 27 12'],
        ['tel' => '+22365868757', 'display' => '65 86 87 57'],
    ],
    'whatsapp' => '22376882712',
    'appointment_slots' => ['10:00', '11:00', '14:00', '15:00', '16:00'],
    'saturday_slots' => ['10:00', '11:00'],

    /*
     | Informations légales affichées sur /mentions-legales et /confidentialite.
     | Remplacer chaque "[À compléter]" avant la mise en ligne.
     */
    'legal' => [
        'company'          => env('SHOP_LEGAL_COMPANY', '[À compléter : raison sociale et forme juridique]'),
        'address'          => env('SHOP_LEGAL_ADDRESS', 'Station TOTAL près de la Place CAN, ACI 2000, Bamako, Mali'),
        'rccm'             => env('SHOP_LEGAL_RCCM', '[À compléter]'),
        'nif'              => env('SHOP_LEGAL_NIF', '[À compléter]'),
        'director'         => env('SHOP_LEGAL_DIRECTOR', '[À compléter : responsable de la publication]'),
        'email'            => env('SHOP_LEGAL_EMAIL', '[À compléter : e-mail de contact]'),
        'host'             => env('SHOP_LEGAL_HOST', '[À compléter : nom, adresse et site de l’hébergeur]'),
        // Durées de conservation proposées : à valider avec un juriste.
        'retention_prescriptions' => env('SHOP_RETENTION_PRESCRIPTIONS', '3 ans après la dernière visite'),
        'retention_customers'     => env('SHOP_RETENTION_CUSTOMERS', '3 ans après le dernier contact'),
    ],
];
