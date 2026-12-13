<?php

declare(strict_types=1);

namespace Tinker\Api;

use Psr\Http\Client\ClientExceptionInterface;
use Tinker\Config\Endpoints;
use Tinker\Exception\ApiException;
use Tinker\Exception\NetworkException;

final class ProductManager extends BaseManager
{
    /**
     * @return array<int, array<string, mixed>>
     *
     * @throws NetworkException
     * @throws ApiException
     * @throws ClientExceptionInterface
     */
    public function list(int|null $limit = null, string|null $type = null): array
    {
        $query = http_build_query(['limit' => $limit, 'type' => $type]);

        /** @var array<int, array<string, mixed>> $result */
        $result = $this->request('GET', Endpoints::PRODUCTS_PATH.('' === $query ? '' : '?'.$query));

        return $result;
    }

    /**
     * @param array<string, mixed> $request
     *
     * @return array<string, mixed>
     *
     * @throws NetworkException
     * @throws ApiException
     * @throws ClientExceptionInterface
     */
    public function create(array $request): array
    {
        return $this->request('POST', Endpoints::PRODUCTS_PATH, $request);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws NetworkException
     * @throws ApiException
     * @throws ClientExceptionInterface
     */
    public function get(string $id): array
    {
        return $this->request('GET', $this->path($id));
    }

    /**
     * @param array<string, mixed> $request
     *
     * @return array<string, mixed>
     *
     * @throws NetworkException
     * @throws ApiException
     * @throws ClientExceptionInterface
     */
    public function update(string $id, array $request): array
    {
        return $this->request('PATCH', $this->path($id), $request);
    }

    private function path(string $id): string
    {
        return Endpoints::PRODUCTS_PATH.'/'.rawurlencode($id);
    }
}
