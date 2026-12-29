<?php

declare(strict_types=1);

/**
 * Copyright 2026 The Horde Project (http://www.horde.org/)
 *
 * See the enclosed file LICENSE for license information (LGPL). If you
 * did not receive this file, see http://www.horde.org/licenses/lgpl21.
 *
 * @category Horde
 * @package  Horde
 * @author   Ralf Lang <ralf.lang@ralf-lang.de>
 * @license  http://www.horde.org/licenses/lgpl21 LGPL 2.1
 */

namespace Horde\Horde\Settings;

use Horde\Core\PageOutput\AssetCollector;
use Horde\Core\PageOutput\PageComposer;
use Horde\Core\PageOutput\PageMeta;
use Horde\Core\PageOutput\ViewMode;
use Horde\Core\PageOutput\ViewModeConfigurator;
use Horde\Core\Service\OAuthProviderConfigRepository;
use Horde\Core\Service\Exception\OAuthProviderConfigNotFoundException;
use Horde\Core\Service\IdentityService;
use Horde\Core\Service\OAuthTokenService;
use Horde\Core\Service\CredentialStore;
use Horde\Core\Service\AcquisitionAction;
use Horde\Core\Service\ServiceAccountKey;
use Horde\Core\Service\PasswordServiceAuthorizationService;
use Horde\Core\Service\ServiceCredentialManager;
use Horde\Core\Service\ServiceAuthorizationService;
use Horde\Core\Service\ServiceAuthorizationRepository;
use Horde\Core\Service\ServiceTypeRegistry;
use Horde\Core\Service\ServicePurpose;
use Horde\Core\Service\GrantStrategy;
use Horde\Core\Sidebar\SidebarBuilder;
use Horde\Core\Sidebar\SidebarRenderer;
use Horde\Core\Topbar\TopbarBuilder;
use Horde\Core\Topbar\TopbarRenderer;
use Horde\Horde\Service\AuthLink;
use Horde\Horde\Service\EffectiveServiceUserResolver;
use Horde\Horde\Service\IdentityLinkService;
use Horde\Core\Uri\RouteUrlWriter;
use Horde\Horde\Traits\HtmlResponseTrait;
use Horde\Horde\Traits\RedirectResponseTrait;
use Horde\Identity\Exception\IdentityNotFoundException;
use Horde\Identity\Identity;
use Horde\Identity\IdentityRepository;
use Horde\Identity\IdentityRole;
use Horde\OAuth\Client\OAuth2Client;
use Horde\OAuth\Client\OAuthFlowData;
use Horde\OAuth\Client\OAuthFlowStore;
use Horde\OAuth\Client\PkceGenerator;
use Horde\OAuth\Client\ProviderConfig;
use Horde\OAuth\Client\ScopeSet;
use Horde_Notification_Handler;
use Horde_Registry;
use Horde_View;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;
use ValueError;

class OAuthAccountController implements RequestHandlerInterface
{
    // @translator: IdentityRole values used in templates
    // _("principal") _("collaborator")

    use HtmlResponseTrait;
    use RedirectResponseTrait;

    public function __construct(
        private readonly OAuthProviderConfigRepository $providerConfig,
        private readonly OAuthTokenService $tokenService,
        private readonly IdentityLinkService $identityLinkService,
        private readonly IdentityService $identityService,
        private readonly RouteUrlWriter $urlWriter,
        private readonly OAuthFlowStore $flowStore,
        private readonly Horde_Notification_Handler $notification,
        private readonly AssetCollector $assetCollector,
        private readonly PageComposer $pageComposer,
        private readonly ViewModeConfigurator $configurator,
        private readonly TopbarBuilder $topbarBuilder,
        private readonly TopbarRenderer $topbarRenderer,
        private readonly SidebarBuilder $sidebarBuilder,
        private readonly SidebarRenderer $sidebarRenderer,
        private readonly Horde_Registry $registry,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly ServiceAuthorizationService $serviceAuthService,
        private readonly ServiceAuthorizationRepository $serviceAuthorizationRepository,
        private readonly CredentialStore $credentialStore,
        private readonly PasswordServiceAuthorizationService $passwordService,
        private readonly EffectiveServiceUserResolver $userResolver,
        private readonly IdentityRepository $identityRepository,
        private readonly ServiceCredentialManager $credentialManager,
        private readonly ServiceTypeRegistry $serviceTypeRegistry,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $route = $request->getAttribute('route') ?? [];
        $action = $route['action'] ?? 'list';
        $providerId = $route['providerId'] ?? null;

        return match ($action) {
            'list' => $this->listProviders($request),
            'connect' => $this->connect($request, $providerId),
            'callback' => $this->callback($request),
            'disconnect' => $this->disconnect($request, $providerId),
            'authorizeService' => $this->authorizeService($request, $providerId),
            'listAuthorizations' => $this->listAuthorizations($request),
            'revokeAuthorization' => $this->revokeAuthorization($request, $providerId),
            'revokeAllAuthorizations' => $this->revokeAllAuthorizations($request, $providerId),
            'revokePasswordCredential' => $this->revokePasswordCredential($request, $providerId),
            default => $this->listProviders($request),
        };
    }

