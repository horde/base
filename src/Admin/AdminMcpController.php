<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 */

namespace Horde\Horde\Admin;

use Horde\Core\Admin\Resource\AdminResourceRegistry;
use Horde\Core\Admin\Resource\AppResourceProviderScanner;
use Horde\Core\Admin\CompositeApiProvider;
use Horde\Core\Admin\ConfigAdminProvider;
use Horde\Core\Config\ConfigFileEditor;
use Horde\Core\Config\Driver\DriverRepository;
use Horde\Horde\Config\HordeConfigSchema;
use Horde\Horde\Config\HordeConfigOptionProvider;
use Horde\Core\Auth\AuthService;
use Horde\Core\Config\ConfigLoader;
use Horde\Core\Config\LegacyConfigActivator;
use Horde\Core\Config\SchemaConfigActivator;
use Horde\Core\Service\ApplicationService;
use Horde\Core\Service\GroupService;
use Horde\Core\Util\VersionReader;
use Horde\Injector\Injector;
use Horde\Horde\Admin\Resource\GroupResourceProvider;
use Horde\Horde\Admin\Resource\UserResourceProvider;
use Horde\Horde\Admin\Traits\AdminAuthenticationTrait;
use Horde\Horde\Traits\JsonResponseTrait;
use Horde\Rpc\Mcp\McpServer;
use Horde\Rpc\Mcp\Protocol\ServerInfo;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Admin MCP endpoint controller.
 *
 * Exposes the administrative resource plane over the Model Context
 * Protocol (MCP) via JSON-RPC 2.0 / HTTP at POST /api/v1/admin/mcp.
 *
 * This controller is the admin plane equivalent of the auth middleware the
 * Horde\Rpc\Mcp transport expects.
 *
 * It requires the pre-shared admin_secret just like the bespoke admin REST controllers
 * and delegates to the shared MCP RPC transport marked as authenticated.
 *
 * @category Horde
 * @package  Horde
 * @license  http://www.horde.org/licenses/lgpl21 LGPL 2.1
 */
class AdminMcpController implements RequestHandlerInterface
{
    use JsonResponseTrait;
    use AdminAuthenticationTrait;

    /**
     * MCP endpoint path. Must match the registered route so the
     * transport's request detection aligns with it.
     *
     * TODO: Can we derive this path from the route configuration rather than hardcoding?
     */
    private const MCP_PATH = '/api/v1/admin/mcp';

    public function __construct(
        ConfigLoader $configLoader,
        private readonly GroupService $groupService,
        private readonly AuthService $authService,
        private readonly ApplicationService $applicationService,
        private readonly Injector $injector,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
        $this->config = $configLoader->load('horde');
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        // Enforce the pre-shared admin_secret before any MCP processing.
        if (!$this->authenticate($request)) {
            return $this->jsonResponse([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Invalid or missing admin_secret',
                ],
            ], 401);
        }

        $registry = new AdminResourceRegistry();
        // Base-owned bootstrap types, registered directly.
        $registry->register(new GroupResourceProvider($this->groupService));
        $registry->register(new UserResourceProvider($this->authService));
        // App owned types discovery.
        (new AppResourceProviderScanner($this->applicationService, $this->injector))->registerInto($registry);

        $editor = $this->injector->get(ConfigFileEditor::class);
        $repository = $this->injector->get(DriverRepository::class);
        $schemaActivator = new SchemaConfigActivator(
            $this->injector->get(\Horde_Registry::class),
            $this->injector,
        );

        $provider = new CompositeApiProvider([
            $registry,
            new ConfigAdminProvider(
                $editor,
                $repository,
                new HordeConfigSchema($repository),
                new LegacyConfigActivator($this->injector->get(\Horde_Registry::class)),
                $schemaActivator,
                new HordeConfigOptionProvider($this->injector->get(\Horde_Registry::class)),
            ),
            ...$this->appConfigProviders($editor, $repository, $schemaActivator),
        ]);

        $server = new McpServer(
            new ServerInfo(
                'horde-admin-mcp',
                $this->resolveVersion(),
                'Horde administrative resource plane',
            ),
            $provider,
            $provider,
            $this->responseFactory,
            $this->streamFactory,
            null,
            self::MCP_PATH,
        );

        // The PSK has been verified.
        $authorized = $request
            ->withAttribute('authenticated', true)
            ->withAttribute('auth_permissions', []);

        return $server->getHandler()->handle($authorized);
    }

    /**
     * Config tools for each active app which ships a configuration schema.
     *
     * @return list<ConfigAdminProvider>
     */
    private function appConfigProviders(
        ConfigFileEditor $editor,
        DriverRepository $repository,
        SchemaConfigActivator $schemas,
    ): array {
        $providers = [];
        foreach ($this->applicationService->listApplications() as $app) {
            $name = (string) ($app['name'] ?? '');
            if (empty($app['active']) || $name === 'horde' || !ctype_alnum($name)) {
                continue;
            }
            try {
                if ($schemas->supports($name)) {
                    $providers[] = new ConfigAdminProvider($editor, $repository, $schemas->schema($name), app: $name);
                }
            } catch (Throwable $e) {
                // A broken app must not take the other tools down with it
                $this->injector->get(LoggerInterface::class)->warning(
                    "No configuration tools for app {$name}: {$e->getMessage()}"
                );
            }
        }
        return $providers;
    }

    /**
     * Resolve the horde/base version for the MCP serverInfo block.
     */
    private function resolveVersion(): string
    {
        $version = VersionReader::readVersionFromFileroot(dirname(__DIR__, 2));

        return $version ?: 'unknown';
    }
}
