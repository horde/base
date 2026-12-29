<?php

declare(strict_types=1);

namespace Horde\Horde\Factory;

use Horde\Core\Service\PasswordServiceAuthorizationService;
use Horde\Core\Service\ServiceAuthorizationService;
use Horde\Core\Service\ServiceCredentialManager;
use Horde\Core\Service\ServiceTypeRegistry;
use Horde\Horde\Service\BaseServiceCredentialManager;
use Horde\Injector\Injector;

class ServiceCredentialManagerFactory
{
    public function create(Injector $injector): ServiceCredentialManager
    {
        return new BaseServiceCredentialManager(
            $injector->getInstance(ServiceAuthorizationService::class),
            $injector->getInstance(PasswordServiceAuthorizationService::class),
            $injector->getInstance(ServiceTypeRegistry::class),
        );
    }
}
