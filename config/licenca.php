<?php

/*
| Credenciais da página de renovação da licença. Definem-se apenas no .env;
| enquanto estiverem vazias, a renovação fica desactivada.
*/
return [
    'email' => env('LICENCA_EMAIL'),
    'codigo' => env('LICENCA_CODIGO'),
];