    private function listProviders(ServerRequestInterface $request): ResponseInterface
    {
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');
        $providers = $this->providerConfig->listEnabled();

        $identity = $this->resolveSessionIdentity($userId);

        $items = [];
        foreach ($providers as $config) {
            $pid = $config['provider_id'];
            $providerLinks = array_values(array_filter(
                $identity !== null
                    ? $this->identityLinkService->getLinksForIdentity($identity->id)
                    : [],
                static fn($link): bool => $link->provider === $pid,
            ));
            $links = array_map(
                static fn($link): array => [
                    'link_id' => $link->linkId,
                    'external_name' => $link->externalDisplayName,
                    'external_id' => $link->externalId,
                    'profile_url' => $link->metadata['profile_url'] ?? null,
                ],
                $providerLinks,
            );
            $link = $links[0] ?? null;
            $items[] = [
                'config' => $config,
                'connected' => $this->tokenService->hasTokens($userId, $pid),
                'bound' => $link !== null,
                'links' => $links,
            ];
        }

        $authorizations = array_map(
            static function ($authorization): array {
                $grant = $authorization->grant();

                return [
                    'provider_id' => $authorization->providerId(),
                    'purpose' => $authorization->purpose()->identifier(),
                    'target_key' => $authorization->serviceAccountKey()?->targetKey(),
                    'account_id' => $authorization->serviceAccountKey()?->accountId(),
                    'grant_id' => $grant->grantId(),
                    'scopes' => $grant->grantedScopes()->toArray(),
                ];
            },
            $this->serviceAuthorizationRepository->findAllForUser(
                $this->userResolver->resolve($userId),
            ),
        );
        $passwordCredentials = array_map(
            static fn($credential): array => [
                'credential_id' => $credential->credentialId(),
                'provider_id' => $credential->providerId(),
                'purpose' => $credential->purpose()->identifier(),
                'target_key' => $credential->serviceAccountKey()?->targetKey(),
                'account_id' => $credential->serviceAccountKey()?->accountId(),
                'updated_at' => $credential->updatedAt(),
            ],
            $this->credentialStore->findAll($this->userResolver->resolve($userId)),
        );

        $superseded = [];
        if ($identity !== null) {
            foreach ($this->identityLinkService->findSupersededBy($identity->id) as $old) {
                $oldLinks = $this->identityLinkService->getLinksForIdentity($old->id);
                $superseded[] = [
                    'identity' => $old,
                    'links' => $oldLinks,
                ];
            }
        }

        $view = $this->createView();
        $view->providers = $items;
        $view->identity = $identity;
        $view->superseded = $superseded;
        $view->authorizations = $authorizations;
        $view->passwordCredentials = $passwordCredentials;
        $view->serviceTypes = array_map(
            static fn($type): array => [
                'id' => $type->id(),
                'label' => $type->label(),
                'purpose' => $type->purpose()->identifier(),
                'targets' => array_map(
                    static fn($target): array => [
                        'id' => $target->id(),
                        'label' => $target->label(),
                        'provider_id' => $target->referenceId() ?? $target->id(),
                        'credential_types' => array_map(
                            static fn($credentialType): string => $credentialType->name,
                            $target->credentialTypes(),
                        ),
                    ],
                    $type->targets(),
                ),
            ],
            $this->serviceTypeRegistry->all(),
        );
        $view->baseUrl = $this->getBaseUrl();

        $html = $this->renderChrome(
            _("Connected Accounts"),
            fn() => $view->render('list')
        );

        return $this->htmlResponse($html);
    }

