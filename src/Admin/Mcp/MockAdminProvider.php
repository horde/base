<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Horde\Admin\Mcp;

use Horde\Rpc\Dispatch\ApiCallContext;
use Horde\Rpc\Dispatch\ApiProvider;
use Horde\Rpc\Dispatch\MethodDescriptor;
use Horde\Rpc\Dispatch\MethodInvoker;
use Horde\Rpc\Dispatch\Result;

/**
 * Mock admin MCP provider.
 *
 * Exposes a small set of static tools.
 * Tools/call returns a stub echo of the invocation.
 *
 * @category Horde
 * @package  Horde
 * @license  http://www.horde.org/licenses/lgpl21 LGPL 2.1
 */
final class MockAdminProvider implements ApiProvider, MethodInvoker
{
    /**
     * @return array<string, MethodDescriptor>
     */
    private function methods(): array
    {
        static $methods = null;

        if ($methods === null) {
            $methods = [];
            foreach (
                [
                    new MethodDescriptor(
                        name: 'horde.group.list',
                        description: 'List groups (mock)',
                        inputSchema: [
                            'type' => 'object',
                            'properties' => [
                                'page' => ['type' => 'integer', 'minimum' => 1],
                                'perPage' => ['type' => 'integer', 'minimum' => 1],
                            ],
                            'additionalProperties' => false,
                        ],
                    ),
                    new MethodDescriptor(
                        name: 'horde.group.get',
                        description: 'Get a single group by identifier (mock)',
                        inputSchema: [
                            'type' => 'object',
                            'properties' => [
                                'id' => ['type' => 'string'],
                            ],
                            'required' => ['id'],
                            'additionalProperties' => false,
                        ],
                    ),
                ] as $descriptor
            ) {
                $methods[$descriptor->name] = $descriptor;
            }
        }

        return $methods;
    }

    public function hasMethod(string $method, ?ApiCallContext $context = null): bool
    {
        return isset($this->methods()[$method]);
    }

    public function getMethodDescriptor(string $method, ?ApiCallContext $context = null): ?MethodDescriptor
    {
        return $this->methods()[$method] ?? null;
    }

    /**
     * @return list<MethodDescriptor>
     */
    public function listMethods(?ApiCallContext $context = null): array
    {
        return array_values($this->methods());
    }

    public function invoke(string $method, array $params, ?ApiCallContext $context = null): Result
    {
        return new Result([
            'mock' => true,
            'method' => $method,
            'params' => $params,
        ]);
    }
}
