<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\IpGuard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockBlockedIp
{
    public function __construct(private readonly IpGuard $ipGuard) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->ipGuard->shouldSkip($request)) {
            return $next($request);
        }

        $ip = (string) $request->ip();
        if ($ip !== '' && $this->ipGuard->isBlocked($ip)) {
            abort(403, 'دسترسی از این آدرس مجاز نیست.');
        }

        $this->ipGuard->enforcePathRules($request);

        if ($ip !== '' && $this->ipGuard->isBlocked($ip)) {
            abort(403, 'دسترسی از این آدرس مجاز نیست.');
        }

        return $next($request);
    }
}
