<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\UserActivity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\HttpFoundation\Response;

/**
 * Log User Activity Middleware
 *
 * Logs all authenticated user actions to the user_activities table.
 * Uses queues for performance optimization.
 *
 * @package App\Http\Middleware
 */
class LogUserActivity
{
    /**
     * Routes to skip logging for.
     *
     * @var array<string>
     */
    protected array $skipRoutes = [
        'login',
        'logout',
        'register',
        'password.request',
        'password.reset',
        'verification.verify',
        'sanctum.csrf-cookie',
    ];

    /**
     * Route name patterns to skip (using wildcards).
     *
     * @var array<string>
     */
    protected array $skipRoutePatterns = [
        'telescope.*',
        'horizon.*',
        'debugbar.*',
        '_ignition.*',
    ];

    /**
     * HTTP methods to skip logging for.
     *
     * @var array<string>
     */
    protected array $skipMethods = [
        'HEAD',
        'OPTIONS',
    ];

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log for authenticated users
        if (!$request->user()) {
            return $response;
        }

        // Skip logging for certain routes and methods
        if ($this->shouldSkipLogging($request)) {
            return $response;
        }

        // Queue the activity logging for performance
        $this->queueActivityLog($request, $response);

        return $response;
    }

    /**
     * Determine if logging should be skipped for this request.
     *
     * @param \Illuminate\Http\Request $request
     * @return bool
     */
    protected function shouldSkipLogging(Request $request): bool
    {
        // Skip certain HTTP methods
        if (in_array($request->method(), $this->skipMethods, true)) {
            return true;
        }

        $routeName = $request->route()?->getName();

        // Skip if route name matches exact skip list
        if ($routeName && in_array($routeName, $this->skipRoutes, true)) {
            return true;
        }

        // Skip if route name matches patterns
        if ($routeName) {
            foreach ($this->skipRoutePatterns as $pattern) {
                if ($this->matchesPattern($routeName, $pattern)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if a route name matches a pattern (supports wildcards).
     *
     * @param string $routeName
     * @param string $pattern
     * @return bool
     */
    protected function matchesPattern(string $routeName, string $pattern): bool
    {
        $pattern = preg_quote($pattern, '/');
        $pattern = str_replace('\*', '.*', $pattern);

        return (bool) preg_match('/^' . $pattern . '$/', $routeName);
    }

    /**
     * Queue the activity log for processing.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Symfony\Component\HttpFoundation\Response $response
     * @return void
     */
    protected function queueActivityLog(Request $request, Response $response): void
    {
        try {
            $user = $request->user();
            $routeName = $request->route()?->getName() ?? 'unnamed';
            $method = $request->method();
            $url = $request->fullUrl();
            $statusCode = $response->getStatusCode();

            // Prepare activity data
            $activityData = [
                'user_id' => $user->id,
                'activity_type' => $this->determineActivityType($method, $routeName),
                'description' => $this->generateDescription($method, $routeName, $url),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'properties' => [
                    'route' => $routeName,
                    'method' => $method,
                    'url' => $url,
                    'status_code' => $statusCode,
                    'params' => $this->sanitizeParams($request->all()),
                ],
            ];

            // Queue the logging operation
            if (config('queue.default') !== 'sync') {
                Queue::push(function () use ($activityData) {
                    UserActivity::create($activityData);
                });
            } else {
                // Fallback to synchronous if queue is not configured
                UserActivity::create($activityData);
            }
        } catch (\Throwable $e) {
            // Silently fail to prevent disrupting the request
            // You can log this error to your logging system if needed
            logger()->error('Failed to log user activity', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Determine the activity type based on HTTP method and route.
     *
     * @param string $method
     * @param string $routeName
     * @return string
     */
    protected function determineActivityType(string $method, string $routeName): string
    {
        return match ($method) {
            'GET' => 'view',
            'POST' => str_contains($routeName, 'login') ? 'login' : 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            default => 'other',
        };
    }

    /**
     * Generate a human-readable description of the activity.
     *
     * @param string $method
     * @param string $routeName
     * @param string $url
     * @return string
     */
    protected function generateDescription(string $method, string $routeName, string $url): string
    {
        $action = match ($method) {
            'GET' => 'Viewed',
            'POST' => 'Created',
            'PUT', 'PATCH' => 'Updated',
            'DELETE' => 'Deleted',
            default => 'Accessed',
        };

        $resource = $this->extractResourceName($routeName, $url);

        return "{$action} {$resource}";
    }

    /**
     * Extract the resource name from route name or URL.
     *
     * @param string $routeName
     * @param string $url
     * @return string
     */
    protected function extractResourceName(string $routeName, string $url): string
    {
        // Try to extract from route name first
        if ($routeName && $routeName !== 'unnamed') {
            $parts = explode('.', $routeName);
            return ucfirst($parts[0] ?? 'resource');
        }

        // Fallback to URL path
        $path = parse_url($url, PHP_URL_PATH);
        $segments = array_filter(explode('/', $path));

        return ucfirst($segments[1] ?? 'page');
    }

    /**
     * Sanitize request parameters to remove sensitive data.
     *
     * @param array $params
     * @return array
     */
    protected function sanitizeParams(array $params): array
    {
        $sensitiveKeys = [
            'password',
            'password_confirmation',
            'current_password',
            'token',
            'api_key',
            'secret',
            'credit_card',
            'cvv',
        ];

        foreach ($sensitiveKeys as $key) {
            if (isset($params[$key])) {
                $params[$key] = '***REDACTED***';
            }
        }

        return $params;
    }
}
