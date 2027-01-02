<?php

declare(strict_types=1);

namespace Horde\Horde\Config;

use Horde\PhpConfigFile\Schema\ConditionalFields;
use Horde\PhpConfigFile\Schema\FieldType;
use Horde\PhpConfigFile\Schema\PropertyMetadata;

/** Settings of conf.php which are not part of a section. */
final class HordeRootFields
{
    /** @return list<PropertyMetadata> */
    public function fields(): array
    {
        return [
            new PropertyMetadata(
                name: 'vhosts',
                type: FieldType::BOOLEAN,
                description: 'Enable virtual host configuration? If you want to use a single Horde installation for different virtual hosts, you can create separate configuration files for each virtual host, e.g. <code>conf-www.example.com.php</code> or <code>prefs-mail.example.com.php</code>. The global configuration files are always loaded first, and virtual host specific files are not required. If running command line scripts, you can specify the host name with the environment variable SERVER_NAME.',
                required: true,
                default: false,
            ),
            new PropertyMetadata(
                name: 'debug_level',
                type: FieldType::PHP_CODE,
                description: 'The value to set error_reporting() to. See http://www.php.net/manual/function.error-reporting.php for more information and possible values.',
                required: true,
                default: 'E_ALL & ~E_NOTICE',
            ),
            new PropertyMetadata(
                name: 'max_exec_time',
                type: FieldType::INTEGER,
                description: 'If we need to perform a long operation, what should we set max_execution_time to (in seconds)? 0 means no limit; however, a value of 0 will cause a warning if you are running in safe mode. See http://www.php.net/manual/function.set-time-limit.php for more information.',
                required: true,
                default: 0,
            ),
            new PropertyMetadata(
                name: 'compress_pages',
                type: FieldType::BOOLEAN,
                description: 'If this option is set to true, and you have the php zlib extension installed, pages over a certain size will be compressed and sent to the browser as gzip-encoded data in order to save bandwidth. There is little reason not to enable this.',
                required: true,
                default: true,
            ),
            new PropertyMetadata(
                name: 'secret_key',
                type: FieldType::PASSWORD,
                description: 'Secret key (random string) unique to this Horde installation.',
                required: true,
                nativeBooleans: true,
            ),
            new PropertyMetadata(
                name: 'umask',
                type: FieldType::INTEGER,
                description: 'What umask should we run with? This will affect the permissions on any temporary files that are created. This value is an integer.',
                required: true,
                default: 63,
            ),
            new PropertyMetadata(
                name: 'testdisable',
                type: FieldType::BOOLEAN,
                description: 'Disable the test script (horde/test.php)? For security reasons, this is disabled by default',
                required: true,
                default: true,
            ),
            new PropertyMetadata(
                name: 'tmpdir',
                type: FieldType::TEXT,
                description: 'If you want to use a temporary directory other than the system default or the one specified in php\'s upload_tmp_dir value, enter it here.',
                nativeBooleans: true,
            ),
            new PropertyMetadata(
                name: 'use_ssl',
                type: FieldType::INTEGER,
                description: 'Determines how we generate full URLs (for location headers and such).',
                required: true,
                default: 2,
                options: [
                    'Assume that we are not using SSL and never generate https     URLs.',
                    'Assume that we are using SSL and always generate https     URLs.',
                    'Attempt to auto-detect, and generate URLs     appropriately',
                    'Assume that we are not using SSL and generate https URLs only     for login.',
                ],
                nativeBooleans: true,
            ),
            new PropertyMetadata(
                name: 'safe_ips',
                type: FieldType::STRING_LIST,
                description: 'A list of IP subnets that are considered safe, e.g. to transfer encryption passphrases without requiring an HTTPS connection. (Example: 192.168.0.0, 10.0.0.0) To consider all connections to be safe (e.g. when SSL is handled by an SSL crypto card and not by the webserver) this value should be \'*\'.',
            ),
            new PropertyMetadata(
                name: 'log_accesskeys',
                type: FieldType::BOOLEAN,
                description: 'Should Horde log statistics about used access keys? This is only useful for translators of the UI. You also need to set the log level to at least INFO.',
                required: true,
                default: false,
            ),
            new PropertyMetadata(
                name: 'cachecss',
                type: FieldType::BOOLEAN,
                description: 'Cache CSS?',
                required: true,
                default: 'false',
                options: [
                    'false' => 'No',
                    'true' => 'Yes',
                ],
                conditionalFields: new ConditionalFields(
                    cases: [
                        'false' => [
                            new PropertyMetadata(
                                name: 'cachecssparams',
                                type: FieldType::OBJECT,
                                objectFields: [
                                    new PropertyMetadata(
                                        name: 'url_version_param',
                                        type: FieldType::BOOLEAN,
                                        description: 'Add version information to CSS URLs?',
                                        required: true,
                                        default: true,
                                    ),
                                ],
                            ),
                        ],
                        'true' => [
                            new PropertyMetadata(
                                name: 'cachecssparams',
                                type: FieldType::OBJECT,
                                objectFields: [
                                    new PropertyMetadata(
                                        name: 'driver',
                                        type: FieldType::SWITCH,
                                        description: 'How should we store the cached data?',
                                        required: true,
                                        default: 'filesystem',
                                        options: [
                                            'filesystem' => 'Filesystem (recommended)',
                                            'horde_cache' => 'Horde Cache',
                                        ],
                                        conditionalFields: new ConditionalFields(
                                            cases: [
                                                'filesystem' => [],
                                                'horde_cache' => [],
                                            ],
                                        ),
                                        nativeBooleans: true,
                                    ),
                                    new PropertyMetadata(
                                        name: 'filemtime',
                                        type: FieldType::BOOLEAN,
                                        description: 'Expire cache if the modification time of a CSS file has changed? This setting is useful for development installations. It should not be used in production environments, as it requires a filestat of every CSS file loaded on a page',
                                        required: true,
                                        default: false,
                                    ),
                                    new PropertyMetadata(
                                        name: 'lifetime',
                                        type: FieldType::INTEGER,
                                        description: 'Lifetime of the cached files, in seconds.',
                                        required: true,
                                        default: 86400,
                                    ),
                                ],
                            ),
                        ],
                    ],
                ),
                nativeBooleans: true,
            ),
            new PropertyMetadata(
                name: 'cachejs',
                type: FieldType::BOOLEAN,
                description: 'Cache javascript?',
                required: true,
                default: 'false',
                options: [
                    'false' => 'No',
                    'true' => 'Yes',
                ],
                conditionalFields: new ConditionalFields(
                    cases: [
                        'false' => [
                            new PropertyMetadata(
                                name: 'cachejsparams',
                                type: FieldType::OBJECT,
                                objectFields: [
                                    new PropertyMetadata(
                                        name: 'url_version_param',
                                        type: FieldType::BOOLEAN,
                                        description: 'Add version information to javascript URLs?',
                                        required: true,
                                        default: true,
                                    ),
                                ],
                            ),
                        ],
                        'true' => [
                            new PropertyMetadata(
                                name: 'cachejsparams',
                                type: FieldType::OBJECT,
                                objectFields: [
                                    new PropertyMetadata(
                                        name: 'driver',
                                        type: FieldType::SWITCH,
                                        description: 'How should we store the cached data?',
                                        required: true,
                                        default: 'filesystem',
                                        options: [
                                            'filesystem' => 'Filesystem (recommended)',
                                            'horde_cache' => 'Horde Cache',
                                        ],
                                        conditionalFields: new ConditionalFields(
                                            cases: [
                                                'filesystem' => [],
                                                'horde_cache' => [],
                                            ],
                                        ),
                                        nativeBooleans: true,
                                    ),
                                    new PropertyMetadata(
                                        name: 'compress',
                                        type: FieldType::SWITCH,
                                        description: 'How should we compress the cached files?',
                                        required: true,
                                        default: 'php',
                                        options: [
                                            'none' => 'No compression',
                                            'closure' => 'Google Closure Compiler (Best compression,       slowest speed)',
                                            'php' => 'Built-in compressor (Medium compression, good       speed)',
                                            'uglifyjs' => 'UglifyJS (NodeJS compressor; good       compression, good speed)',
                                            'yui' => 'YUI Compressor (Best compression, slowest       speed)',
                                        ],
                                        conditionalFields: new ConditionalFields(
                                            cases: [
                                                'none' => [],
                                                'closure' => [
                                                    new PropertyMetadata(
                                                        name: 'javapath',
                                                        type: FieldType::TEXT,
                                                        description: 'The path to the Java application launcher.',
                                                        required: true,
                                                        default: '/opt/java/jre/bin/java',
                                                        nativeBooleans: true,
                                                    ),
                                                    new PropertyMetadata(
                                                        name: 'closurepath',
                                                        type: FieldType::TEXT,
                                                        description: 'The path to the Closure compiler .jar file',
                                                        required: true,
                                                        nativeBooleans: true,
                                                    ),
                                                    new PropertyMetadata(
                                                        name: 'cmdline',
                                                        type: FieldType::TEXT,
                                                        description: 'Any additional command line arguments to use.',
                                                        nativeBooleans: true,
                                                    ),
                                                ],
                                                'php' => [],
                                                'uglifyjs' => [
                                                    new PropertyMetadata(
                                                        name: 'uglifyjspath',
                                                        type: FieldType::TEXT,
                                                        description: 'The path to the uglifyjs binary',
                                                        required: true,
                                                        nativeBooleans: true,
                                                    ),
                                                    new PropertyMetadata(
                                                        name: 'uglifyjsversion',
                                                        type: FieldType::ENUM,
                                                        description: 'The version of uglifyjs installed on the server.',
                                                        default: '2',
                                                        options: [
                                                            1 => 'Version 1 (deprecated)',
                                                            2 => 'Version 2',
                                                        ],
                                                        nativeBooleans: true,
                                                    ),
                                                    new PropertyMetadata(
                                                        name: 'uglifyjscmdline',
                                                        type: FieldType::TEXT,
                                                        description: 'The command line options to use. If set, this needs to be the complete command-line needed for your installed version of Uglifyjs.',
                                                        nativeBooleans: true,
                                                    ),
                                                ],
                                                'yui' => [
                                                    new PropertyMetadata(
                                                        name: 'javapath',
                                                        type: FieldType::TEXT,
                                                        description: 'The path to the Java application launcher.',
                                                        required: true,
                                                        default: '/opt/java/jre/bin/java',
                                                        nativeBooleans: true,
                                                    ),
                                                    new PropertyMetadata(
                                                        name: 'yuipath',
                                                        type: FieldType::TEXT,
                                                        description: 'The path to the YUI compressor .jar file',
                                                        required: true,
                                                        nativeBooleans: true,
                                                    ),
                                                    new PropertyMetadata(
                                                        name: 'cmdline',
                                                        type: FieldType::TEXT,
                                                        description: 'Any additional command line arguments to use.',
                                                        nativeBooleans: true,
                                                    ),
                                                ],
                                            ],
                                        ),
                                        nativeBooleans: true,
                                    ),
                                    new PropertyMetadata(
                                        name: 'lifetime',
                                        type: FieldType::INTEGER,
                                        description: 'Lifetime of the cached files, in seconds.',
                                        required: true,
                                        default: 604800,
                                    ),
                                ],
                            ),
                        ],
                    ],
                ),
                nativeBooleans: true,
            ),
            new PropertyMetadata(
                name: 'cachethemes',
                type: FieldType::BOOLEAN,
                description: 'Cache themes?',
                required: true,
                default: 'false',
                options: [
                    'false' => 'No',
                    'true' => 'Yes',
                ],
                conditionalFields: new ConditionalFields(
                    cases: [
                        'false' => [],
                        'true' => [
                            new PropertyMetadata(
                                name: 'cachethemesparams',
                                type: FieldType::OBJECT,
                                objectFields: [
                                    new PropertyMetadata(
                                        name: 'check',
                                        type: FieldType::SWITCH,
                                        description: 'The method to use to check for updated theme information.',
                                        required: true,
                                        default: 'appversion',
                                        options: [
                                            'appversion' => 'Application versions',
                                            'none' => 'None',
                                        ],
                                        conditionalFields: new ConditionalFields(
                                            cases: [
                                                'appversion' => [],
                                                'none' => [],
                                            ],
                                        ),
                                        nativeBooleans: true,
                                    ),
                                    new PropertyMetadata(
                                        name: 'lifetime',
                                        type: FieldType::INTEGER,
                                        description: 'Lifetime of the cached files, in seconds.',
                                        required: true,
                                        default: 604800,
                                    ),
                                ],
                            ),
                        ],
                    ],
                ),
                nativeBooleans: true,
            ),
            new PropertyMetadata(
                name: 'dav_root',
                type: FieldType::TEXT,
                description: 'Depending on your $conf[urls][pretty] settings, CalDAV/CardDAV URLs will be generated relative to the horde base application\'s RPC endpoint, usually /horde/rpc.php or /horde/rpc/ You can optionally configure any extra dav roots for your installation separated by semicolon; This requires additional rewriting setup on the webserver. If you are on a fresh installation, leave this empty. This option is designed to correctly support older horde installations where the dav root is in the webroot like /rpc/ or /rpc.php and existing clients expect their resources there. When a client hits that URL, DAV will be initialized with that alternative root path and correctly generate the expected XML answers. Still, $conf[urls][pretty] will be used for advertising RPC urls in the UI. This setting is also useful to support existing clients when switching between $conf[urls][pretty] settings or moving your horde installation relative to webroot.',
                nativeBooleans: true,
            ),
            new PropertyMetadata(
                name: 'nobase64_img',
                type: FieldType::BOOLEAN,
                description: 'Always send full URLs for image data? By default, Horde will send image data within the page itself if the browser supports it. This eliminates the need for additional server connections to grab the image data, at the expense of slightly larger page sizes.',
                default: false,
            ),
            new PropertyMetadata(
                name: 'urlshortener',
                type: FieldType::ENUM,
                description: 'Should Horde use a URL shortening service? This will be used when submitting URLs to social network providers.',
                required: true,
                default: 'false',
                options: [
                    'false' => 'None',
                    'TinyUrl' => 'TinyUrl',
                ],
                nativeBooleans: true,
            ),
        ];
    }
}
