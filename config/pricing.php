<?php

/** El precio de Cobro Fácil (al mes, uno solo) y cómo se muestra en las demás monedas. */
return [
    // En la unidad más pequeña de la moneda, como toda la plata: el peso colombiano no lleva centavos.
    'amount' => 80000,
    'currency' => 'COP',

    // Cifras que quedan al convertir: 38.152 pesos argentinos se muestran 38.200.
    'significant_digits' => 3,

    // Un cambio que sube o baja más de tantas veces frente al guardado se toma como dato malo y no entra...
    'max_jump' => 2,
    // ...salvo que el guardado ya tenga más de estos días: ahí se acepta lo nuevo.
    'trust_days' => 7,
];