    private function connect(ServerRequestInterface $request, ?string $providerId): ResponseInterface
    {
        $baseUrl = $this->getBaseUrl();

        if ($providerId === null) {
            return $this->redirect($baseUrl . '/');
        }

        try {
            $row = $this->providerConfig->get($providerId);
        } catch (OAuthProviderConfigNotFoundException) {
            $this->notification->push(sprintf(_("Provider '%s' not found."), $providerId), 'horde.error');
            return $this->redirect($baseUrl . '/');
        }

        if (empty($row['enabled'])) {
            $this->notification->push(sprintf(_("Provider '%s' is not enabled."), $providerId), 'horde.error');
            return $this->redirect($baseUrl . '/');
        }

        $queryParams = $request->getQueryParams();
        $extraScopes = trim($queryParams['scopes'] ?? '');
        $returnUrl = trim($queryParams['return_url'] ?? '');
        $requestingApp = trim($queryParams['requesting_app'] ?? '');
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        $defaultScopes = !empty($row['default_scopes']) ? explode(' ', $row['default_scopes']) : [];
        $neededScopes = $extraScopes !== ''
            ? ScopeSet::fromSpaceSeparated($extraScopes)
            : new ScopeSet(...$defaultScopes);

        $client = $this->buildOAuth2Client($row);

        if ($extraScopes !== '' && $this->tokenService->hasTokens($userId, $providerId)) {
            $tokenSet = $this->tokenService->getTokenSet($userId, $providerId);
            $currentScopes = ScopeSet::fromSpaceSeparated($tokenSet->scope);

            $result = $client->getIncrementalConsentUrl(
                currentScopes: $currentScopes,
                neededScopes: $neededScopes,
            );

            if (!$result->consentNeeded) {
                $this->notification->push(_("Required scopes are already granted."), 'horde.message');
                return $this->redirect($returnUrl !== '' ? $returnUrl : $baseUrl . '/');
            }

            $scopes = $result->mergedScopes->toArray();
        } else {
            $scopes = $neededScopes->toArray();
        }

        $verifier = PkceGenerator::generateVerifier();
        $challenge = PkceGenerator::computeChallenge($verifier);
        $state = bin2hex(random_bytes(32));

        $this->flowStore->save($state, new OAuthFlowData(
            state: $state,
            providerId: $providerId,
            pkceVerifier: $verifier,
            flowType: 'account_link',
            createdAt: time(),
            redirectUrl: $returnUrl,
            requestingApp: $requestingApp,
        ));

        $authUrl = $client->getAuthorizationUrl(
            scopes: $scopes,
            state: $state,
            codeChallenge: $challenge,
            codeChallengeMethod: 'S256',
        );

        return $this->redirect($authUrl);
    }

    private function callback(ServerRequestInterface $request): ResponseInterface
    {
        $params = $request->getQueryParams();
        $state = $params['state'] ?? '';
        $flowData = $state !== '' ? $this->flowStore->consume($state) : null;

        if ($flowData === null) {
            $webroot = rtrim($this->registry->get('webroot', 'horde'), '/');
            $this->notification->push(_("No OAuth flow in progress."), 'horde.error');
            return $this->redirect($webroot . '/settings/oauth/');
        }

        if ($flowData->flowType === 'login') {
            return $this->handleLoginCallback($request, $params, $flowData);
        }

        if ($flowData->flowType === 'account_link') {
            return $this->handleAccountLinkCallback($request, $params, $flowData);
        }

        if (str_contains($flowData->flowType, ':')) {
            return $this->handleServiceAuthCallback($request, $params, $flowData);
        }

        $webroot = rtrim($this->registry->get('webroot', 'horde'), '/');
        $this->notification->push(_("Unknown OAuth flow type."), 'horde.error');
        return $this->redirect($webroot . '/settings/oauth/');
    }

