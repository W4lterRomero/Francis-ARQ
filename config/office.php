<?php

/*
| Identity of the office that uses the app. To give it to another office, change these values, the logo in
| resources/views/components/office-logo.blade.php and the colors at the top of resources/css/app.css.
*/
return [
    'name' => env('OFFICE_NAME', 'FRANCIS'),
    'tagline' => env('OFFICE_TAGLINE', 'Estudio de Arquitectura'),
];
