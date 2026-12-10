/**
 * This file is part of simplysmart/shop.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

/**
 * Assety paczki shop budowane orkiestratorem polygonu (`npm run build` / `npm run dev` w projekcie,
 * vendor/simplysmart/polygon/bin/assets.mjs) do src/public/build/ (commitowany; `root: 'src'`). Zwykły obiekt
 * konfiguracji Vite, bez importu `vite` — zależności są w projekcie. `tailwind: true` doładowuje `@tailwindcss/vite`
 * z node_modules projektu (polygon docs/assety.md → „Tailwind w paczce”): paczka ma temat Tailwind z tokenami
 * Emerald & Ink (wyjątek od zasady SCSS, decyzja z planu paczki). Wejścia: Support\ShopAssets.
 */
export default {
    root: 'src',
    publicDir: false,
    tailwind: true,
    build: {
        rollupOptions: {
            input: [
                'resources/css/app.css',
                'resources/js/checkout.js',
            ],
        },
    },
};