    private function handleLoginCallback(
        ServerRequestInterface $request,
        array $params,
        OAuthFlowData $flowData,
    ): ResponseInterface {
        $webroot = rtrim($this->registry->get('webroot', 'horde'), '/');
        $loginUrl = $webroot . '/auth/login';

        if (!empty($params['error'])) {
            return $this->redirect($loginUrl . '?error=failed');
        }

        $code = $params['code'] ?? '';
        if ($code === '') {
            return $this->redirect($loginUrl . '?error=failed');
        }

        $providerId = $flowData->providerId;
        $verifier = $flowData->pkceVerifier;
        $redirectUrl = $flowData->redirectUrl;

        try {
            $row = $this->providerConfig->get($providerId);
            $client = $this->buildOAuth2Client($row);
            $tokenSet = $client->exchangeCode($code, $verifier);
            $userinfo = $client->fetchUserinfo($tokenSet->accessToken);

            $externalId = (string) ($userinfo['sub'] ?? $userinfo['id'] ?? '');
            $email = $userinfo['email'] ?? null;
            $displayName = $userinfo['name'] ?? $userinfo['display_name'] ?? $userinfo['login'] ?? null;

            if ($externalId === '') {
                return $this->redirect($loginUrl . '?error=failed');
            }

            $identity = $this->identityLinkService->resolveOrCreate(
                $providerId,
                $externalId,
                $email,
                $displayName,
                IdentityRole::Collaborator,
            );

            $this->identityLinkService->touchLastUsed($providerId, $externalId);

            $localUsername = null;
            foreach ($this->identityLinkService->getLinksForIdentity($identity->id) as $link) {
                if ($link->provider === AuthLink::PROVIDER_LOCAL) {
                    $localUsername = $link->externalId;
                    break;
                }
            }

            $authId = $localUsername ?? $identity->id;
            $this->registry->setAuth($authId, []);

            if ($this->identityService->getAll($authId) === []) {
                $this->identityService->add($authId, [
                    'id' => 'Default Identity',
                    'fullname' => $displayName ?? '',
                    'from_addr' => $email ?? '',
                ]);
            }

            if ($redirectUrl !== '') {
                return $this->redirect($redirectUrl);
            }

            return $this->redirect((string) $this->registry->getServiceLink('portal'));
        } catch (Throwable $e) {
            error_log('OAuthLoginCallback failed: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            return $this->redirect($loginUrl . '?error=failed');
        }
    }

    private function handleAccountLinkCallback(
        ServerRequestInterface $request,
        array $params,
        OAuthFlowData $flowData,
    ): ResponseInterface {
        $baseUrl = $this->getBaseUrl();
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        if (!empty($params['error'])) {
            $errorDesc = $params['error_description'] ?? $params['error'];
            $this->notification->push(
                sprintf(_("Authorization failed: %s"), $errorDesc),
                'horde.error'
            );
            return $this->redirect($baseUrl . '/');
        }

        $code = $params['code'] ?? '';
        if ($code === '') {
            $this->notification->push(_("No authorization code received."), 'horde.error');
            return $this->redirect($baseUrl . '/');
        }

        $providerId = $flowData->providerId;
        $verifier = $flowData->pkceVerifier;

        try {
            $row = $this->providerConfig->get($providerId);
            $client = $this->buildOAuth2Client($row);
            $tokenSet = $client->exchangeCode($code, $verifier);
            $userinfo = $client->fetchUserinfo($tokenSet->accessToken);

            $externalId = (string) ($userinfo['sub'] ?? $userinfo['id'] ?? '');
            $email = $userinfo['email'] ?? null;
            $displayName = $userinfo['name'] ?? $userinfo['display_name'] ?? $userinfo['login'] ?? null;
            $profileUrl = $userinfo['profile'] ?? $userinfo['url'] ?? $userinfo['html_url'] ?? null;

            $this->tokenService->store($userId, $providerId, $tokenSet);

            $identity = $this->resolveSessionIdentity($userId);
            if ($identity === null) {
                $identity = $this->identityLinkService->resolveOrCreate(
                    AuthLink::PROVIDER_LOCAL,
                    $userId,
                    null,
                    null,
                    IdentityRole::Principal,
                );
            }

            if ($externalId !== '') {
                $existingLink = $this->identityLinkService->resolveByCredentials($providerId, $externalId);
                if ($existingLink !== null && $existingLink->id !== $identity->id) {
                    $this->identityLinkService->supersede($existingLink->id, $identity->id);
                    $this->identityLinkService->unlinkFromIdentity($providerId, $externalId);
                    $existingLink = null;
                }
                if ($existingLink === null) {
                    $metadata = $profileUrl !== null ? ['profile_url' => $profileUrl] : null;
                    $this->identityLinkService->linkToIdentity(
                        $identity->id,
                        $providerId,
                        $externalId,
                        $email,
                        $displayName,
                        $metadata,
                    );
                }
            }

            $this->notification->push(
                sprintf(_("Successfully connected to %s."), $row['name'] ?? $providerId),
                'horde.success'
            );
        } catch (Throwable $e) {
            error_log("OAuthAccountController::handleAccountLinkCallback FAILED: " . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            $this->notification->push(
                sprintf(_("Failed to complete authorization: %s"), $e->getMessage()),
                'horde.error'
            );
        }

        if ($flowData->redirectUrl !== '') {
            return $this->redirect($flowData->redirectUrl);
        }

        return $this->redirect($baseUrl . '/');
    }

    private function disconnect(ServerRequestInterface $request, ?string $providerId): ResponseInterface
    {
        $baseUrl = $this->getBaseUrl();
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        if ($providerId === null) {
            return $this->redirect($baseUrl . '/');
        }

        $identity = $this->resolveSessionIdentity($userId);
        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];
        $linkId = isset($body['link_id']) ? (int) $body['link_id'] : null;
        $removed = false;

        if ($identity !== null && $linkId !== null) {
            foreach ($this->identityLinkService->getLinksForIdentity($identity->id) as $link) {
                if ($link->linkId === $linkId && $link->provider === $providerId) {
                    $this->identityLinkService->unlinkLink($linkId);
                    $removed = true;
                    break;
                }
            }
        }

        if (!$removed) {
            $externalId = $body['external_id'] ?? null;
            if ($identity !== null && is_string($externalId) && $externalId !== '') {
                foreach ($this->identityLinkService->getLinksForIdentity($identity->id) as $link) {
                    if ($link->provider === $providerId && $link->externalId === $externalId) {
                        $this->identityLinkService->unlinkLink($link->linkId);
                        $removed = true;
                        break;
                    }
                }
            }
        }

        if (!$removed) {
            $this->notification->push(_("Account link not found."), 'horde.error');
            return $this->redirect($baseUrl . '/');
        }

        $remaining = $identity !== null
            ? array_filter(
                $this->identityLinkService->getLinksForIdentity($identity->id),
                static fn($link): bool => $link->provider === $providerId,
            )
            : [];
        if ($remaining === []) {
            $this->tokenService->remove($userId, $providerId);
        }

        $this->notification->push(
            sprintf(_("Disconnected from %s."), $providerId),
            'horde.success'
        );

        return $this->redirect($baseUrl . '/');
    }

    private function resolveSessionIdentity(string $userId): ?Identity
    {
        $identity = $this->identityLinkService->resolveByUsername($userId);
        if ($identity !== null) {
            return $identity;
        }

        try {
            return $this->identityRepository->get($userId);
        } catch (IdentityNotFoundException) {
            return null;
        }
    }

    private function authorizeService(ServerRequestInterface $request, ?string $providerId): ResponseInterface
    {
        $baseUrl = $this->getBaseUrl();
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        if ($providerId === null) {
            return $this->redirect($baseUrl . '/');
        }

        $body = $request->getParsedBody();
        $body = is_array($body) ? $body : [];
        $purposeId = $body['purpose'] ?? '';
        $strategyStr = $body['strategy'] ?? 'isolated';
        $returnUrl = $body['return_url'] ?? $baseUrl . '/';
        $requestingApp = $body['requesting_app'] ?? null;
        $serviceTypeId = $body['service_type_id'] ?? null;
        $targetId = $body['target_id'] ?? null;
        $accountId = $body['account_id'] ?? null;

        if (is_string($serviceTypeId) && $serviceTypeId !== ''
            && is_string($targetId) && $targetId !== ''
        ) {
            $result = $this->credentialManager->initiateForService(
                userId: $userId,
                serviceTypeId: $serviceTypeId,
                targetId: $targetId,
                accountId: is_string($accountId) && $accountId !== '' ? $accountId : null,
                returnUrl: is_string($returnUrl) ? $returnUrl : $baseUrl . '/',
                requestingApp: is_string($requestingApp) ? $requestingApp : null,
            );

            return match ($result->action) {
                AcquisitionAction::Redirect => $this->redirect((string) $result->redirectUri),
                AcquisitionAction::AlreadyExists => $this->redirect($baseUrl . '/'),
                AcquisitionAction::ShowForm => $this->redirect($baseUrl . '/'),
                AcquisitionAction::Unavailable => $this->redirect($baseUrl . '/'),
            };
        }

        if ($purposeId === '') {
            $this->notification->push(_("Purpose is required."), 'horde.error');
            return $this->redirect($baseUrl . '/');
        }

        try {
            $strategy = GrantStrategy::from($strategyStr);
        } catch (ValueError $e) {
            $this->notification->push(_("Invalid grant strategy."), 'horde.error');
            return $this->redirect($baseUrl . '/');
        }

        $purpose = ServicePurpose::of($purposeId, $strategy);

        try {
            $redirectUri = $this->serviceAuthService->initiate(
                userId: $userId,
                providerId: $providerId,
                purpose: $purpose,
                returnUrl: $returnUrl,
                requestingApp: $requestingApp,
            );

            if ($redirectUri === null) {
                // No redirect needed, authorization created from existing grant
                return $this->htmlResponse('', 204);
            }

            return $this->redirect((string) $redirectUri);
        } catch (Throwable $e) {
            $this->notification->push(
                sprintf(_("Failed to initiate authorization: %s"), $e->getMessage()),
                'horde.error'
            );
            return $this->redirect($baseUrl . '/');
        }
    }

    private function handleServiceAuthCallback(
        ServerRequestInterface $request,
        array $params,
        OAuthFlowData $flowData,
    ): ResponseInterface {
        $baseUrl = $this->getBaseUrl();
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        if (!empty($params['error'])) {
            $errorDesc = $params['error_description'] ?? $params['error'];
            $this->notification->push(
                sprintf(_("Authorization failed: %s"), $errorDesc),
                'horde.error'
            );
            return $this->redirect($flowData->redirectUrl ?: $baseUrl . '/');
        }

        $code = $params['code'] ?? '';
        if ($code === '') {
            $this->notification->push(_("No authorization code received."), 'horde.error');
            return $this->redirect($flowData->redirectUrl ?: $baseUrl . '/');
        }

        try {
            $this->serviceAuthService->handleCallbackWithUser($userId, $code, $flowData);
            $this->notification->push(_("Service authorization successful."), 'horde.success');
        } catch (Throwable $e) {
            error_log("Service authorization callback failed: {$e->getMessage()}");
            $this->notification->push(
                sprintf(_("Failed to complete authorization: %s"), $e->getMessage()),
                'horde.error'
            );
        }

        return $this->redirect($flowData->redirectUrl ?: $baseUrl . '/');
    }

    private function listAuthorizations(ServerRequestInterface $request): ResponseInterface
    {
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        $authorizations = array_map(
            static function ($authorization): array {
                $grant = $authorization->grant();

                return [
                    'provider_id' => $authorization->providerId(),
                    'purpose' => $authorization->purpose()->identifier(),
                    'target_key' => $authorization->serviceAccountKey()?->targetKey(),
                    'account_id' => $authorization->serviceAccountKey()?->accountId(),
                    'grant_id' => $grant->grantId(),
                    'scopes' => $grant->grantedScopes()->toArray(),
                ];
            },
            $this->serviceAuthorizationRepository->findAllForUser($userId),
        );

        return $this->htmlResponse(json_encode($authorizations, JSON_THROW_ON_ERROR), 200)
            ->withHeader('Content-Type', 'application/json');
    }

    private function revokeAuthorization(ServerRequestInterface $request, ?string $providerId): ResponseInterface
    {
        $baseUrl = $this->getBaseUrl();
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        if ($providerId === null) {
            return $this->redirect($baseUrl . '/');
        }

        $route = $request->getAttribute('route') ?? [];
        $purposeId = $route['purposeId'] ?? null;

        if ($purposeId === null) {
            return $this->redirect($baseUrl . '/');
        }

        try {
            $purpose = ServicePurpose::of($purposeId);
            $this->serviceAuthService->revoke(
                $userId,
                $providerId,
                $purpose,
                $this->accountKeyFromRequest($request),
            );
            $this->notification->push(_("Authorization revoked."), 'horde.success');
        } catch (Throwable $e) {
            $this->notification->push(
                sprintf(_("Failed to revoke authorization: %s"), $e->getMessage()),
                'horde.error'
            );
        }

        return $this->redirect($baseUrl . '/');
    }

    private function revokeAllAuthorizations(ServerRequestInterface $request, ?string $providerId): ResponseInterface
    {
        $baseUrl = $this->getBaseUrl();
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');

        if ($providerId === null) {
            return $this->redirect($baseUrl . '/');
        }

        $queryParams = $request->getQueryParams();
        $revokeAtProvider = ($queryParams['revoke_at_provider'] ?? 'false') === 'true';

        try {
            $this->serviceAuthService->revokeAll($userId, $providerId, $revokeAtProvider);
            $this->notification->push(_("All authorizations revoked."), 'horde.success');
        } catch (Throwable $e) {
            $this->notification->push(
                sprintf(_("Failed to revoke authorizations: %s"), $e->getMessage()),
                'horde.error'
            );
        }

        return $this->redirect($baseUrl . '/');
    }

    private function revokePasswordCredential(
        ServerRequestInterface $request,
        ?string $providerId,
    ): ResponseInterface {
        $baseUrl = $this->getBaseUrl();
        $userId = $request->getAttribute('HORDE_AUTHENTICATED_USER');
        $route = $request->getAttribute('route') ?? [];
        $purposeId = $route['purposeId'] ?? null;

        if ($providerId === null || $purposeId === null) {
            return $this->redirect($baseUrl . '/');
        }

        try {
            $this->passwordService->revoke(
                $userId,
                $providerId,
                ServicePurpose::of($purposeId),
                $this->accountKeyFromRequest($request),
            );
            $this->notification->push(_("Password credential revoked."), 'horde.success');
        } catch (Throwable $e) {
            $this->notification->push(
                sprintf(_("Failed to revoke password credential: %s"), $e->getMessage()),
                'horde.error'
            );
        }

        return $this->redirect($baseUrl . '/');
    }

    private function accountKeyFromRequest(ServerRequestInterface $request): ?ServiceAccountKey
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            return null;
        }

