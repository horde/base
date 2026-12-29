<?php

declare(strict_types=1);

namespace Horde\Horde\Service;

use Horde\Core\Service\GrantStrategy;
use Horde\Core\Service\ServiceAuthorization;
use Horde\Core\Service\ServiceAccountKey;
use Horde\Core\Service\ServiceAuthorizationRepository;
use Horde\Core\Service\ServicePurpose;
use Horde\Core\Service\TokenGrantRepository;
use Horde\Db\Adapter;
use Horde\OAuth\Client\ScopeSet;
use RuntimeException;

/** SQL-backed ServiceAuthorization repository. */
class SqlServiceAuthorizationRepository implements ServiceAuthorizationRepository
{
    public function __construct(
        private readonly Adapter $db,
        private readonly TokenGrantRepository $grantRepo,
        private readonly string $table = 'horde_service_authorizations',
    ) {}

    public function find(
        string $userId,
        string $providerId,
        ServicePurpose $purpose,
        ?ServiceAccountKey $accountKey = null,
    ): ?ServiceAuthorization {
        [$accountSql, $accountParams] = $this->accountCriteria($accountKey);
        $row = $this->db->selectOne(
            'SELECT * FROM ' . $this->table . ' WHERE user_uid = ? AND provider_id = ? AND purpose_id = ? AND ' . $accountSql,
            [$userId, $providerId, $purpose->identifier(), ...$accountParams]
        );

        return $row ? $this->hydrate($row) : null;
    }

    public function findAll(
        string $userId,
        string $providerId,
        ?ServiceAccountKey $accountKey = null,
    ): array
    {
        [$accountSql, $accountParams] = $accountKey === null
            ? ['', []]
            : $this->accountCriteria($accountKey);
        $rows = $this->db->selectAll(
            'SELECT * FROM ' . $this->table . ' WHERE user_uid = ? AND provider_id = ?' . ($accountSql !== '' ? ' AND ' . $accountSql : ''),
            [$userId, $providerId, ...$accountParams]
        );

        return array_map(fn($row) => $this->hydrate($row), $rows);
    }

    public function findAllForUser(string $userId): array
    {
        $rows = $this->db->selectAll(
            'SELECT * FROM ' . $this->table . ' WHERE user_uid = ?',
            [$userId]
        );

        return array_map(fn($row) => $this->hydrate($row), $rows);
    }

    public function save(ServiceAuthorization $authorization): void
    {
        $now = time();

        $this->db->insert(
            'INSERT INTO ' . $this->table . ' (user_uid, provider_id, purpose_id, target_key, account_id, purpose_strategy, grant_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $authorization->userId(),
                $authorization->providerId(),
                $authorization->purpose()->identifier(),
                $authorization->serviceAccountKey()?->targetKey(),
                $authorization->serviceAccountKey()?->accountId(),
                $authorization->purpose()->grantStrategy()->value,
                $authorization->grant()->grantId(),
                $now,
            ]
        );
    }

    public function delete(ServiceAuthorization $authorization): void
    {
        $this->db->delete(
            'DELETE FROM ' . $this->table . ' WHERE user_uid = ? AND provider_id = ? AND purpose_id = ? AND ' . ($authorization->serviceAccountKey() === null ? 'target_key IS NULL AND account_id IS NULL' : 'target_key = ? AND account_id = ?'),
            [
                $authorization->userId(),
                $authorization->providerId(),
                $authorization->purpose()->identifier(),
                ...($authorization->serviceAccountKey() === null
                    ? []
                    : [
                        $authorization->serviceAccountKey()->targetKey(),
                        $authorization->serviceAccountKey()->accountId(),
                    ]),
            ]
        );
    }

    public function deleteAll(
        string $userId,
        string $providerId,
        ?ServiceAccountKey $accountKey = null,
    ): void
    {
        [$accountSql, $accountParams] = $accountKey === null
            ? ['', []]
            : $this->accountCriteria($accountKey);
        $this->db->delete(
            'DELETE FROM ' . $this->table . ' WHERE user_uid = ? AND provider_id = ?' . ($accountSql !== '' ? ' AND ' . $accountSql : ''),
            [$userId, $providerId, ...$accountParams]
        );
    }

    private function hydrate(array $row): ServiceAuthorization
    {
        $purpose = ServicePurpose::of(
            $row['purpose_id'],
            GrantStrategy::from($row['purpose_strategy'])
        );

        $grant = $this->grantRepo->findById($row['grant_id']);
        if ($grant === null) {
            throw new RuntimeException(
                "TokenGrant '{$row['grant_id']}' not found for ServiceAuthorization"
            );
        }

        // Required scopes are determined by provider config, we store empty for now
        $requiredScopes = new ScopeSet();

        return new ConcreteServiceAuthorization(
            userId: $row['user_uid'],
            providerId: $row['provider_id'],
            purpose: $purpose,
            grant: $grant,
            requiredScopes: $requiredScopes,
            accountKey: isset($row['target_key'], $row['account_id'])
                && $row['target_key'] !== null
                && $row['account_id'] !== null
                ? new ServiceAccountKey($row['target_key'], $row['account_id'])
                : null,
        );
    }

    /** @return array{0: string, 1: list<string>} */
    private function accountCriteria(?ServiceAccountKey $accountKey): array
    {
        if ($accountKey === null) {
            return ['target_key IS NULL AND account_id IS NULL', []];
        }

        return [
            'target_key = ? AND account_id = ?',
            [$accountKey->targetKey(), $accountKey->accountId()],
        ];
    }
}
