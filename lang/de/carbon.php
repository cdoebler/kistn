<?php

/*
|--------------------------------------------------------------------------
| Carbon Locale Overrides
|--------------------------------------------------------------------------
|
| Merged into Carbon's German locale data at boot. Carbon abbreviates months
| without a period ("Dez", "Mär"); German typography uses "Dez." and keeps
| short month names whole ("März", "Juni").
|
*/

return [

    'months_short' => ['Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.'],

];
