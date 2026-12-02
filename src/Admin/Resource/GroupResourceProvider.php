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
use Horde\Core\Service\Exception\GroupExistsException;
use Horde\Core\Service\Exception\GroupNotFoundException;
use Horde\Core\Service\GroupService;

/**
 * Admin resource provider for "horde.group" over GroupService.
 *
 * Normalizes GroupService's typed surface into the uniform admin resource
 * representation.
 *
 * @category Horde
 * @package  Horde
 * @license  http://www.horde.org/licenses/lgpl21 LGPL 2.1
 */
final class GroupResourceProvider implements AdminResourceProvider
{
    public function __construct(
        private readonly GroupService $groups,
    ) {}

    public function type(): string
    {
        return 'horde.group';
    }

    public function descriptor(): AdminResourceDescriptor
    {
        $operations = ['list', 'get', 'search'];
        if (!$this->groups->isReadOnly()) {
            $operations[] = 'create';
            $operations[] = 'delete';
        }

        return new AdminResourceDescriptor(
            type: 'horde.group',
            operations: $operations,
            identity: ['id'],
            searchFields: ['name'],
            schema: self::SCHEMA,
            description: 'group',
        );
    }

    /**
     * JSON Schema (Draft 2020-12) for a group instance, with x-horde-*
     * behavioural metadata the registry projects into operation schemas.
     */
    private const SCHEMA = [
        '$schema' => 'https://json-schema.org/draft/2020-12/schema',
        'type' => 'object',
        'x-horde-resource' => [
            'type' => 'horde.group',
            'version' => 'v1',
            'identity' => ['id'],
            'searchFields' => ['name'],
            'relationships' => [
                [
                    'name' => 'members',
                    'target' => 'horde.user',
                    'cardinality' => 'one-to-many',
                ],
            ],
        ],
        'properties' => [
            'id' => [
                'type' => 'string',
                'description' => 'Group identifier',
                'x-horde-modifiable' => false,
            ],
            'name' => [
                'type' => 'string',
                'description' => 'Group name',
                'x-horde-searchable' => true,
                'x-horde-creatable' => true,
            ],
            'members' => [
                'type' => 'array',
                'items' => ['type' => 'string'],
                'description' => 'Usernames belonging to the group',
            ],
        ],
        'required' => ['name'],
    ];

    public function list(array $params): array
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = max(1, (int) ($params['perPage'] ?? 50));

        $result = $this->groups->listAll($page, $perPage);

        $items = [];
        foreach ($result->groups as $group) {
            $items[] = $group->toArray();
        }

        return [
            'items' => $items,
            'pagination' => [
                'total' => $result->total,
                'page' => $result->page,
                'perPage' => $result->perPage,
                'hasNext' => $result->hasNext,
                'hasPrev' => $result->hasPrev,
            ],
        ];
    }

    public function get(string $id): array
    {
        try {
            return $this->groups->get($id)->toArray();
        } catch (GroupNotFoundException $e) {
            throw AdminResourceException::notFound("Group not found: {$id}", $e);
        }
    }

    public function create(array $data): array
    {
        $name = (string) ($data['name'] ?? $data['id'] ?? '');
        if ($name === '') {
            throw AdminResourceException::invalidRequest('Creating a group requires a name.');
        }

        try {
            return $this->groups->create($name)->toArray();
        } catch (GroupExistsException $e) {
            throw AdminResourceException::alreadyExists("Group already exists: {$name}", $e);
        }
    }

    public function update(string $id, array $patch): array
    {
        // Membership edits are modelled as dedicated operations on the REST API.
        throw AdminResourceException::notSupported('horde.group does not support update.');
    }

    public function delete(string $id): void
    {
        try {
            $this->groups->delete($id);
        } catch (GroupNotFoundException $e) {
            throw AdminResourceException::notFound("Group not found: {$id}", $e);
        }
    }

    /**
     * TODO: Make different types of filter pluggable
     */
    public function search(array $filter): array
    {
        $needle = $this->firstStringValue($filter);

        // Paginate through and filter by name substring.
        $result = $this->groups->listAll(1, 1000);

        $items = [];
        foreach ($result->groups as $group) {
            if ($needle === null || stripos($group->name, $needle) !== false) {
                $items[] = $group->toArray();
            }
        }

        return ['items' => $items];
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
