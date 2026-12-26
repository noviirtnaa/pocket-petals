<?php

declare(strict_types=1);

namespace PocketPetals\Api;

use DomainException;
use InvalidArgumentException;
use JsonException;
use PocketPetals\Backend\Contracts\AuthorizationServiceInterface;
use RuntimeException;
use Throwable;
use UnexpectedValueException;

final class Router
{
    public function __construct(
        private readonly Controllers\ProductController $products,
        private readonly Controllers\CategoryController $categories,
        private readonly Controllers\TransactionController $transactions,
        private readonly AuthorizationServiceInterface $authorization
    ) {
    }

    /**
     * @param array<string, string> $headers
     */
    public function handle(
        string $method,
        string $requestUri,
        array $headers,
        string $rawBody
    ): JsonResponse {
        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path)) {
            return JsonResponse::error('not_found', 'Route tidak ditemukan.', 404);
        }

        $method = strtoupper($method);
        $route = $this->matchRoute($path, $method);
        if ($route === null) {
            return JsonResponse::error('not_found', 'Route tidak ditemukan.', 404);
        }

        [$allowedMethods, $controller, $action, $parameters, $requiresBody] = $route;
        if (!in_array($method, $allowedMethods, true)) {
            return JsonResponse::error(
                'method_not_allowed',
                'Method tidak didukung untuk route ini.',
                405,
                ['Allow' => implode(', ', $allowedMethods)]
            );
        }

        $query = [];
        $queryString = parse_url($requestUri, PHP_URL_QUERY);
        if (is_string($queryString)) {
            parse_str($queryString, $query);
        }

        $isPublicProductsRoute = $path === '/api/products' && $method === 'GET';
        $accessToken = null;
        if (!$isPublicProductsRoute) {
            $accessToken = $this->getAccessToken($headers);
            if ($accessToken === null) {
                return JsonResponse::error(
                    'unauthorized',
                    'Access token Bearer diperlukan.',
                    401
                );
            }
        }

        if ($this->requiresAdminRole($path, $method, $query)) {
            try {
                $role = $this->authorization->getRole($accessToken ?? '');
            } catch (RuntimeException $exception) {
                if (preg_match('/HTTP (?:401|403)\b/', $exception->getMessage()) === 1) {
                    return JsonResponse::error(
                        'unauthorized',
                        'Access token tidak valid atau tidak memiliki izin.',
                        401
                    );
                }

                return JsonResponse::error(
                    'upstream_unavailable',
                    'Layanan Supabase tidak dapat memverifikasi role pengguna.',
                    502
                );
            }

            if ($role === null) {
                return JsonResponse::error(
                    'unauthorized',
                    'Access token tidak valid atau profil pengguna tidak tersedia.',
                    401
                );
            }

            if ($role !== 'admin') {
                return JsonResponse::error(
                    'forbidden',
                    'Operasi ini hanya dapat dilakukan oleh admin.',
                    403
                );
            }
        }

        if ($path === '/api/transactions'
            && $method === 'GET'
            && isset($query['user_id'])
        ) {
            try {
                $userId = $this->authorization->getUserId($accessToken ?? '');
            } catch (RuntimeException $exception) {
                if (preg_match('/HTTP (?:401|403)\b/', $exception->getMessage()) === 1) {
                    return JsonResponse::error(
                        'unauthorized',
                        'Access token tidak valid atau tidak memiliki izin.',
                        401
                    );
                }

                return JsonResponse::error(
                    'upstream_unavailable',
                    'Layanan Supabase tidak dapat memverifikasi identitas pengguna.',
                    502
                );
            }

            if ($userId === null) {
                return JsonResponse::error(
                    'unauthorized',
                    'Access token tidak valid.',
                    401
                );
            }

            if (!is_string($query['user_id']) || $query['user_id'] !== $userId) {
                return JsonResponse::error(
                    'forbidden',
                    'Transaksi hanya dapat dibaca oleh pemiliknya.',
                    403
                );
            }
        }

        $body = null;
        if ($requiresBody) {
            try {
                $decoded = json_decode($rawBody, false, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return JsonResponse::error(
                    'invalid_json',
                    'Request body harus berupa JSON object yang valid.',
                    400
                );
            }

            if (!$decoded instanceof \stdClass) {
                return JsonResponse::error(
                    'invalid_json',
                    'Request body harus berupa JSON object yang valid.',
                    400
                );
            }
            $body = get_object_vars($decoded);
        }

        try {
            $arguments = array_merge(
                $parameters,
                [$accessToken, $body, $query]
            );
            return call_user_func_array([$controller, $action], $arguments);
        } catch (UnexpectedValueException $exception) {
            return JsonResponse::error(
                'validation_failed',
                $exception->getMessage(),
                422
            );
        } catch (DomainException $exception) {
            return JsonResponse::error(
                'conflict',
                $exception->getMessage(),
                409
            );
        } catch (InvalidArgumentException $exception) {
            return JsonResponse::error(
                'not_found',
                $exception->getMessage(),
                404
            );
        } catch (RuntimeException $exception) {
            if (preg_match('/HTTP (?:401|403)\b/', $exception->getMessage()) === 1) {
                return JsonResponse::error(
                    'unauthorized',
                    'Access token tidak valid atau tidak memiliki izin.',
                    401
                );
            }

            return JsonResponse::error(
                'upstream_unavailable',
                'Layanan Supabase tidak dapat dihubungi.',
                502
            );
        } catch (Throwable $exception) {
            error_log(sprintf(
                'Pocket Petals API error: %s (%s)',
                $exception->getMessage(),
                $exception::class
            ));

            return JsonResponse::error(
                'internal_error',
                'Terjadi kesalahan internal.',
                500
            );
        }
    }

    /**
     * @param array<string, mixed> $query
     */
    private function requiresAdminRole(string $path, string $method, array $query): bool
    {
        if (str_starts_with($path, '/api/admin/products')) {
            return true;
        }

        if ($path === '/api/categories'
            || preg_match('#^/api/categories/[^/]+$#', $path) === 1
        ) {
            return $method !== 'GET';
        }

        if ($path === '/api/transactions' && $method === 'GET') {
            return !isset($query['user_id']);
        }

        return $method === 'PATCH'
            && preg_match('#^/api/transactions/[^/]+/status$#', $path) === 1;
    }

    /**
     * @return array{
     *   0: list<string>,
     *   1: object,
     *   2: string,
     *   3: list<string>,
     *   4: bool
     * }|null
     */
    private function matchRoute(string $path, string $method): ?array
    {
        $routes = [
            ['#^/api/products$#', ['GET'], $this->products, 'publicIndex', [], false],
            ['#^/api/admin/products$#', ['GET'], $this->products, 'adminIndex', [], false],
            ['#^/api/admin/products$#', ['POST'], $this->products, 'create', [], true],
            ['#^/api/admin/products/([^/]+)$#', ['GET'], $this->products, 'show', 1, false],
            ['#^/api/admin/products/([^/]+)$#', ['PATCH'], $this->products, 'update', 1, true],
            ['#^/api/admin/products/([^/]+)$#', ['DELETE'], $this->products, 'delete', 1, false],
            ['#^/api/categories$#', ['GET'], $this->categories, 'index', [], false],
            ['#^/api/categories$#', ['POST'], $this->categories, 'create', [], true],
            ['#^/api/categories/([^/]+)$#', ['GET'], $this->categories, 'show', 1, false],
            ['#^/api/categories/([^/]+)$#', ['PATCH'], $this->categories, 'update', 1, true],
            ['#^/api/categories/([^/]+)$#', ['DELETE'], $this->categories, 'delete', 1, false],
            ['#^/api/transactions$#', ['POST'], $this->transactions, 'create', [], true],
            ['#^/api/transactions$#', ['GET'], $this->transactions, 'index', [], false],
            ['#^/api/transactions/([^/]+)/status$#', ['PATCH'], $this->transactions, 'updateStatus', 1, true],
        ];

        $matchedMethods = [];
        $selectedRoute = null;
        foreach ($routes as [$pattern, $methods, $controller, $action, $captureCount, $requiresBody]) {
            if (preg_match($pattern, $path, $matches) !== 1) {
                continue;
            }

            $matchedMethods = array_values(array_unique(array_merge(
                $matchedMethods,
                $methods
            )));
            $parameters = [];
            if ($captureCount !== []) {
                $id = rawurldecode($matches[1]);
                if ($id === '' || str_contains($id, '/')) {
                    return null;
                }
                $parameters[] = $id;
            }

            if (in_array($method, $methods, true)) {
                $selectedRoute = [
                    $controller,
                    $action,
                    $parameters,
                    $requiresBody,
                ];
            }
        }

        if ($matchedMethods === []) {
            return null;
        }

        if ($selectedRoute === null) {
            return [$matchedMethods, $this->products, '', [], false];
        }

        return [
            $matchedMethods,
            $selectedRoute[0],
            $selectedRoute[1],
            $selectedRoute[2],
            $selectedRoute[3],
        ];
    }

    /**
     * @param array<string, string> $headers
     */
    private function getAccessToken(array $headers): ?string
    {
        $authorization = null;
        foreach ($headers as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $authorization = $value;
                break;
            }
        }

        if (!is_string($authorization)
            || preg_match('/^Bearer\s+(.+)$/i', trim($authorization), $matches) !== 1
        ) {
            return null;
        }

        $token = trim($matches[1]);
        return $token !== '' ? $token : null;
    }
}
