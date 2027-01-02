<?php

declare(strict_types=1);

namespace Horde\Horde\Config;

use Horde\Core\Config\Driver\Vfs\VfsDriverMeta;
use Horde\PhpConfigFile\Schema\ConditionalFields;
use Horde\PhpConfigFile\Schema\ConfigSection;
use Horde\PhpConfigFile\Schema\DriverRepository;
use Horde\PhpConfigFile\Schema\FieldType;
use Horde\PhpConfigFile\Schema\PropertyMetadata;

/**
 * Composes backend selection fields from the registered drivers.
 *
 * $extra are the fields a particular use adds to the driver's own.
 */
final class HordeDriverFields
{
    private const HORDE_OR_CUSTOM = ['horde' => 'Horde defaults', 'custom' => 'Custom parameters'];

    private const VFS_ALIASES = [
        'None' => 'none',
        'File' => 'file',
        'Nosql' => 'nosql',
        'Sql' => 'sql',
        'Ssh2' => 'ssh2',
    ];

    public function __construct(
        private readonly DriverRepository $repository,
    ) {}

    /**
     * One backend switch offering every registered driver of a type.
     *
     * Driver fields are nested below "params" unless $params is false.
     */
    public function select(
        string $type,
        string $name,
        string $description,
        ?string $default = null,
        bool $params = true,
    ): PropertyMetadata {
        $options = [];
        $cases = [];
        foreach ($this->repository->getByType($type) as $driverName => $driver) {
            $options[$driverName] = $driver->getDescription();
            $fields = array_map($this->expand(...), $driver->getFields());
            $cases[$driverName] = $fields === [] || !$params
                ? $fields
                : [new PropertyMetadata('params', FieldType::OBJECT, objectFields: $fields)];
        }

        return new PropertyMetadata(
            name: $name,
            type: FieldType::SWITCH,
            description: $description,
            required: true,
            default: $default,
            options: $options,
            conditionalFields: new ConditionalFields($cases),
            nativeBooleans: true,
        );
    }

    /**
     * Replace the connection markers of driver fields.
     *
     * Drivers cannot know which database drivers are registered. They declare
     * optionsSource "connection:sql", "connection:nosql", "connection:ldapuser"
     * or "connection:ldap[:<excluded bind modes>]" and list the fields they add
     * to the connection as objectFields.
     */
    public function expand(PropertyMetadata $field): PropertyMetadata
    {
        $nested = array_map($this->expand(...), $field->objectFields);
        [$marker, $kind, $argument] = array_pad(explode(':', (string) $field->optionsSource, 3), 3, '');
        if ($marker === 'connection') {
            return match ($kind) {
                'sql' => $this->sql($field->name, $nested),
                'nosql' => $this->noSql($field->name, $nested),
                'ldap' => $this->ldap($field->name, $nested, excludeBind: $argument === '' ? [] : explode(',', $argument)),
                'ldapuser' => $this->ldapUser(),
            };
        }

        $conditional = $field->conditionalFields;
        if ($conditional !== null) {
            $cases = [];
            foreach ($conditional->getCases() as $case) {
                $cases[$case] = array_map($this->expand(...), $conditional->getFieldsForCase((string) $case));
            }
            $conditional = new ConditionalFields(
                $cases,
                [],
                array_map($this->expand(...), $conditional->getUnsetFields()),
            );
        }
        if ($nested === [] && $conditional === null) {
            return $field;
        }

        return new PropertyMetadata(...[
            ...get_object_vars($field),
            'conditionalFields' => $conditional,
            'objectFields' => $nested,
        ]);
    }

    /** @param list<PropertyMetadata> $extra */
    public function sql(
        string $name,
        array $extra = [],
        bool $baseconfig = false,
        string $default = '',
    ): PropertyMetadata {
        $options = ['false' => '[None]'];
        $cases = ['false' => []];
        foreach ($this->repository->getByType('sql') as $driverName => $driver) {
            $options[$driverName] = $driver->getDescription();
            $cases[$driverName] = $driver->getFields();
        }

        if ($baseconfig) {
            foreach ($cases as $case => $fields) {
                $cases[$case] = $this->merge($fields, $extra);
            }
            return new PropertyMetadata(
                name: $name,
                type: FieldType::SWITCH,
                description: 'SQL database driver',
                required: true,
                default: $default ?: 'false',
                options: $options,
                conditionalFields: new ConditionalFields($cases),
                nativeBooleans: true,
            );
        }

        $driver = new PropertyMetadata(
            name: 'phptype',
            type: FieldType::ENUM,
            description: 'SQL database driver',
            required: true,
            options: $options,
            conditionalFields: new ConditionalFields($cases),
            nativeBooleans: true,
        );
        return $this->reference($name, 'SQL driver configuration', $extra, [$driver, ...$extra]);
    }

