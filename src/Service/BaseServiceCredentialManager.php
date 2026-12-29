<?php

declare(strict_types=1);

namespace Horde\Horde\Service;

use Horde\Core\Service\AcquisitionAction;
use Horde\Core\Service\CredentialAcquisitionResult;
use Horde\Core\Service\CredentialType;
use Horde\Core\Service\PasswordServiceAuthorizationService;
use Horde\Core\Service\ProvisioningAction;
use Horde\Core\Service\ServiceAccountKey;
use Horde\Core\Service\ServiceAuthorizationService;
use Horde\Core\Service\ServiceCredentialManager;
use Horde\Core\Service\ServiceCredentialResult;
use Horde\Core\Service\ServiceNotAuthorizedException;
use Horde\Core\Service\ServicePurpose;
use Horde\Core\Service\ServiceTargetDescriptor;
use Horde\Core\Service\ServiceTypeDescriptor;
use Horde\Core\Service\ServiceTypeRegistry;
use Horde\Core\Service\UnsupportedPurposeException;

/**
 * Base unified access point for OAuth and username/password like service credentials.
 *
 * base as in horde/base rather than a base class for inheritance
 */
class BaseServiceCredentialManager implements ServiceCredentialManager
{
    public function __construct(
        private readonly ServiceAuthorizationService $oauth,
        private readonly PasswordServiceAuthorizationService $password,
        private readonly ServiceTypeRegistry $serviceTypes,
    ) {}

    public function get(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        ?ServiceAccountKey $accountKey = null,
    ): ServiceCredentialResult {
        try {
            $authorization = $this->oauth->get($userId, $providerId, $purpose, $accountKey);

            return new ServiceCredentialResult(
                CredentialType::OAuth,
                $authorization->grant(),
            );
        } catch (ServiceNotAuthorizedException|UnsupportedPurposeException) {
            return new ServiceCredentialResult(
                CredentialType::Password,
                $this->password->get($userId, $providerId, $purpose, $accountKey),
            );
        }
    }

    public function getForService(
        string $userId,
        string $serviceTypeId,
        string $targetId,
        ?string $accountId = null,
    ): ServiceCredentialResult {
        [$type, $target, $providerId, $accountKey] = $this->resolveService(
            $serviceTypeId,
            $targetId,
            $accountId,
        );

        if (in_array(CredentialType::OAuth, $target->credentialTypes(), true)) {
            try {
                return new ServiceCredentialResult(
                    CredentialType::OAuth,
                    $this->oauth->get($userId, $providerId, $type->purpose(), $accountKey)->grant(),
                );
            } catch (ServiceNotAuthorizedException|UnsupportedPurposeException $e) {
                if (!in_array(CredentialType::Password, $target->credentialTypes(), true)) {
                    throw $e;
                }
            }
        }

        if (in_array(CredentialType::Password, $target->credentialTypes(), true)) {
            return new ServiceCredentialResult(
                CredentialType::Password,
                $this->password->get($userId, $providerId, $type->purpose(), $accountKey),
            );
        }

        throw new \RuntimeException(
            'Service target has no supported credential type: ' . $target->key()
        );
    }

    public function initiate(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        string $returnUrl = '',
        ?string $requestingApp = null,
        ?ServiceAccountKey $accountKey = null,
    ): CredentialAcquisitionResult {
        try {
            $this->oauth->get($userId, $providerId, $purpose, $accountKey);

            return new CredentialAcquisitionResult(AcquisitionAction::AlreadyExists);
        } catch (UnsupportedPurposeException) {
            return $this->initiatePassword($userId, $providerId, $purpose, $accountKey);
        } catch (ServiceNotAuthorizedException) {
            // Continue with OAuth flow initiation below.
        }

        try {
            $redirect = $this->oauth->initiate(
                $userId,
                $providerId,
                $purpose,
                $returnUrl,
                $requestingApp,
                $accountKey,
            );

            if ($redirect !== null) {
                return new CredentialAcquisitionResult(
                    AcquisitionAction::Redirect,
                    (string) $redirect,
                );
            }

            try {
                $this->oauth->get($userId, $providerId, $purpose, $accountKey);

                return new CredentialAcquisitionResult(AcquisitionAction::AlreadyExists);
            } catch (ServiceNotAuthorizedException|UnsupportedPurposeException) {
                return $this->initiatePassword($userId, $providerId, $purpose, $accountKey);
            }
        } catch (UnsupportedPurposeException) {
            return $this->initiatePassword($userId, $providerId, $purpose, $accountKey);
        }
    }

