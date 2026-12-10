<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/shop.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Shop\Support;

use Illuminate\Http\Response;

/**
 * Odpowiedź z plikiem PDF do pobrania (etykiety, faktury); nazwa pliku bez ukośników.
 */
final class PdfResponse
{
    public static function download(string $pdf, string $name): Response
    {
        return new Response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . str_replace(['/', '\\', '"'], '-', $name) . '.pdf"',
        ]);
    }
}
