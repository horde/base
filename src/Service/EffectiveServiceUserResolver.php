<?php

declare(strict_types=1);

namespace Horde\Horde\Service;

use Horde\Identity\Exception\IdentityNotFoundException;
use Horde\Identity\Identity;
use Horde\Identity\IdentityRepository;

/**
 * Resolves the stable Horde key used for service credentials.
 */
class EffectiveServiceUserResolver
{
    public function __construct(
        private readonly IdentityLinkService $identityLinks,
        private readonly IdentityRepository $identityRepository,
    ) {}

    public function resolve(string $sessionUserId): string
    {
        $identity = $this->identityLinks->resolveByUsername($sessionUserId);

        if ($identity === null) {
            try {
                $identity = $this->identityRepository->get($sessionUserId);
            } catch (IdentityNotFoundException) {
                return $sessionUserId;
            }
        }

        $identity = $this->resolveTerminalIdentity($identity);

        foreach ($this->identityLinks->getLinksForIdentity($identity->id) as $link) {
            if ($link->provider === AuthLink::PROVIDER_LOCAL) {
                return $link->externalId;
            }
        }

        return $identity->id;
    }

    private function resolveTerminalIdentity(Identity $identity): Identity
    {
        $seen = [];

        while ($identity->supersededBy !== null) {
            if (isset($seen[$identity->id])) {
                throw new \RuntimeException(
                    'Identity supersession cycle detected at ' . $identity->id
                );
            }
            $seen[$identity->id] = true;
            $identity = $this->identityRepository->get($identity->supersededBy);
        }

        return $identity;
    }
}
