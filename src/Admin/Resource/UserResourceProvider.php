<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Horde\Admin\Resource;

use Horde\Core\Admin\Resource\AdminResourceDescriptor;
use Horde\Core\Admin\Resource\AdminResourceException;
use Horde\Core\Admin\Resource\AdminResourceProvider;
use Horde\Core\Auth\AuthNotSupportedException;
use Horde\Core\Auth\AuthService;

/**
 * Admin resource provider for "horde.user".
 *
 * Presents user accounts as a uniform admin resource. Listing/search depend
 * on the auth backend's enumeration support.
 *
 * @category Horde
 * @package  Horde
 * @license  http://www.horde.org/licenses/lgpl21 LGPL 2.1
 */
final class UserResourceProvider implements AdminResourceProvider
{
    public function __construct(
        private readonly AuthService $auth,
    ) {}

    public function type(): string
    {
        return 'horde.user';
    }

    public function descriptor(): AdminResourceDescriptor
    {
        $operations = ['get', 'create', 'delete'];
        if ($this->auth->supportsListing()) {
            array_unshift($operations, 'list');
            $operations[] = 'search';
        }

        return new AdminResourceDescriptor(
            type: 'horde.user',
            operations: $operations,
            identity: ['id'],
            searchFields: ['id'],
            schema: self::SCHEMA,
            description: 'user',
        );
    }

    /**
     * JSON Schema (Draft 2020-12) for a user instance, with x-horde-*
     * behavioural metadata the registry projects into operation schemas.
     */
    private const SCHEMA = [
        '$schema' => 'https://json-schema.org/draft/2020-12/schema',
        'type' => 'object',
        'x-horde-resource' => [
            'type' => 'horde.user',
            'version' => 'v1',
            'identity' => ['id'],
            'searchFields' => ['id'],
        ],
        'properties' => [
            'id' => [
                'type' => 'string',
                'description' => 'Username',
                'x-horde-searchable' => true,
                'x-horde-creatable' => true,
                'x-horde-modifiable' => false,
            ],
            'password' => [
                'type' => 'string',
                'description' => 'Initial password (write-only, create)',
                'x-horde-creatable' => true,
            ],
        ],
        'required' => ['id'],
    ];

    public function list(array $params): array
    {
        if (!$this->auth->supportsListing()) {
            throw AdminResourceException::notSupported('The auth backend does not support listing users.');
        }

        $usernames = $this->auth->listUsers(true);

        return ['items' => array_map([$this, 'represent'], $usernames)];
    }

    public function get(string $id): array
    {
        try {
            $exists = $this->auth->exists($id);
        } catch (AuthNotSupportedException $e) {
            throw AdminResourceException::notSupported($e->getMessage(), $e);
        }

        if (!$exists) {
            throw AdminResourceException::notFound("User not found: {$id}");
        }

        return $this->represent($id);
    }

    public function create(array $data): array
    {
        $username = (string) ($data['id'] ?? $data['username'] ?? '');
        if ($username === '') {
            throw AdminResourceException::invalidRequest('Creating a user requires an id (username).');
        }

        $credentials = [];
        if (isset($data['password'])) {
            $credentials['password'] = (string) $data['password'];
        }

        try {
            $this->auth->createUser($username, $credentials);
        } catch (AuthNotSupportedException $e) {
            throw AdminResourceException::notSupported($e->getMessage(), $e);
        }

        return $this->represent($username);
    }

    public function update(string $id, array $patch): array
    {
        // Password changes are a dedicated operation on the REST API.
        throw AdminResourceException::notSupported('horde.user does not support update.');
    }

    public function delete(string $id): void
    {
        try {
            $this->auth->deleteUser($id);
        } catch (AuthNotSupportedException $e) {
            throw AdminResourceException::notSupported($e->getMessage(), $e);
        }
    }

    public function search(array $filter): array
    {
        if (!$this->auth->supportsListing()) {
            throw AdminResourceException::notSupported('The auth backend does not support searching users.');
        }

        $needle = $this->firstStringValue($filter) ?? '';

        try {
            $usernames = $this->auth->searchUsers($needle);
        } catch (AuthNotSupportedException $e) {
            throw AdminResourceException::notSupported($e->getMessage(), $e);
        }

        return ['items' => array_map([$this, 'represent'], $usernames)];
    }

    /**
     * Represent a user as an array suitable for the admin resource API.
     *
     * @return array{id: string}
     */
    private function represent(string $username): array
    {
        return ['id' => $username];
    }

    private function firstStringValue(array $filter): ?string
    {
        foreach ($filter as $value) {
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