    /** @param list<PropertyMetadata> $extra */
    public function noSql(
        string $name,
        array $extra = [],
        bool $baseconfig = false,
        string $default = '',
    ): PropertyMetadata {
        $drivers = $this->repository->getByType('nosql');
        $driverName = isset($drivers['mongodb']) ? 'mongodb' : (isset($drivers['mongo']) ? 'mongo' : null);
        $options = ['false' => '[None]'];
        $cases = ['false' => []];
        if ($driverName !== null) {
            $options['mongo'] = $drivers[$driverName]->getDescription();
            $cases['mongo'] = $drivers[$driverName]->getFields();
        }
        $aliases = $driverName === 'mongodb' ? ['mongodb' => 'mongo'] : [];

        if ($baseconfig) {
            foreach ($cases as $case => $fields) {
                $cases[$case] = $this->merge($fields, $extra);
            }
        }
        $driver = new PropertyMetadata(
            name: $baseconfig ? $name : 'phptype',
            type: FieldType::SWITCH,
            description: 'NoSQL database driver',
            required: true,
            default: $default ?: 'false',
            options: $options,
            conditionalFields: new ConditionalFields($cases),
            aliases: $aliases,
            nativeBooleans: true,
        );
        return $baseconfig
            ? $driver
            : $this->reference($name, 'NoSQL driver configuration', $extra, [$driver, ...$extra]);
    }

    /**
     * @param list<PropertyMetadata> $extra
     * @param list<string>           $excludeBind
     */
    public function ldap(
        string $name,
        array $extra = [],
        bool $baseconfig = false,
        string $default = '',
        bool $enabled = false,
        array $excludeBind = [],
    ): PropertyMetadata {
        $connection = $this->merge($this->ldapConnection($excludeBind), $extra);

        if ($baseconfig) {
            return new PropertyMetadata(
                name: $name,
                type: FieldType::BOOLEAN,
                description: 'Use LDAP?',
                required: true,
                default: $enabled,
                options: ['false' => 'No', 'true' => 'Yes'],
                conditionalFields: new ConditionalFields(['false' => [], 'true' => $connection]),
                nativeBooleans: true,
            );
        }

        $standard = [
            new PropertyMetadata('basedn', FieldType::TEXT, 'Base DN', true),
            new PropertyMetadata('scope', FieldType::ENUM, 'Search scope', true, null, [
                'sub' => 'Subtree search',
                'one' => 'One level',
            ]),
        ];
        return new PropertyMetadata(
            name: $name,
            type: FieldType::SWITCH,
            description: 'LDAP driver configuration',
            required: true,
            default: $default ?: 'horde',
            options: self::HORDE_OR_CUSTOM,
            conditionalFields: new ConditionalFields([
                'horde' => $this->merge($standard, $extra),
                'custom' => $this->merge($this->merge($connection, $standard), $extra),
            ]),
        );
    }

    public function ldapUser(): PropertyMetadata
    {
        return new PropertyMetadata(
            name: 'user',
            type: FieldType::OBJECT,
            description: 'LDAP user search settings',
            objectFields: [
                new PropertyMetadata('basedn', FieldType::TEXT, 'Base DN for searching the user DN'),
                new PropertyMetadata('uid', FieldType::TEXT, 'Username search key', true, 'uid'),
                new PropertyMetadata(
                    name: 'filter_type',
                    type: FieldType::SWITCH,
                    description: 'How to specify a filter for user lists',
                    default: 'objectclass',
                    options: ['filter' => 'LDAP filter string', 'objectclass' => 'List of objectClasses'],
                    conditionalFields: new ConditionalFields([
                        'filter' => [
                            new PropertyMetadata('filter', FieldType::TEXT, 'LDAP filter string', true, '(objectClass=*)'),
                        ],
                        'objectclass' => [
                            new PropertyMetadata('objectclass', FieldType::STRING_LIST, 'User object classes', true, ['*']),
                        ],
                    ]),
                ),
            ],
        );
    }

