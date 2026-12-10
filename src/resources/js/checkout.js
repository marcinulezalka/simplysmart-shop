/**
 * This file is part of simplysmart/shop.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/**
 * Wybór paczkomatu na mapie InPost (Geowidget v5, `<inpost-geowidget onpoint="onpointselect">`) w formularzu
 * zamówienia: wybrany punkt wpisuje kod do pola `shipping_point` i pokazuje adres punktu. Bez JavaScriptu klient
 * wpisuje kod paczkomatu w to samo pole.
 */
document.addEventListener('onpointselect', (event) => {
    const point = event.detail ?? event.details;
    if (!point || typeof point.name !== 'string') {
        return;
    }
    const input = document.getElementById('checkout-point');
    if (input) {
        input.value = point.name;
    }
    const label = document.getElementById('checkout-point-label');
    if (label) {
        const address = point.address ?? {};
        label.textContent = [point.name, address.line1, address.line2].filter(Boolean).join(', ');
    }
});
