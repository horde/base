<?php

declare(strict_types=1);

namespace Horde\Horde\Service;

use Horde\Core\Service\CredentialProvisioningStrategy;
use Horde\Core\Service\CredentialStore;
use Horde\Core\Service\PasswordCredential;
use Horde\Core\Service\PasswordCredentialNotFoundException;
use Horde\Core\Service\PasswordServiceAuthorizationService;
use Horde\Core\Service\ProvisioningAction;
use Horde\Core\Service\ProvisioningResult;
use Horde\Core\Service\ServiceAccountKey;
use Horde\Core\Service\ServicePurpose;

/**
 * Base implementation of username/password like service credential handling.
 */
class BasePasswordCredentialService implements PasswordServiceAuthorizationService
{
    public function __construct(
        private readonly CredentialStore $store,
        private readonly CredentialProvisioningStrategy $provisioner,
        private readonly EffectiveServiceUserResolver $userResolver,
    ) {}

    public function get(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        ?ServiceAccountKey $accountKey = null,
    ): PasswordCredential {
        $userId = $this->userResolver->resolve($userId);
        $credential = $this->store->find($userId, $providerId, $purpose, $accountKey);

        if ($credential === null) {
            throw new PasswordCredentialNotFoundException($userId, $providerId, $purpose);
        }

        return $credential;
    }

    public function initiate(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        ?ServiceAccountKey $accountKey = null,
    ): ProvisioningResult {
        $userId = $this->userResolver->resolve($userId);
        $existing = $this->store->find($userId, $providerId, $purpose, $accountKey);
        if ($existing !== null) {
            return new ProvisioningResult(ProvisioningAction::UseSession);
        }

        return $this->provisioner->provision($userId, $providerId, $purpose);
    }

    public function store(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        array|string $credential,
        ?ServiceAccountKey $accountKey = null,
    ): PasswordCredential {
        return $this->store->store(
            $this->userResolver->resolve($userId),
            $providerId,
            $purpose,
            $credential,
            $accountKey,
        );
    }

    public function update(
        string $credentialId,
        array|string $credential,
    ): PasswordCredential {
        return $this->store->update($credentialId, $credential);
    }

    public function revoke(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        ?ServiceAccountKey $accountKey = null,
    ): void {
        $credential = $this->store->find(
            $this->userResolver->resolve($userId),
            $providerId,
            $purpose,
            $accountKey,
        );
        if ($credential !== null) {
            $this->store->delete($credential->credentialId());
        }
    }

    public function revokeAll(
        string $userId,
        string $providerId,
        ?ServiceAccountKey $accountKey = null,
    ): void
    {
        $this->store->deleteAll(
            $this->userResolver->resolve($userId),
            $providerId,
            $accountKey,
        );
    }
}