        $targetKey = $body['target_key'] ?? null;
        $accountId = $body['account_id'] ?? null;
        if (!is_string($targetKey) || $targetKey === ''
            || !is_string($accountId) || $accountId === ''
        ) {
            return null;
        }

        return new ServiceAccountKey($targetKey, $accountId);
    }

    private function buildOAuth2Client(array $row): OAuth2Client
    {
        $providerConfig = ProviderConfig::fromArray($row);
        $redirectUri = $this->urlWriter->absoluteUrlFor('SettingsOAuthCallback');

        return new OAuth2Client(
            provider: $providerConfig,
            clientId: $row['client_id'] ?? '',
            clientSecret: $row['client_secret'] ?? null,
            redirectUri: $redirectUri,
            httpClient: $this->httpClient,
            requestFactory: $this->requestFactory,
            streamFactory: $this->streamFactory,
        );
    }

    private function createView(): Horde_View
    {
        $view = new Horde_View([
            'templatePath' => HORDE_TEMPLATES . '/settings/oauthaccount',
        ]);
        $view->addHelper('Tag');
        $view->addHelper('Text');
        return $view;
    }

    private function renderChrome(string $title, callable $renderBody): string
    {
        $this->configurator->addThemeStylesheets(
            $this->assetCollector,
            ['screen.css', 'settings.css'],
        );
        $this->configurator->configure($this->assetCollector, ViewMode::BASIC);
        $this->configurator->addThemeScripts($this->assetCollector);

        $meta = new PageMeta(title: $title);
        $html = $this->pageComposer->renderHead($meta);

        $topbarData = $this->topbarBuilder->build('horde');
        $html .= $this->topbarRenderer->render($topbarData);

        $html .= $renderBody();

        $sidebarData = $this->sidebarBuilder->build('horde');
        $html .= $this->sidebarRenderer->render($sidebarData);

        $html .= '</div>' . "\n";
        $html .= $this->pageComposer->renderFoot();
        return $html;
    }

    private function getBaseUrl(): string
    {
        return rtrim($this->registry->get('webroot', 'horde'), '/') . '/settings/oauth';
    }
}
