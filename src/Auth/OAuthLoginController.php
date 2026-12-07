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

namespace Horde\Horde\Auth;

use Horde\Core\Service\OAuthProviderConfigRepository;
use Horde\Core\Service\PrefsService;
use Horde\Core\Session\SessionAccess;
use Horde\Core\Service\Exception\OAuthProviderConfigNotFoundException;
use Horde\Core\Uri\RouteUrlWriter;
use Horde\Horde\Traits\RedirectResponseTrait;
use Horde\OAuth\Client\OAuth2Client;
use Horde\OAuth\Client\OAuthFlowData;
use Horde\OAuth\Client\OAuthFlowStore;
use Horde\OAuth\Client\PkceGenerator;
use Horde\OAuth\Client\ProviderConfig;
use Horde_Registry;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

class OAuthLoginController implements RequestHandlerInterface
{
    use RedirectResponseTrait;

    public function __construct(
        private readonly OAuthProviderConfigRepository $providerConfig,
        private readonly RouteUrlWriter $urlWriter,
        private readonly OAuthFlowStore $flowStore,
        private readonly Horde_Registry $registry,
        private readonly ClientInterface $httpClient,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly PrefsService $prefsService,
        private readonly SessionAccess $session,
    ) {}

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $route = $request->getAttribute('route') ?? [];
        $providerId = $route['providerId'] ?? null;
        $webroot = rtrim($this->registry->get('webroot', 'horde'), '/');
        $loginUrl = $webroot . '/auth/login';

        if ($providerId === null) {
            return $this->redirect($loginUrl . '?error=failed');
        }

        try {
            $row = $this->providerConfig->get($providerId);
        } catch (OAuthProviderConfigNotFoundException) {
            return $this->redirect($loginUrl . '?error=failed');
        }

        if (empty($row['enabled']) || empty($row['client_id'])) {
            return $this->redirect($loginUrl . '?error=failed');
        }

        $body = $request->getParsedBody() ?? [];
        $redirectUrl = is_string($body['url'] ?? null) ? $body['url'] : '';
        $this->applyLoginLanguage(is_array($body) ? ($body['new_lang'] ?? null) : null);

        $verifier = PkceGenerator::generateVerifier();
        $challenge = PkceGenerator::computeChallenge($verifier);
        $state = bin2hex(random_bytes(32));

        $this->flowStore->save($state, new OAuthFlowData(
            state: $state,
            providerId: $providerId,
            pkceVerifier: $verifier,
            flowType: 'login',
            createdAt: time(),
            redirectUrl: $redirectUrl,
        ));

        $callbackUri = $this->urlWriter->absoluteUrlFor('SettingsOAuthCallback');
        $providerCfg = ProviderConfig::fromArray($row);

        $client = new OAuth2Client(
            provider: $providerCfg,
            clientId: $row['client_id'],
            clientSecret: $row['client_secret'] ?? null,
            redirectUri: $callbackUri,
            httpClient: $this->httpClient,
            requestFactory: $this->requestFactory,
            streamFactory: $this->streamFactory,
        );

        $scopes = !empty($row['default_scopes']) ? explode(' ', $row['default_scopes']) : [];

        $authUrl = $client->getAuthorizationUrl(
            scopes: $scopes,
            state: $state,
            codeChallenge: $challenge,
            codeChallengeMethod: 'S256',
        );

        return $this->redirect($authUrl);
    }

    /**
     * Keeps the language chosen on the login screen across the provider
     * round trip.
     *
     * The login screen only reloads with ?new_lang=... when the credential
     * fields are empty, so with browser autofill the choice is never stored
     * in the session and the callback falls back to the language pref.
     * Storing it in the guest session here lets Horde_Registry::setAuth()
     * pick it up after the callback, as for the password login.
     */
    private function applyLoginLanguage(mixed $language): void
    {
        if (!is_string($language) || $language === '') {
            return;
        }
        // Lock state is deployment-wide and ignores UID.
        $uid = $this->session->getAuthId() ?? '';
        if ($this->prefsService->isLocked($uid, 'horde', 'language')) {
            return;
        }
        try {
            $this->registry->setLanguageEnvironment($language);
        } catch (Throwable) {
            // Ignore invalid/unknown language codes.
        }
    }
}