    public function initiateForService(
        string $userId,
        string $serviceTypeId,
        string $targetId,
        ?string $accountId = null,
        string $returnUrl = '',
        ?string $requestingApp = null,
    ): CredentialAcquisitionResult {
        [$type, $target, $providerId, $accountKey] = $this->resolveService(
            $serviceTypeId,
            $targetId,
            $accountId,
        );

        if (in_array(CredentialType::OAuth, $target->credentialTypes(), true)) {
            $result = $this->initiateOAuth(
                $userId,
                $providerId,
                $type->purpose(),
                $returnUrl,
                $requestingApp,
                $accountKey,
            );
            if ($result->action !== AcquisitionAction::Unavailable
                || !in_array(CredentialType::Password, $target->credentialTypes(), true)
            ) {
                return $result;
            }
        }

        if (in_array(CredentialType::Password, $target->credentialTypes(), true)) {
            return $this->initiatePassword($userId, $providerId, $type->purpose(), $accountKey);
        }

        return new CredentialAcquisitionResult(AcquisitionAction::Unavailable);
    }

    private function initiateOAuth(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        string $returnUrl,
        ?string $requestingApp,
        ?ServiceAccountKey $accountKey,
    ): CredentialAcquisitionResult {
        try {
            $this->oauth->get($userId, $providerId, $purpose, $accountKey);

            return new CredentialAcquisitionResult(AcquisitionAction::AlreadyExists);
        } catch (ServiceNotAuthorizedException) {
            // Continue with OAuth flow initiation.
        } catch (UnsupportedPurposeException) {
            return new CredentialAcquisitionResult(AcquisitionAction::Unavailable);
        }

        try {
            $redirect = $this->oauth->initiate(
                $userId,
                $providerId,
                $purpose,
                $returnUrl,
                $requestingApp,
                $accountKey,
            );
        } catch (UnsupportedPurposeException) {
            return new CredentialAcquisitionResult(AcquisitionAction::Unavailable);
        }

        if ($redirect !== null) {
            return new CredentialAcquisitionResult(
                AcquisitionAction::Redirect,
                (string) $redirect,
            );
        }

        return new CredentialAcquisitionResult(AcquisitionAction::AlreadyExists);
    }

    private function initiatePassword(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        ?ServiceAccountKey $accountKey = null,
    ): CredentialAcquisitionResult {
        $provisioning = $this->password->initiate($userId, $providerId, $purpose, $accountKey);

        return match ($provisioning->action) {
            ProvisioningAction::UseSession
                => new CredentialAcquisitionResult(AcquisitionAction::AlreadyExists),
            ProvisioningAction::Redirect
                => new CredentialAcquisitionResult(
                    AcquisitionAction::Redirect,
                    $provisioning->redirectUri,
                    $provisioning->formFields,
                ),
            ProvisioningAction::ShowForm
                => new CredentialAcquisitionResult(
                    AcquisitionAction::ShowForm,
                    $provisioning->redirectUri,
                    $provisioning->formFields,
                ),
            ProvisioningAction::Unavailable
                => new CredentialAcquisitionResult(AcquisitionAction::Unavailable),
        };
    }

    public function revoke(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        ?ServiceAccountKey $accountKey = null,
    ): void {
        try {
            $this->oauth->revoke($userId, $providerId, $purpose, $accountKey);
        } catch (UnsupportedPurposeException) {
            // This target is password backed rather than OAuth backed.
        }

        $this->password->revoke($userId, $providerId, $purpose, $accountKey);
    }

    public function revokeForService(
        string $userId,
        string $serviceTypeId,
        string $targetId,
        ?string $accountId = null,
    ): void {
        [$type, $target, $providerId, $accountKey] = $this->resolveService(
            $serviceTypeId,
            $targetId,
            $accountId,
        );
        $purpose = $type->purpose();

        if (in_array(CredentialType::OAuth, $target->credentialTypes(), true)) {
            try {
                $this->oauth->revoke($userId, $providerId, $purpose, $accountKey);
            } catch (UnsupportedPurposeException) {
                // Continue with the password-backed side when configured.
            }
        }

        if (in_array(CredentialType::Password, $target->credentialTypes(), true)) {
            $this->password->revoke($userId, $providerId, $purpose, $accountKey);
        }
    }

    /**
     * @return array{0: ServiceTypeDescriptor, 1: ServiceTargetDescriptor, 2: string, 3: ServiceAccountKey}
     */
    private function resolveService(
        string $serviceTypeId,
        string $targetId,
        ?string $accountId,
    ): array {
        $type = $this->serviceTypes->get($serviceTypeId);
        $target = $type->target($targetId);
        $providerId = $target->referenceId() ?? $target->id();
        $accountKey = new ServiceAccountKey(
            $target->key(),
            $accountId ?? $target->id(),
        );

        return [$type, $target, $providerId, $accountKey];
    }
}
