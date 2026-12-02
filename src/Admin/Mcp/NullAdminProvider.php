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
use RuntimeException;

/**
 * Empty admin MCP provider.
 *
 * The admin MCP endpoint answers the protocol
 * handshake (initialize/ping) and an empty tools/list
 *
 * It exposes an empty set of resources.
 *
 * @category Horde
 * @package  Horde
 * @license  http://www.horde.org/licenses/lgpl21 LGPL 2.1
 */
final class NullAdminProvider implements ApiProvider, MethodInvoker
{
    public function hasMethod(string $method, ?ApiCallContext $context = null): bool
    {
        return false;
    }

    public function getMethodDescriptor(string $method, ?ApiCallContext $context = null): ?MethodDescriptor
    {
        return null;
    }

    /**
     * @return list<MethodDescriptor>
     */
    public function listMethods(?ApiCallContext $context = null): array
    {
        return [];
    }

    public function invoke(string $method, array $params, ?ApiCallContext $context = null): Result
    {
        // Unreachable while listMethods() is empty: McpRouter rejects any
        // tools/call with toolNotFound before reaching the invoker.
        throw new RuntimeException('No admin MCP resources are registered.');
    }
}
