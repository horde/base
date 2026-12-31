<?php

declare(strict_types=1);

namespace Horde\Horde\Config;

use Horde\Core\Config\Driver\Alarms\AlarmsDriverMeta;
use Horde\Core\Config\Driver\Cache\CacheDriverMeta;
use Horde\Core\Config\Driver\DriverRepository;
use Horde\Core\Config\Driver\Group\LdapGroupDriver;
use Horde\Core\Config\Driver\Group\MockGroupDriver;
use Horde\Core\Config\Driver\Group\NoGroupDriver;
use Horde\Core\Config\Driver\Group\SqlGroupDriver;
use Horde\Core\Config\Driver\HashTable\HashTableDriverMeta;
use Horde\Core\Config\Driver\History\HistoryDriverMeta;
use Horde\Core\Config\Driver\Lock\LockDriverMeta;
use Horde\Core\Config\Driver\Mailer\MailerDriverMeta;
use Horde\Core\Config\Driver\NoSql\NoSqlDriverMeta;
use Horde\Core\Config\Driver\Perms\NullPermsDriver;
use Horde\Core\Config\Driver\Perms\SqlPermsDriver;
use Horde\Core\Config\Driver\Prefs\FilePrefsDriver;
use Horde\Core\Config\Driver\Prefs\LdapPrefsDriver;
use Horde\Core\Config\Driver\Prefs\NoSqlPrefsDriver;
use Horde\Core\Config\Driver\Prefs\SessionPrefsDriver;
use Horde\Core\Config\Driver\Prefs\SqlPrefsDriver;
use Horde\Core\Config\Driver\SessionHandler\SessionHandlerDriverMeta;
use Horde\Core\Config\Driver\Share\ShareDriverMeta;
use Horde\Core\Config\Driver\Signup\SignupDriverMeta;
use Horde\Core\Config\Driver\Sql\SqlReferenceMeta;
use Horde\Core\Config\Driver\Token\TokenDriverMeta;
use Horde\Core\Config\Driver\Vfs\VfsDriverMeta;
use Horde\Core\Config\Driver\Auth\ApplicationAuthDriver;
use Horde\Core\Config\Driver\Auth\AutoAuthDriver;
use Horde\Core\Config\Driver\Auth\FtpAuthDriver;
use Horde\Core\Config\Driver\Auth\HttpAuthDriver;
use Horde\Core\Config\Driver\Auth\HttpRemoteAuthDriver;
use Horde\Core\Config\Driver\Auth\ImapAuthDriver;
use Horde\Core\Config\Driver\Auth\LdapAuthDriver;
use Horde\Core\Config\Driver\Auth\PamAuthDriver;
use Horde\Core\Config\Driver\Auth\RadiusAuthDriver;
use Horde\Core\Config\Driver\Auth\ShibbolethAuthDriver;
use Horde\Core\Config\Driver\Auth\SqlAuthDriver;
use Horde\Core\Config\Driver\Ldap\LdapDriver;
use Horde\Core\Config\LoggerConfigMeta;
use Horde\Core\Config\Metadata\ConditionalFields;
use Horde\Core\Config\Metadata\FieldType;
use Horde\Core\Config\Metadata\PropertyMetadata;
use Horde\Core\Config\Schema\ConfigSchema;
use Horde\Core\Config\Schema\ConfigSection;
use Horde\Core\Factory\ServiceTypeRegistryFactory;