    /** @param array<string, list<PropertyMetadata>> $extraByCase Keyed by legacy or canonical driver name */
    public function vfs(
        string $name,
        array $extraByCase = [],
        bool $baseconfig = false,
        string $default = '',
    ): PropertyMetadata {
        $field = (new VfsDriverMeta($this->repository))->getFields()[0];
        $options = $field->options;
        foreach (self::VFS_ALIASES as $legacy => $canonical) {
            if (isset($options[$canonical])) {
                $options[$legacy] = $options[$canonical];
            }
        }
        $cases = [];
        foreach ($field->conditionalFields?->getCases() ?? [] as $case) {
            $cases[$case] = $field->conditionalFields->getFieldsForCase((string) $case);
        }
        if (!$baseconfig) {
            $options['horde'] = 'Horde defaults';
            $cases['horde'] = [];
        }
        foreach ($extraByCase as $case => $extra) {
            $case = self::VFS_ALIASES[$case] ?? $case;
            foreach ($cases[$case] ?? [] as $index => $params) {
                if ($params->name !== 'params' || $params->type !== FieldType::OBJECT) {
                    continue;
                }
                $cases[$case][$index] = new PropertyMetadata(
                    name: $params->name,
                    type: $params->type,
                    description: $params->description,
                    required: $params->required,
                    default: $params->default,
                    objectFields: $this->merge($extra, $params->objectFields),
                );
            }
        }

        return new PropertyMetadata(
            name: $name,
            type: $field->type,
            description: $field->description,
            required: $field->required,
            default: $default ?: 'horde',
            options: $options,
            conditionalFields: new ConditionalFields($cases),
            validationRules: $field->validationRules,
            objectFields: $field->objectFields,
            aliases: $field->aliases + self::VFS_ALIASES,
        );
    }

    /**
     * @param list<PropertyMetadata> $horde
     * @param list<PropertyMetadata> $custom
     */
    private function reference(string $name, string $description, array $horde, array $custom): PropertyMetadata
    {
        return new PropertyMetadata(
            name: $name,
            type: FieldType::SWITCH,
            description: $description,
            required: true,
            default: 'horde',
            options: self::HORDE_OR_CUSTOM,
            conditionalFields: new ConditionalFields(['horde' => $horde, 'custom' => $custom]),
        );
    }

    /**
     * @param list<string> $excludeBind
     * @return list<PropertyMetadata>
     */
    private function ldapConnection(array $excludeBind): array
    {
        $user = $this->ldapUser();
        $bindCases = [
            'anon' => [$user],
            'user' => [$user],
            'admin' => [
                new PropertyMetadata('binddn', FieldType::TEXT, 'DN used to bind to LDAP', true),
                new PropertyMetadata('bindpw', FieldType::PASSWORD, 'Password for bind DN', true),
                $user,
            ],
        ];
        foreach ($excludeBind as $case) {
            unset($bindCases[$case]);
        }

        return [
            new PropertyMetadata('hostspec', FieldType::STRING_LIST, 'LDAP server hostnames', true),
            new PropertyMetadata('port', FieldType::INTEGER, 'LDAP port'),
            new PropertyMetadata('tls', FieldType::BOOLEAN, 'Use TLS', false, false),
            new PropertyMetadata('timeout', FieldType::INTEGER, 'Connection timeout', false, 5),
            new PropertyMetadata(
                name: 'version',
                type: FieldType::ENUM,
                description: 'LDAP protocol version',
                required: true,
                default: 3,
                options: ['2' => 'LDAP v2 (deprecated)', '3' => 'LDAP v3'],
            ),
            new PropertyMetadata(
                name: 'bindas',
                type: FieldType::SWITCH,
                description: 'LDAP bind identity',
                required: true,
                default: 'admin',
                options: array_intersect_key([
                    'anon' => 'Bind anonymously',
                    'user' => 'Bind as the currently logged-in user',
                    'admin' => 'Bind with administrative/system credentials',
                ], $bindCases),
                conditionalFields: new ConditionalFields($bindCases),
            ),
        ];
    }

    /**
     * @param list<PropertyMetadata> $fields
     * @param list<PropertyMetadata> $fallback
     * @return list<PropertyMetadata>
     */
    private function merge(array $fields, array $fallback): array
    {
        return (new ConfigSection('', '', $fields))
            ->withFallback(new ConfigSection('', '', $fallback))
            ->getFields();
    }
}
