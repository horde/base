<?php

declare(strict_types=1);

namespace Horde\Horde;

use Horde\Core\Service\CredentialType;
use Horde\Core\Service\OAuthProviderConfigRepository;
use Horde\Core\Service\ServicePurpose;
use Horde\Core\Service\ServiceTargetDescriptor;
use Horde\Core\Service\ServiceTargetOwnership;
use Horde\Core\Service\ServiceTypeDescriptor;
use Horde\Core\Service\ServiceTypeListProvider;

/**
 * Base's own service declarations.
 */
final class ServiceTypes implements ServiceTypeListProvider
{
    public function __construct(
        private readonly OAuthProviderConfigRepository $providerConfig,
    ) {}

    public function getServiceTypeList(): array
    {
	/**
	 * This is a hardcoded proof of concept.
	 *
	 * Ultimately we will need a more composable solution for base and heavy apps such as imp
	 */
        $targets = [];
        foreach ($this->providerConfig->listEnabled() as $provider) {
            if (($provider['provider_id'] ?? '') !== 'mastodon'
                || !isset($provider['purposes']['mastodon_profile'])
            ) {
                continue;
            }

            $targets[] = new ServiceTargetDescriptor(
                id: $provider['provider_id'],
                serviceTypeId: 'mastodon_profile',
                label: (string) ($provider['name'] ?? $provider['provider_id']),
                ownership: ServiceTargetOwnership::Organization,
                credentialTypes: [CredentialType::OAuth],
                referenceType: 'oauth_provider',
                referenceId: $provider['provider_id'],
                metadata: [
                    'issuer' => $provider['issuer'] ?? null,
                    'userinfo_endpoint' => $provider['userinfo_endpoint'] ?? null,
                ],
            );
        }

        if ($targets === []) {
            return [];
        }

        return [
            new ServiceTypeDescriptor(
                id: 'mastodon_profile',
                label: 'Mastodon profile',
                purpose: ServicePurpose::of('mastodon_profile'),
                targetKind: 'oauth_provider',
                credentialTypes: [CredentialType::OAuth],
                targets: $targets,
            ),
        ];
    }
}
