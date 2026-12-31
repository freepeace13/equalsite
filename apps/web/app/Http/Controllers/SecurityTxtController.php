<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Serves /.well-known/security.txt (RFC 9116) with this instance's own contact
 * address, so self-hosted installs don't advertise somebody else's inbox.
 */
class SecurityTxtController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [
            'Contact: mailto:'.config('services.support.email'),
            'Expires: '.now()->addMonths(6)->toIso8601ZuluString(),
            'Preferred-Languages: en',
        ];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
