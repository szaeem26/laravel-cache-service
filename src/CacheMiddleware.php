<?php

namespace LaravelCacheService;

use Closure;

class CacheMiddleware
{
    /**
     * Handle request and return cached response if ETag matches.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @param string $key
     * @return \Illuminate\Http\Response
     */
    public function handle($request, Closure $next, $key)
    {
        $etag = CacheService::getEtag($key);
        if ($etag && $request->getETags() && in_array($etag, $request->getETags())) {
            return response()->json(null, 304)->header('ETag', $etag);
        }

        $response = $next($request);
        $data = json_decode($response->getContent(), true);
        $newEtag = md5(json_encode($data));
        $response->headers->set('ETag', $newEtag);

        return $response;
    }
}