final class HordeConfigSchema extends ConfigSchema
{
    public function __construct(DriverRepository $repository)
    {
        parent::__construct(
            'horde',
            'Horde base application configuration',
            [
                $this->generalSection(),
                new ConfigSection('sql', 'Default SQL database configuration', $this->connectionFields($repository, 'sql', 'phptype')),
                new ConfigSection('nosql', 'Default NoSQL database configuration', (new NoSqlDriverMeta($repository))->getFields()),
                new ConfigSection('ldap', 'Default LDAP configuration', (new LdapDriver())->getFields()),
                $this->authSection($repository),
                new ConfigSection('signup', 'User registration', (new SignupDriverMeta($repository))->getFields()),
                new ConfigSection('log', 'Logging', (new LoggerConfigMeta())->getFields()),
                new ConfigSection('prefs', 'Preference storage', $this->selectionFields($repository, 'prefs', 'driver')),
                new ConfigSection('group', 'Group storage', $this->selectionFields($repository, 'group', 'driver')),
                new ConfigSection('perms', 'Permission storage', $this->selectionFields($repository, 'perms', 'driver')),
                new ConfigSection('share', 'Share storage and policy', (new ShareDriverMeta())->getFields()),
                new ConfigSection('alarms', 'Alarm storage', (new AlarmsDriverMeta($repository))->getFields()),
                new ConfigSection('cache', 'Cache storage', (new CacheDriverMeta($repository))->getFields()),
                new ConfigSection('lock', 'Lock storage', (new LockDriverMeta($repository))->getFields()),
                new ConfigSection('token', 'Form token storage', (new TokenDriverMeta($repository))->getFields()),
                new ConfigSection('history', 'History storage', (new HistoryDriverMeta($repository))->getFields()),
                new ConfigSection('vfs', 'Virtual file storage', (new VfsDriverMeta($repository))->getFields()),
                new ConfigSection('mailer', 'Mail transport', (new MailerDriverMeta())->getFields()),
                new ConfigSection('sessionhandler', 'Session handler', [
                    ...(new SessionHandlerDriverMeta($repository))->getFields(),
                    new PropertyMetadata('hashtable', FieldType::BOOLEAN, 'Use distributed session cache', false, false),
                ]),
                new ConfigSection('hashtable', 'Distributed hash table', (new HashTableDriverMeta($repository))->getFields()),
                new ConfigSection('api', 'External API credentials', [
                    new PropertyMetadata('googlemaps', FieldType::PASSWORD, 'Google Maps API key'),
                    new PropertyMetadata('googlesafebrowsing', FieldType::PASSWORD, 'Google Safe Browsing API key'),
                    new PropertyMetadata('googlesearch', FieldType::PASSWORD, 'Google Search API key'),
                    new PropertyMetadata('bing', FieldType::PASSWORD, 'Bing Maps API key'),
                    new PropertyMetadata('geonames', FieldType::PASSWORD, 'GeoNames API key'),
                ]),
                new ConfigSection('oauth_server', 'OAuth2 and OpenID Connect server', [
                    new PropertyMetadata('enabled', FieldType::BOOLEAN, 'Enable OAuth2/OIDC server', false, false),
                    new PropertyMetadata('private_key_file', FieldType::TEXT, 'OAuth signing key path'),
                    new PropertyMetadata('key_id', FieldType::TEXT, 'OAuth signing key identifier', false, 'horde-1'),
                    new PropertyMetadata('issuer', FieldType::TEXT, 'OAuth issuer URL'),
                    new PropertyMetadata('access_token_ttl', FieldType::INTEGER, 'Access token lifetime', false, 3600),
                    new PropertyMetadata('refresh_token_ttl', FieldType::INTEGER, 'Refresh token lifetime', false, 2592000),
                ]),
                new ConfigSection('oauth_login', 'OAuth/OIDC login', [
                    new PropertyMetadata('enabled', FieldType::BOOLEAN, 'Enable OAuth/OIDC login', false, false),
                    new PropertyMetadata('show_connected_accounts', FieldType::BOOLEAN, 'Show connected accounts', false, true),
                ]),
                new ConfigSection('service_types', 'Application Service Type Registry', [
                    new PropertyMetadata(
                        name: 'registry_factory',
                        type: FieldType::TEXT,
                        description: 'Service type registry factory class. Empty or missing implies the ServiceTypeRegistryFactory.',
                        required: false,
                        default: ServiceTypeRegistryFactory::class,
                    ),
                ]),
            ]
        );
    }

    private function generalSection(): ConfigSection
    {
        return new ConfigSection('general', 'General Horde settings', [
            new PropertyMetadata('vhosts', FieldType::BOOLEAN, 'Enable virtual hosts', false, false),
            new PropertyMetadata('max_exec_time', FieldType::INTEGER, 'Maximum execution time', false, 0),
            new PropertyMetadata('compress_pages', FieldType::BOOLEAN, 'Compress pages', false, true),
            new PropertyMetadata('umask', FieldType::INTEGER, 'Process umask', false),
            new PropertyMetadata('testdisable', FieldType::BOOLEAN, 'Disable test scripts', false, false),
            new PropertyMetadata('tmpdir', FieldType::TEXT, 'Temporary directory'),
            new PropertyMetadata('use_ssl', FieldType::ENUM, 'SSL URL generation mode', false, 0, [
                '0' => 'Never',
                '1' => 'Always',
                '2' => 'Detect',
            ]),
        ]);
    }

    private function authSection(DriverRepository $repository): ConfigSection
    {
        return new ConfigSection('auth', 'Authentication', [
            new PropertyMetadata('admins', FieldType::STRING_LIST, 'Administrator users'),
            new PropertyMetadata('list_users', FieldType::ENUM, 'User listing mode', false, 'list', [
                'list' => 'List',
                'input' => 'Input',
                'both' => 'Both',
            ]),
            $this->driverSelection($repository, 'auth', 'driver', 'sql'),
        ]);
    }

    private function connectionFields(DriverRepository $repository, string $type, string $name): array
    {
        $options = [];
        $conditional = [];
        foreach ($repository->getByType($type) as $driverName => $driver) {
            $options[$driverName] = $driver->getDescription();
            $conditional[$driverName] = $driver->getFields();
        }
        return [
            new PropertyMetadata(
                name: $name,
                type: FieldType::SWITCH,
                description: ucfirst($type) . ' database driver',
                required: true,
                options: $options,
                conditionalFields: new ConditionalFields($conditional),
            ),
        ];
    }

    private function driverSelection(DriverRepository $repository, string $type, string $name, string $default): PropertyMetadata
    {
        $options = [];
        $conditional = [];
        foreach ($repository->getByType($type) as $driverName => $driver) {
            $options[$driverName] = $driver->getDescription();
            $conditional[$driverName] = $driver->getFields();
        }
        return new PropertyMetadata(
            name: $name,
            type: FieldType::SWITCH,
            description: ucfirst($type) . ' backend',
            required: true,
            default: $default,
            options: $options,
            conditionalFields: new ConditionalFields($conditional),
        );
    }

    private function selectionFields(DriverRepository $repository, string $type, string $name): array
    {
        return [$this->driverSelection($repository, $type, $name, array_key_first($repository->getByType($type)) ?? '')];
    }
}
