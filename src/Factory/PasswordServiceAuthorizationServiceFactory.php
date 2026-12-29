<?php

declare(strict_types=1);

namespace Horde\Horde\Factory;

use Horde\Core\Auth\AuthCredentialStore;
use Horde\Core\Service\CredentialProvisioningStrategy;
use Horde\Core\Service\CredentialStore;
use Horde\Core\Service\PasswordServiceAuthorizationService;
use Horde\Horde\Service\BasePasswordCredentialService;
use Horde\Horde\Service\EffectiveServiceUserResolver;
use Horde\Horde\Service\SessionToCredentialStoreProvisioner;
use Horde\Injector\Injector;

class PasswordServiceAuthorizationServiceFactory
{
    public function create(Injector $injector): PasswordServiceAuthorizationService
    {
        $store = $injector->getInstance(CredentialStore::class);
        $provisioner = $injector->getInstance(CredentialProvisioningStrategy::class);

        if ($provisioner instanceof \Horde\Core\Service\NullCredentialProvisioningStrategy) {
            $provisioner = new SessionToCredentialStoreProvisioner(
                $injector->getInstance(AuthCredentialStore::class),
                $store,
                $injector->getInstance(EffectiveServiceUserResolver::class),
            );
        }

        return new BasePasswordCredentialService(
            $store,
            $provisioner,
            $injector->getInstance(EffectiveServiceUserResolver::class),
        );
    }
}
