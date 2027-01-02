<?php

declare(strict_types=1);

namespace Horde\Horde\Config;

use Horde\PhpConfigFile\Schema\ConditionalFields;
use Horde\PhpConfigFile\Schema\ConfigSection;
use Horde\PhpConfigFile\Schema\FieldType;
use Horde\PhpConfigFile\Schema\PropertyMetadata;

/** Sections of conf.php whose shape does not depend on a pluggable backend. */
final class HordeSections
{
    public function __construct(
        private readonly HordeDriverFields $drivers,
    ) {}

    public function server(): ConfigSection
    {
        return new ConfigSection(
            'server',
            'General',
            [
                new PropertyMetadata(
                    name: 'name',
                    type: FieldType::PHP_CODE,
                    description: 'What server name should we use? You\'ll probably know if you need to change this default; only in situations where you need to override what Apache thinks the server name is.',
                    required: true,
                    default: '$_SERVER[\'SERVER_NAME\'] ?? $_SERVER[\'HTTP_HOST\']',
                ),
                new PropertyMetadata(
                    name: 'port',
                    type: FieldType::PHP_CODE,
                    description: 'What port number is the webserver running on? Again, you shouldn\'t need to change the default, and you probably know it if you do. The exception is if you have chosen to always generate https URLs, as described above.',
                ),
            ],
        );
    }

    public function urls(): ConfigSection
    {
        return new ConfigSection(
            'urls',
            'General',
            [
                new PropertyMetadata(
                    name: 'token_lifetime',
                    type: FieldType::INTEGER,
                    description: 'This is the length of time in minutes that links protected with request tokens (to prevent cross-site request forgery) will be valid. Higher values may make your users more vulnerable to these attacks.',
                    required: true,
                    default: 30,
                ),
                new PropertyMetadata(
                    name: 'hmac_lifetime',
                    type: FieldType::INTEGER,
                    description: 'This is the length of time in minutes that links signed with HMACs (to prevent forged URL parametes) will be valid. Higher values may make your users more vulnerable to forgery or phishing.',
                    required: true,
                    default: 30,
                ),
                new PropertyMetadata(
                    name: 'pretty',
                    type: FieldType::ENUM,
                    description: 'Use pretty URLs? WARNING: Many modern Horde features (Admin API, responsive UI, REST endpoints) require URL rewriting and will break if set to \'No\'. For Apache with mod_rewrite: use .htaccess in webroot. For Nginx: configure location blocks with try_files. For PHP built-in server: router script handles rewriting automatically. Setting to \'No\' is only recommended for legacy deployments.',
                    default: 'false',
                    options: [
                        'false' => 'No (GET-based URLs) - Not recommended: breaks modern features',
                        'rewrite' => 'URL rewriting (Apache mod_rewrite, Nginx, PHP built-in server) - Recommended',
                    ],
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function adminApi(): ConfigSection
    {
        return new ConfigSection(
            'admin_api',
            'General',
            [
                new PropertyMetadata(
                    name: 'admin_secret',
                    type: FieldType::PASSWORD,
                    description: 'Cryptographically random secret for administrative API authentication (default length: 128 characters, minimum: 51 characters). Generated automatically by hordectl - do not set manually. Setting to empty string or a string below 51 characters disables admin access until reconfigured. Use \'hordectl secret:generate\' to create or \'hordectl secret:rotate\' to change. This value grants full administrative access - never share it or commit it to version control.',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    description: 'Enable the administrative REST API for hordectl. Requires admin_secret to be set. WARNING: This API provides full administrative control over Horde.',
                    required: true,
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'path',
                    type: FieldType::TEXT,
                    description: 'URL path for administrative API endpoint',
                    required: true,
                    default: 'admin/api',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function session(): ConfigSection
    {
        return new ConfigSection(
            'session',
            'General',
            [
                new PropertyMetadata(
                    name: 'name',
                    type: FieldType::TEXT,
                    description: 'What name should we use for the session that Horde applications share? If you want to share sessions with other applications on your webserver, you will need to make sure that they are using the same session name. This value can also be used to invalidate previous sessions when upgrading your local version of Horde (Note: Session names must consist of only alphanumeric characters.)',
                    required: true,
                    default: 'Horde',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'use_only_cookies',
                    type: FieldType::BOOLEAN,
                    description: 'Should we only allow session information to be stored in a session cookie and not be passed by URL (GET) parameters? This is on by default because passing session information in the URL is a security risk. <b>Consider carefully before turning it off</b>. Cookies must be working and enabled in the browser though, or you won\'t be able to login to Horde. If false, session information will be passed via both the URL and cookies.',
                    required: true,
                    default: true,
                ),
                new PropertyMetadata(
                    name: 'timeout',
                    type: FieldType::INTEGER,
                    description: 'The cookie lifetime (in seconds). If 0, (DEFAULT; RECOMMENDED) cookies will expire when the browser closes. Otherwise, this is the length after which a cookie will expire (this lifetime is updated after every browser request). Setting a non-zero value is NOT RECOMMENDED as there is no guarantee a session will ever expire; additionally, the session expiration value is based on the SERVER, not the CLIENT, so this will most certainly not work the way you want/think it should (see http://www.php.net/manual/en/function.session-set-cookie-params.php) for further information.',
                    required: true,
                    default: 0,
                ),
                new PropertyMetadata(
                    name: 'cache_limiter',
                    type: FieldType::TEXT,
                    description: 'What caching level should we use for the session? DO NOT CHANGE THIS UNLESS YOU <strong>REALLY </strong> KNOW WHAT YOU ARE DOING. Setting this to anything other than \'nocache\' will almost certainly result in severely broken script behavior.',
                    required: true,
                    default: 'nocache',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'max_time',
                    type: FieldType::INTEGER,
                    description: 'Session Maximum Lifetime The maximum length of time (in seconds) a session can be active after user authentication before it will be destroyed. Sessions may otherwise never timeout if a user never closes their browser. IMPORTANT FOR JWT AUTHENTICATION: If using JWT authentication with refresh tokens, this value MUST be greater than or equal to the JWT refresh token lifetime (auth.jwt.refresh_ttl). Why: Horde\'s hybrid authentication model stores backend credentials (IMAP/SMTP passwords, CalDAV credentials) in the session. When a JWT refresh token is used to obtain a new access token, the session must still exist to provide these credentials. If the session expires before the refresh token, API calls will fail even though the JWT is still valid. Recommended Values: - High security: 86400 (1 day) - Standard: 2592000 (30 days) - RECOMMENDED, matches default refresh token - Extended: 7776000 (90 days) - Disabled: 0 (no maximum - NOT RECOMMENDED) Note: Active sessions typically extend on each request (rolling window), so this timeout applies to inactive sessions. A 30-day maximum means users must log in again after 30 days of inactivity. Default: 2592000 (30 days, matches JWT refresh token lifetime)',
                    required: true,
                    default: 2592000,
                ),
                new PropertyMetadata(
                    name: 'key_format',
                    type: FieldType::ENUM,
                    description: 'Encryption Key Format for Session Payload Controls how Horde derives the per-session symmetric key that protects encrypted session slots (IMAP/SMTP passwords, LDAP bind credentials, other app-scoped secrets stored via Horde_Session::ENCRYPT). Three formats are supported so operators can upgrade in place without losing access to existing sessions: - \'hkdf-with-legacy-fallback\' (DEFAULT, RECOMMENDED): Write new session slots under the HKDF-derived key format. When reading, try HKDF first. Fall back to the pre-HKDF raw-key shape if the session was created before this version. This is the safe upgrade path. Existing logged-in users are not forced to re-authenticate. - \'hkdf-only\': Refuse to read pre-HKDF session shapes. Use after all active sessions have been minted under HKDF (i.e. after all users have logged in at least once on the new version). Slightly reduces attack surface by removing the legacy code path. - \'legacy-only\': Rollback mode. Ignore HKDF entirely and use the pre-HKDF raw per-session key stored in the session payload. Use only as a rollback lever if an HKDF-related regression is observed. Not recommended for new installs. Requires a non-empty $conf[\'secret_key\'] for hkdf-* formats. See horde/Core#182 for the introduction of this switch.',
                    required: true,
                    default: 'hkdf-with-legacy-fallback',
                    options: [
                        'hkdf-with-legacy-fallback' => 'HKDF derivation with legacy read fallback (recommended)',
                        'hkdf-only' => 'HKDF derivation only, refuse legacy sessions',
                        'legacy-only' => 'Pre-HKDF raw-key format only (rollback mode)',
                    ],
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function cookie(): ConfigSection
    {
        return new ConfigSection(
            'cookie',
            'General',
            [
                new PropertyMetadata(
                    name: 'domain',
                    type: FieldType::PHP_CODE,
                    description: 'Cookie Domain Configuration IMPORTANT: This setting controls which domains can access Horde\'s session cookies. SCENARIO 1: Localhost Development Set to empty string \'\' for local development without a domain (http://localhost/horde). SCENARIO 2: Single Domain (DEFAULT - RECOMMENDED for security) Use $_SERVER[\'SERVER_NAME\'] or $_SERVER[\'HTTP_HOST\'] for single-domain operation. Example: https://mail.example.com Cookies work ONLY on mail.example.com, not other subdomains. Most secure option - each subdomain is isolated. SCENARIO 3: Multiple Subdomains (Shared cookies across subdomains) Use \'.example.com\' (WITH leading dot) to share cookies across subdomains. Example: \'.example.com\' allows cookies on mail.example.com, calendar.example.com, etc. SECURITY WARNING: Broad cookie domains mean ALL subdomains are equally trusted. If an attacker compromises ANY subdomain, they can steal sessions from ALL other subdomains. Only use if all subdomains are under your control and have the same security level. OWASP recommends against broad cookie domains - consider using OAuth2/OIDC central auth service instead for better security. SCENARIO 4: Multiple Unrelated Domains (NOT SUPPORTED) Cookies CANNOT be shared across completely different domains (e.g., www.mail-service.com and www.calendar-app.com). Browser security (Same-Origin Policy) prevents this. Use OAuth2 or OpenID Connect central authentication service instead. For subdomain operation (SCENARIO 3), you may also need to configure SameSite cookie policy. See session configuration options.',
                    required: true,
                    default: '$_SERVER[\'SERVER_NAME\'] ?? $_SERVER[\'HTTP_HOST\']',
                ),
                new PropertyMetadata(
                    name: 'path',
                    type: FieldType::TEXT,
                    description: 'What path should we set cookies to? For maximum security this should match the URL where Horde is on your webserver. If Horde is at /horde, then this should be \'/horde\'. If Horde is installed as the document root, then this needs to be \'/\' - NOT \'\'. If IE will be used to access Horde modules, you should read this first (discussing issues with IE\'s Content Advisor): http://lists.horde.org/archives/imp/Week-of-Mon-20030113/029149.html',
                    required: true,
                    default: '/',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function sessionWhoami(): ConfigSection
    {
        return new ConfigSection(
            'session_whoami',
            'General',
            [
                new PropertyMetadata(
                    name: 'public',
                    type: FieldType::BOOLEAN,
                    description: 'Whether the /api/v1/session/whoami endpoint serves anonymous callers. When false (default), unauthenticated callers receive 401. When true, anonymous callers see their freshly minted session id and an empty credentials map. The endpoint exists primarily for end-to-end smoke testing of the modern session middleware stack. Will be replaced by a permissions check once the modern permissions stack lands.',
                    required: true,
                    default: false,
                ),
            ],
        );
    }

    public function auth(): ConfigSection
    {
        return new ConfigSection(
            'auth',
            'Authentication',
            [
                new PropertyMetadata(
                    name: 'admins',
                    type: FieldType::STRING_LIST,
                    description: 'Which users should be treated as administrators (root, super-user) by Horde? If using a user name hook, these have to be internal Horde user names after the conversion.',
                ),
                new PropertyMetadata(
                    name: 'list_users',
                    type: FieldType::ENUM,
                    description: 'If the authentication backend is capable of listing all users, should we show this list to the users, e.g. in the permissions screen?',
                    required: true,
                    default: 'list',
                    options: [
                        'list' => 'Show a drop down list',
                        'input' => 'Show an input field',
                        'both' => 'Show both, a list and an input field',
                    ],
                    nativeBooleans: true,
                ),
                $this->drivers->select('auth', 'driver', 'What backend should we use for authenticating users to Horde?', 'application'),
                new PropertyMetadata(
                    name: 'params',
                    type: FieldType::OBJECT,
                    objectFields: [
                        new PropertyMetadata(
                            name: 'count_bad_logins',
                            type: FieldType::BOOLEAN,
                            description: 'Should Horde count the number of bad logins?',
                            default: false,
                        ),
                        new PropertyMetadata(
                            name: 'login_block',
                            type: FieldType::BOOLEAN,
                            description: 'Allow to block logins for certain users?',
                            default: false,
                        ),
                        new PropertyMetadata(
                            name: 'login_block_count',
                            type: FieldType::INTEGER,
                            description: 'After how many failed logins the login should be blocked? Setting 0 disables the feature',
                            default: 5,
                        ),
                        new PropertyMetadata(
                            name: 'login_block_time',
                            type: FieldType::INTEGER,
                            description: 'How many minutes should the login be blocked? Setting 0 means permanent blocking',
                            default: 5,
                        ),
                    ],
                ),
                new PropertyMetadata(
                    name: 'lowercase',
                    type: FieldType::BOOLEAN,
                    description: 'Lowercase all user names after logging in? Horde is case sensitive while many authentication backends are case insensitive. Enabling this setting will normalize all user names. If you need all user names internally to be exactly like entered in the login screen, or if you allowed this in versions prior to Horde 6, disable this flag.',
                    default: true,
                ),
                new PropertyMetadata(
                    name: 'resetpassword',
                    type: FieldType::BOOLEAN,
                    description: 'Allow users to reset passwords and provide a link on the login screen?',
                    required: true,
                    default: 'true',
                    options: [
                        'true' => 'Yes',
                        'false' => 'No',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'true' => [
                                new PropertyMetadata(
                                    name: 'resetpassword_from',
                                    type: FieldType::TEXT,
                                    description: 'The e-mail address to send password reset e-mails from. If empty, is sent from the user\'s e-mail address.',
                                    nativeBooleans: true,
                                ),
                            ],
                            'false' => [],
                        ],
                    ),
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'show_password_login',
                    type: FieldType::BOOLEAN,
                    description: 'Show the username/password login form? Warning: disabling this hides the password form for ALL users, regardless of which auth driver is configured. Only the configured OIDC/OAuth provider buttons will be shown on the login page. Use this to enforce provider-based login instance-wide (e.g. when all accounts must authenticate via an external IdP and password-based login should never be offered, even as a fallback). Do not disable this unless every user of this instance has a working OIDC/OAuth login path — there is no per-user override.',
                    required: true,
                    default: 'true',
                    options: [
                        'true' => 'Yes',
                        'false' => 'No',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'true' => [],
                            'false' => [],
                        ],
                    ),
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'checkip',
                    type: FieldType::BOOLEAN,
                    description: 'Should we always store and validate the IP address of the client (as seen by the web server) in the session? Doing so will help increase security by making it harder for an attacker from another host to hijack the session.',
                    required: true,
                    default: true,
                ),
                new PropertyMetadata(
                    name: 'checkbrowser',
                    type: FieldType::BOOLEAN,
                    description: 'Should we always store and validate the browser string of the client (as seen by the web server) in the session? Doing so will help increase security by making it harder for an attacker to hijack the session.',
                    required: true,
                    default: true,
                ),
                new PropertyMetadata(
                    name: 'alternate_login',
                    type: FieldType::TEXT,
                    description: 'If this is not false, it is assumed to be the URL of an alternate login screen which will be used in place of horde\'s default login screen. The URL will have an "app" parameter appended that contains the application that redirected to the login screen, and a "url" parameter with the originally requested URL. The alternate login screen should redirect to that URL after authentication. Alternatively you can include a "%u" place holder in the alternate URL that will be replaced by that original URL. Optionally appended URL parameters are "logout_reason" that contains a number with the logout reason (see the Horde_Auth::REASON_* constants for possible values), and "logout_msg" that contains an error message describing the logout reason.',
                    required: true,
                    default: 'false',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'redirect_on_logout',
                    type: FieldType::TEXT,
                    description: 'If this is not false, it is assumed to be the URL of an alternate logout page which users will be sent to when they log out.',
                    required: true,
                    default: 'false',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'tos',
                    type: FieldType::OBJECT,
                    objectFields: [
                        new PropertyMetadata(
                            name: 'file',
                            type: FieldType::TEXT,
                            description: 'If you want to require users to accept certain terms before they can use the system, enter the path of the agreement file to display here.',
                            nativeBooleans: true,
                        ),
                    ],
                ),
                new PropertyMetadata(
                    name: 'jwt',
                    type: FieldType::OBJECT,
                    objectFields: [
                        new PropertyMetadata(
                            name: 'enabled',
                            type: FieldType::BOOLEAN,
                            description: 'Enable JWT authentication for API access? When enabled, clients can use /api/v1/auth/login to obtain JWT access and refresh tokens, and use those tokens to authenticate API requests.',
                            required: true,
                            default: false,
                        ),
                        new PropertyMetadata(
                            name: 'secret_file',
                            type: FieldType::TEXT,
                            description: 'Path to file containing JWT signing secret. SETUP INSTRUCTIONS: 1. Generate a strong random secret (32+ bytes): openssl rand -base64 32 > ${HORDE_CONFIG_BASE}/horde/jwt.secret 2. Set secure file permissions (readable only by web server user): chmod 600 ${HORDE_CONFIG_BASE}/horde/jwt.secret chown www-data:www-data ${HORDE_CONFIG_BASE}/horde/jwt.secret 3. Leave this field empty to use default location, or specify custom path. DEFAULT LOCATION: When this field is empty, Horde will look for: ${HORDE_CONFIG_BASE}/horde/jwt.secret Where HORDE_CONFIG_BASE is typically: - Modern deployment: /path/to/var/config - Legacy deployment: Falls back to vendor/horde/horde/../../../var/config CUSTOM LOCATION: You can specify an absolute path (recommended for production): /var/horde/secrets/jwt.secret Or a relative path (resolved relative to HORDE_CONFIG_BASE): horde/jwt.secret SECURITY REQUIREMENTS: - File must contain at least 32 bytes (256 bits) of random data - File permissions must be 600 (readable only by web server user) - Store outside web root if possible - Never commit to version control (add to .gitignore) Example absolute path: /var/horde/secrets/jwt.secret Example relative path: horde/jwt.secret (resolves to ${HORDE_CONFIG_BASE}/horde/jwt.secret)',
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'issuer',
                            type: FieldType::TEXT,
                            description: 'JWT issuer identifier. Typically your domain name or application name. This value is included in tokens and validated on token verification.',
                            default: 'localhost',
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'access_ttl',
                            type: FieldType::INTEGER,
                            description: 'Access token lifetime in seconds. Access tokens are short-lived and used for API requests. Recommended: 3600 (1 hour). Range: 300-7200 (5 minutes to 2 hours).',
                            required: true,
                            default: 3600,
                        ),
                        new PropertyMetadata(
                            name: 'refresh_ttl',
                            type: FieldType::INTEGER,
                            description: 'Refresh token lifetime in seconds. Refresh tokens are long-lived and used to obtain new access tokens. Must be <= session.max_time for hybrid authentication. Recommended: 2592000 (30 days). Range: 86400-7776000 (1-90 days).',
                            required: true,
                            default: 2592000,
                        ),
                    ],
                ),
            ],
        );
    }

    public function signup(): ConfigSection
    {
        return new ConfigSection(
            'signup',
            'Signing Up',
            [
                new PropertyMetadata(
                    name: 'allow',
                    type: FieldType::BOOLEAN,
                    description: 'Allow non-registered users to register and provide a link on the login screen?',
                    required: true,
                    default: 'false',
                    options: [
                        'true' => 'Yes',
                        'false' => 'No',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'true' => [
                                new PropertyMetadata(
                                    name: 'driver',
                                    type: FieldType::SWITCH,
                                    description: 'What signup driver should we use?',
                                    required: true,
                                    default: 'Sql',
                                    options: [
                                        'Sql' => 'SQL Database',
                                    ],
                                    conditionalFields: new ConditionalFields(
                                        cases: [
                                            'Sql' => [
                                                new PropertyMetadata(
                                                    name: 'params',
                                                    type: FieldType::OBJECT,
                                                    objectFields: [
                                                        $this->drivers->sql(
                                                            'driverconfig',
                                                            extra: [
                                                                new PropertyMetadata(
                                                                    name: 'table',
                                                                    type: FieldType::TEXT,
                                                                    description: 'The name of the signup table in the database [horde_signups]',
                                                                    nativeBooleans: true,
                                                                ),
                                                            ],
                                                        ),
                                                    ],
                                                ),
                                            ],
                                        ],
                                    ),
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'email',
                                    type: FieldType::TEXT,
                                    description: 'Specify an email address, if a message should be send to notify about new signups, including links for approving and denying.',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'approve',
                                    type: FieldType::BOOLEAN,
                                    description: 'Admin has to approve any user submitted registration requests? (WARNING: Setting to false would mean that every user who signs up would have automatic access to your horde system.)',
                                    default: true,
                                ),
                            ],
                            'false' => [],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function log(): ConfigSection
    {
        return new ConfigSection(
            'log',
            'Logging',
            [
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    description: 'Should Horde log errors and other useful information?',
                    required: true,
                    default: true,
                    options: [
                        'true' => 'Yes',
                        'false' => 'No',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'true' => [
                                new PropertyMetadata(
                                    name: 'priority',
                                    type: FieldType::ENUM,
                                    description: 'What level of messages should we log? Each level logs itself and all those that come before it: ALERT would only log alerts and emergencies, but DEBUG would log everything.',
                                    required: true,
                                    default: 'NOTICE',
                                    options: [
                                        'EMERG' => 'EMERG',
                                        'ALERT' => 'ALERT',
                                        'CRIT' => 'CRIT',
                                        'ERR' => 'ERR',
                                        'WARNING' => 'WARN',
                                        'NOTICE' => 'NOTICE',
                                        'INFO' => 'INFO',
                                        'DEBUG' => 'DEBUG',
                                    ],
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'ident',
                                    type: FieldType::TEXT,
                                    description: 'What identifier should we use in the logs?',
                                    default: 'HORDE',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'time_format',
                                    type: FieldType::TEXT,
                                    description: 'What time format should we use in the logs? (Acceptable formats are the inputs to PHP\'s date() function). Leave blank to use the default.',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'type',
                                    type: FieldType::SWITCH,
                                    description: 'What log driver should we use?',
                                    required: true,
                                    default: 'file',
                                    options: [
                                        'file' => 'File',
                                        'stream' => 'PHP Stream',
                                        'syslog' => 'Syslog',
                                    ],
                                    conditionalFields: new ConditionalFields(
                                        cases: [
                                            'file' => [
                                                new PropertyMetadata(
                                                    name: 'name',
                                                    type: FieldType::TEXT,
                                                    description: 'Path to the log file',
                                                    required: true,
                                                    default: '/tmp/horde.log',
                                                    nativeBooleans: true,
                                                ),
                                                new PropertyMetadata(
                                                    name: 'params',
                                                    type: FieldType::OBJECT,
                                                    objectFields: [
                                                        new PropertyMetadata(
                                                            name: 'append',
                                                            type: FieldType::BOOLEAN,
                                                            description: 'Should new log entries be appended to an existing log file? If this is false, new log files will overwrite existing ones.',
                                                            required: true,
                                                            default: true,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'format',
                                                            type: FieldType::SWITCH,
                                                            description: 'What format should the log entries be in?',
                                                            default: 'default',
                                                            options: [
                                                                'custom' => 'Custom Template',
                                                                'default' => 'Default',
                                                                'xml' => 'XML',
                                                            ],
                                                            conditionalFields: new ConditionalFields(
                                                                cases: [
                                                                    'custom' => [
                                                                        new PropertyMetadata(
                                                                            name: 'template',
                                                                            type: FieldType::TEXT,
                                                                            description: 'The custom logging template to use.',
                                                                            required: true,
                                                                            nativeBooleans: true,
                                                                        ),
                                                                    ],
                                                                    'default' => [],
                                                                    'xml' => [],
                                                                ],
                                                            ),
                                                            allowUnset: true,
                                                            nativeBooleans: true,
                                                        ),
                                                    ],
                                                ),
                                            ],
                                            'stream' => [
                                                new PropertyMetadata(
                                                    name: 'name',
                                                    type: FieldType::TEXT,
                                                    description: 'A valid-PHP stream interface to use for logging.',
                                                    required: true,
                                                    nativeBooleans: true,
                                                ),
                                                new PropertyMetadata(
                                                    name: 'params',
                                                    type: FieldType::OBJECT,
                                                    objectFields: [
                                                        new PropertyMetadata(
                                                            name: 'format',
                                                            type: FieldType::SWITCH,
                                                            description: 'What format should the log entries be in?',
                                                            default: 'default',
                                                            options: [
                                                                'custom' => 'Custom Template',
                                                                'default' => 'Default',
                                                                'xml' => 'XML',
                                                            ],
                                                            conditionalFields: new ConditionalFields(
                                                                cases: [
                                                                    'custom' => [
                                                                        new PropertyMetadata(
                                                                            name: 'template',
                                                                            type: FieldType::TEXT,
                                                                            description: 'The custom logging template to use.',
                                                                            required: true,
                                                                            nativeBooleans: true,
                                                                        ),
                                                                    ],
                                                                    'default' => [],
                                                                    'xml' => [],
                                                                ],
                                                            ),
                                                            allowUnset: true,
                                                            nativeBooleans: true,
                                                        ),
                                                    ],
                                                ),
                                            ],
                                            'syslog' => [
                                                new PropertyMetadata(
                                                    name: 'name',
                                                    type: FieldType::PHP_CODE,
                                                    description: 'Syslog facility to use',
                                                    required: true,
                                                ),
                                            ],
                                        ],
                                    ),
                                    nativeBooleans: true,
                                ),
                            ],
                            'false' => [],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function prefs(): ConfigSection
    {
        return new ConfigSection(
            'prefs',
            'Preferences',
            [
                new PropertyMetadata(
                    name: 'maxsize',
                    type: FieldType::INTEGER,
                    description: 'The maximum size of a preferences entry (in bytes).',
                    required: true,
                    default: 65535,
                ),
                $this->drivers->select('prefs', 'driver', 'What preferences driver should we use?', 'Sql'),
            ],
        );
    }

    public function alarms(): ConfigSection
    {
        return new ConfigSection(
            'alarms',
            'Alarms',
            [
                $this->drivers->select('alarms', 'driver', 'What alarm storage driver should we use?', 'Sql'),
            ],
        );
    }

    public function group(): ConfigSection
    {
        return new ConfigSection(
            'group',
            'Groups',
            [
                new PropertyMetadata(
                    name: 'cache',
                    type: FieldType::BOOLEAN,
                    description: 'Enable group caching?',
                    default: false,
                ),
                $this->drivers->select('group', 'driver', 'What backend should we use for Horde Groups?', 'Sql'),
            ],
        );
    }

    public function perms(): ConfigSection
    {
        return new ConfigSection(
            'perms',
            'Permissions',
            [
                $this->drivers->select('perms', 'driver', 'What backend should we use for Horde Permissions?', 'Sql', params: false),
                new PropertyMetadata(
                    name: 'negative_permissions',
                    type: FieldType::SWITCH,
                    description: 'Allow administrators to explicitly deny a permission bit for specific users or groups, on top of the usual grants? When enabled, the permissions dialog lets you say \'grant\', \'no rule\', or \'deny\' for every permission, and a deny at a more specific scope (user beats group beats default) removes bits that a broader rule would have granted. When disabled, the classic grant-only dialog is used and only positive rules are stored.',
                    required: true,
                    default: 'off',
                    options: [
                        'off' => 'Off (grants only, classic dialog)',
                        'on' => 'On (grants and denies, new dialog)',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'off' => [],
                            'on' => [],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function share(): ConfigSection
    {
        return new ConfigSection(
            'share',
            'Shares',
            [
                new PropertyMetadata(
                    name: 'no_sharing',
                    type: FieldType::BOOLEAN,
                    description: 'Prevent users from editing permissions on their shares. This will keep a user from granting other users (or guests) access to their address book, notebook, calendar, etc.',
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'auto_create',
                    type: FieldType::BOOLEAN,
                    description: 'Automatically create personal default shares for any users that don\'t own any shares?',
                    default: true,
                ),
                new PropertyMetadata(
                    name: 'world',
                    type: FieldType::BOOLEAN,
                    description: 'If you enable this option, users will be able to share their resources with all (authenticated and guest) users on the system.',
                    default: true,
                ),
                new PropertyMetadata(
                    name: 'any_group',
                    type: FieldType::BOOLEAN,
                    description: 'If you enable this option, users will be able to share their resources with any group, regardless of whether or not they are a member. If you disable it, users will only be able to share their resources with groups they are members of.',
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'hidden',
                    type: FieldType::BOOLEAN,
                    description: 'If you enable this option, the shares that a user has access to will NOT be displayed automatically, but only if the user subscribed to them.',
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'cache',
                    type: FieldType::BOOLEAN,
                    description: 'Enable share caching?',
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::ENUM,
                    description: 'What backend should we use for Horde Shares?',
                    required: true,
                    default: 'Sqlng',
                    options: [
                        'Sqlng' => 'Next-Generation SQL',
                        'Sql' => 'SQL',
                    ],
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function cache(): ConfigSection
    {
        return new ConfigSection(
            'cache',
            'Caching',
            [
                new PropertyMetadata(
                    name: 'default_lifetime',
                    type: FieldType::INTEGER,
                    description: 'How long, in seconds, should data be cached by default?',
                    required: true,
                    default: 86400,
                ),
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'If you want to enable the Horde Cache, select a driver here. This is used to speed up portions of Horde by storing commonly processed objects.',
                    required: true,
                    default: 'File',
                    options: [
                        'Null' => 'Don\'t cache any data (NOT RECOMMENDED)',
                        'Apc' => 'Use the APC cache (NOT RECOMMENDED)',
                        'File' => 'Store data in filesystem',
                        'Hashtable' => 'Use a Distributed Hash Table server',
                        'Nosql' => 'NoSQL-based cache storage',
                        'Sql' => 'SQL-based cache storage (NOT RECOMMENDED)',
                        'Xcache' => 'Use the xCache cache (NOT RECOMMENDED)',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'Null' => [],
                            'Apc' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'prefix',
                                            type: FieldType::TEXT,
                                            description: 'The prefix to use for cache entries.',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'File' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'dir',
                                            type: FieldType::TEXT,
                                            description: 'The location to store the cached files',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'sub',
                                            type: FieldType::INTEGER,
                                            description: 'If non-zero, the number of subdirectories to create to store the file (see, e.g., http://php.net/manual/en/ref.session.php#ini.session.save-path). When creating the directory tree, the md5sum of the cache id will be used. Thus, each level of the tree will have up to 16 subdirectories named [0-9a-f].',
                                            default: 0,
                                        ),
                                        new PropertyMetadata(
                                            name: 'prefix',
                                            type: FieldType::TEXT,
                                            description: 'The filename prefix to use for the cache files.',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'Hashtable' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'prefix',
                                            type: FieldType::TEXT,
                                            description: 'The prefix to use for cache entries.',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'Nosql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->noSql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                            'Sql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                            extra: [
                                                new PropertyMetadata(
                                                    name: 'table',
                                                    type: FieldType::TEXT,
                                                    description: 'The name of the cache table in the database [horde_cache]',
                                                    nativeBooleans: true,
                                                ),
                                            ],
                                        ),
                                    ],
                                ),
                            ],
                            'Xcache' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'prefix',
                                            type: FieldType::TEXT,
                                            description: 'The prefix to use for cache entries.',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'use_memorycache',
                    type: FieldType::SWITCH,
                    description: 'Use a separate memory cache driver to store data in memory? If data is not found in this driver, we will fall back to accessing the persistent backend. This setting has no effect if already using a memory caching backend.',
                    default: '',
                    options: [
                        '' => 'None',
                        'Apc' => 'APC',
                        'Eaccelerator' => 'eAccelerator',
                        'Hashtable' => 'Hashtable',
                        'Xcache' => 'xCache',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            '' => [],
                            'Apc' => [],
                            'Eaccelerator' => [],
                            'Hashtable' => [],
                            'Xcache' => [],
                        ],
                    ),
                    allowUnset: true,
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function lock(): ConfigSection
    {
        return new ConfigSection(
            'lock',
            'Locking',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'If you want to enable resource locking you must choose a driver here.',
                    required: true,
                    default: 'Sql',
                    options: [
                        'Null' => 'Disable Horde Locks',
                        'Nosql' => 'NoSQL-based locking',
                        'Sql' => 'SQL-based locking',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'Null' => [],
                            'Nosql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->noSql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                            'Sql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                            extra: [
                                                new PropertyMetadata(
                                                    name: 'table',
                                                    type: FieldType::TEXT,
                                                    description: 'The name of the locking table in the database [horde_locks]',
                                                    nativeBooleans: true,
                                                ),
                                            ],
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function token(): ConfigSection
    {
        return new ConfigSection(
            'token',
            'Tokens',
            [
                new PropertyMetadata(
                    name: 'timeout',
                    type: FieldType::INTEGER,
                    description: 'The period (in seconds) after which an id is purged',
                ),
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'If you want to enable Form Tokens, select a driver here. This is used by the Horde::Form:: API and some other parts of Horde to ensure that a form can only be submitted once.',
                    required: true,
                    default: 'Sql',
                    options: [
                        'Null' => 'Disable Form Tokens',
                        'File' => 'Local filesystem token storage',
                        'Nosql' => 'NoSQL-based token storage',
                        'Sql' => 'SQL-based token storage',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'Null' => [],
                            'File' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'token_dir',
                                            type: FieldType::TEXT,
                                            description: 'The directory where to keep token files',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'Nosql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->noSql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                            'Sql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                            extra: [
                                                new PropertyMetadata(
                                                    name: 'table',
                                                    type: FieldType::TEXT,
                                                    description: 'The name of the tokens table in the database [horde_tokens]',
                                                    nativeBooleans: true,
                                                ),
                                            ],
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function history(): ConfigSection
    {
        return new ConfigSection(
            'history',
            'History',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'If you want to enable history tracking, select a driver here. This is required by various subsystems.',
                    required: true,
                    default: 'Sql',
                    options: [
                        'None' => 'Disable history',
                        'Nosql' => 'NoSQL-based history storage',
                        'Sql' => 'SQL-based history storage',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'None' => [],
                            'Nosql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->noSql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                            'Sql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function davstorage(): ConfigSection
    {
        return new ConfigSection(
            'davstorage',
            'DAV',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'If you want to use CalDAV or CardDAV, select a driver here. Please note that History system needs to be enabled too.',
                    required: true,
                    default: 'Sql',
                    options: [
                        'Null' => 'Disable CalDAV/CardDAV support',
                        'Sql' => 'SQL-based metadata storage',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'Null' => [],
                            'Sql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function mailer(): ConfigSection
    {
        return new ConfigSection(
            'mailer',
            'Mailer',
            [
                new PropertyMetadata(
                    name: 'type',
                    type: FieldType::SWITCH,
                    description: 'What method should we use for sending mail?',
                    required: true,
                    default: 'sendmail',
                    options: [
                        'null' => 'Disable mailing',
                        'sendmail' => 'Local sendmail binary',
                        'smtp' => 'SMTP server (HIGHLY RECOMMENDED)',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'null' => [],
                            'sendmail' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'sendmail_path',
                                            type: FieldType::TEXT,
                                            description: 'The location of the sendmail binary on the filesystem [/usr/sbin/sendmail]',
                                            default: '/usr/lib/sendmail',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'sendmail_args',
                                            type: FieldType::TEXT,
                                            description: 'Any extra parameters to pass to the sendmail or sendmail wrapper binary',
                                            default: '-oi',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'sendmail_eol',
                                            type: FieldType::TEXT,
                                            description: 'The end-of-line (EOL) sequence to use when piping the message to the sendmail binary. It is not possible to reliably auto-configure sendmail, so if your messages are being sent incorrectly, you should adjust this value (if blank, the system default is used).',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'smtp' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'host',
                                            type: FieldType::TEXT,
                                            description: 'The server to connect to [localhost]',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'port',
                                            type: FieldType::INTEGER,
                                            description: 'The port to connect to [25]. This is HIGHLY RECOMMENDED to be 587, the mail submission port. (RFC 6409/STD 72; sending mail via port 25 is DEPRECATED.)',
                                        ),
                                        new PropertyMetadata(
                                            name: 'secure',
                                            type: FieldType::ENUM,
                                            description: 'The encryption to use to connect to the SMTP server.',
                                            required: true,
                                            default: 'tls',
                                            options: [
                                                'none' => 'No encryption',
                                                'ssl' => 'Auto-detect SSL version',
                                                'sslv2' => 'Force SSL version 2',
                                                'sslv3' => 'Force SSL version 3',
                                                'tls' => 'TLS',
                                                'tlsv1' => 'TLS direct version 1.x connection to server (Since Horde_Smtp 1.3.0)',
                                                'true' => 'Use TLS, if available (Since Horde_Smtp 1.2.0)',
                                            ],
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'localhost',
                                            type: FieldType::TEXT,
                                            description: 'The local hostname / domain [localhost]',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'auth',
                                            type: FieldType::BOOLEAN,
                                            description: 'Authenticate to SMTP server?',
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
                                                            name: 'username',
                                                            type: FieldType::TEXT,
                                                            description: 'The master username to use for SMTP auth. Will be used if username_auth is false OR for unauthenticated Horde accesses.',
                                                            nativeBooleans: true,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'username_auth',
                                                            type: FieldType::BOOLEAN,
                                                            description: 'If authenticated, use the Horde authentication username?',
                                                            default: true,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'password',
                                                            type: FieldType::PASSWORD,
                                                            description: 'The master password to use for SMTP auth. Will be used if password_auth is false OR for unauthenticated Horde accesses.',
                                                            nativeBooleans: true,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'password_auth',
                                                            type: FieldType::BOOLEAN,
                                                            description: 'If authenticated, use the Horde authentication password?',
                                                            default: true,
                                                        ),
                                                    ],
                                                ],
                                            ),
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'lmtp',
                                            type: FieldType::BOOLEAN,
                                            description: 'Is this an LMTP (Local Mail Transfer Protocol) server?',
                                            default: false,
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function sessionhandler(): ConfigSection
    {
        return new ConfigSection(
            'sessionhandler',
            'Session Handler',
            [
                new PropertyMetadata(
                    name: 'type',
                    type: FieldType::SWITCH,
                    description: 'What sessionhandler driver should we use?',
                    required: true,
                    default: 'Builtin',
                    options: [
                        'Builtin' => 'Use the default PHP session handler (file-based     by default)',
                        'External' => 'Use your own custom session handler',
                        'File' => 'Filesystem storage',
                        'HashTable' => 'Distributed Hash Table',
                        'Nosql' => 'NoSQL Database',
                        'Sql' => 'SQL Database',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'Builtin' => [],
                            'External' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'open',
                                            type: FieldType::TEXT,
                                            description: 'Your open() function',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'close',
                                            type: FieldType::TEXT,
                                            description: 'Your close() function',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'read',
                                            type: FieldType::TEXT,
                                            description: 'Your read() function',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'write',
                                            type: FieldType::TEXT,
                                            description: 'Your write() function',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'destroy',
                                            type: FieldType::TEXT,
                                            description: 'Your destroy() function',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'gc',
                                            type: FieldType::TEXT,
                                            description: 'Your gc() function',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'File' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'path',
                                            type: FieldType::TEXT,
                                            description: 'The path to save the session files in.',
                                            required: true,
                                            default: '/tmp/',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'HashTable' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'track',
                                            type: FieldType::BOOLEAN,
                                            description: 'Keep track of active session information? Tracking requires extra load to maintain.',
                                            default: 'false',
                                            options: [
                                                'false' => 'No',
                                                'true' => 'Yes',
                                            ],
                                            conditionalFields: new ConditionalFields(
                                                cases: [
                                                    'false' => [],
                                                    'true' => [],
                                                ],
                                            ),
                                            allowUnset: true,
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'Nosql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->noSql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                            'Sql' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                            extra: [
                                                new PropertyMetadata(
                                                    name: 'table',
                                                    type: FieldType::TEXT,
                                                    description: 'The name of the preference table in the database [horde_sessionhandler]',
                                                    nativeBooleans: true,
                                                ),
                                            ],
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    aliases: [
                        'builtin' => 'Builtin',
                        'external' => 'External',
                        'file' => 'File',
                        'hashtable' => 'HashTable',
                        'nosql' => 'Nosql',
                        'sql' => 'Sql',
                    ],
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'hashtable',
                    type: FieldType::BOOLEAN,
                    description: 'Use a distributed hash table to cache session information?',
                    required: true,
                    default: false,
                ),
            ],
        );
    }

    public function http(): ConfigSection
    {
        return new ConfigSection(
            'http',
            'HTTP Proxy',
            [
                new PropertyMetadata(
                    name: 'proxy',
                    type: FieldType::OBJECT,
                    objectFields: [
                        new PropertyMetadata(
                            name: 'proxy_host',
                            type: FieldType::TEXT,
                            description: 'Proxy host',
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'proxy_port',
                            type: FieldType::INTEGER,
                            description: 'Proxy port',
                        ),
                        new PropertyMetadata(
                            name: 'proxy_user',
                            type: FieldType::TEXT,
                            description: 'Proxy user if necessary',
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'proxy_pass',
                            type: FieldType::TEXT,
                            description: 'Proxy password',
                            nativeBooleans: true,
                        ),
                    ],
                ),
            ],
        );
    }

    public function spell(): ConfigSection
    {
        return new ConfigSection(
            'spell',
            'Spell Checker',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'Choose a Spell Checking backend',
                    default: '',
                    options: [
                        '' => 'None',
                        'aspell' => 'aspell (command line)',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            '' => [],
                            'aspell' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'path',
                                            type: FieldType::TEXT,
                                            description: 'Enter the location of the aspell binary',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    allowUnset: true,
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function gnupg(): ConfigSection
    {
        return new ConfigSection(
            'gnupg',
            'GnuPG',
            [
                new PropertyMetadata(
                    name: 'path',
                    type: FieldType::TEXT,
                    description: 'If you want users to have the option of using the GNU Privacy Guard program to decrypt/encrypt PGP files, enter the location of the \'gpg\' binary here. If this is empty this feature will be disabled. Additional command line arguments, if needed locally (e.g. extensions), can be added at the end of this entry.',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'keyserver',
                    type: FieldType::MULTI_ENUM,
                    description: 'The address of the public PGP keyserver(s) to use.',
                    default: [
                        'keys.openpgp.org',
                    ],
                    options: [
                        'keys.openpgp.org' => 'keys.openpgp.org',
                        'subkeys.pgp.net' => 'subkeys.pgp.net',
                        'pgp.mit.edu' => 'pgp.mit.edu',
                    ],
                ),
                new PropertyMetadata(
                    name: 'timeout',
                    type: FieldType::INTEGER,
                    description: 'The timeout for connecting to the PGP keyserver. Timeouts are not supported on all systems.',
                    default: 10,
                ),
            ],
        );
    }

    public function openssl(): ConfigSection
    {
        return new ConfigSection(
            'openssl',
            'OpenSSL',
            [
                new PropertyMetadata(
                    name: 'cafile',
                    type: FieldType::TEXT,
                    description: 'The location of the root certificates bundle, e.g. /etc/ssl/certs. See http://www.php.net/manual/en/openssl.cert.verification.php for details.',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'path',
                    type: FieldType::TEXT,
                    description: 'The location of the OpenSSL binary on your system, e.g. /usr/bin/openssl. This program is REQUIRED to import personal S/MIME certificate information, as there is no native PHP function that can read pkcs12 files.',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function image(): ConfigSection
    {
        return new ConfigSection(
            'image',
            'Image Manipulation',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    required: true,
                    default: 'false',
                    options: [
                        'false' => 'None',
                        'Imagick' => 'The PECL Imagick Library (recommended)',
                        'Im' => 'Imagemagick',
                        'Gd' => 'The PHP GD2 extensions (not recommended)',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'false' => [],
                            'Imagick' => [],
                            'Im' => [
                                new PropertyMetadata(
                                    name: 'convert',
                                    type: FieldType::TEXT,
                                    description: 'Path to the \'convert\' binary',
                                    required: true,
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'identify',
                                    type: FieldType::TEXT,
                                    description: 'Path the \'identify\' binary',
                                    required: true,
                                    nativeBooleans: true,
                                ),
                            ],
                            'Gd' => [],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function exif(): ConfigSection
    {
        return new ConfigSection(
            'exif',
            'Image Metadata',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    required: true,
                    default: 'Bundled',
                    options: [
                        'Exiftool' => 'Exiftool (recommended)',
                        'Php' => 'Native PHP functions',
                        'Bundled' => 'Bundled implementation in PHP',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'Exiftool' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'exiftool',
                                            type: FieldType::TEXT,
                                            description: 'Path to the exiftool binary on your system',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'Php' => [],
                            'Bundled' => [],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function mime(): ConfigSection
    {
        return new ConfigSection(
            'mime',
            'MIME Detection',
            [
                new PropertyMetadata(
                    name: 'magic_db',
                    type: FieldType::TEXT,
                    description: 'Location of the MIME magic database. This only needs to be set if PHP cannot auto-determine the value (the output from the test script will clearly indiciate if this is an issue).',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function geoip(): ConfigSection
    {
        return new ConfigSection(
            'geoip',
            'Country Lookup',
            [
                new PropertyMetadata(
                    name: 'datafile',
                    type: FieldType::TEXT,
                    description: 'Horde, by default, can do Hostname -> Country lookup using the top level domain (e.g. \'uk\', \'de\') of the hostname. However, many popular top level domains (e.g. \'com\', \'net\') span more than one country. In these instances, Horde can use the MaxMind GeoIP Hostname to Country lookup to try to determine the correct country. To activate this functionality, the geoip PECL extension must be installed. If that extension doesn\'t exist, Horde can use a PHP only method of querying the database if the GeoIP.dat country database is present on your local system. This file can be downloaded free of charge from http://www.maxmind.com/download/geoip/database/. If this database is present, specify the full path name to the database below. If empty, the GeoIP lookup will not be performed.',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function timezone(): ConfigSection
    {
        return new ConfigSection(
            'timezone',
            'Timezone Lookup',
            [
                new PropertyMetadata(
                    name: 'location',
                    type: FieldType::TEXT,
                    description: 'Horde may lookup timezone information from a global timezone database, also known as Olson database. You can enter any http://, ftp:// or file:// location here.',
                    default: 'ftp://ftp.iana.org/tz/tzdata-latest.tar.gz',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function problems(): ConfigSection
    {
        return new ConfigSection(
            'problems',
            'Problem Reporting',
            [
                new PropertyMetadata(
                    name: 'tickets',
                    type: FieldType::BOOLEAN,
                    description: 'If a ticket system with a tickets/addTicket API method is present, should we create tickets for problem reports instead of emailing them?',
                    required: true,
                    default: 'false',
                    options: [
                        'true' => 'Yes',
                        'false' => 'No',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'true' => [
                                new PropertyMetadata(
                                    name: 'ticket_params',
                                    type: FieldType::PHP_CODE,
                                    description: 'Enter as a PHP array any additional arguments for the created ticket (queue, state, priority, etc). Example for Whups: array(\'queue\' => 2, \'state\' => 1, \'priority\' => 1, \'type\' => 1). You will need to look up the appropriate IDs in Whups\'s database, or whatever is appropriate for the ticket system you are using.',
                                    required: true,
                                    default: 'array()',
                                ),
                            ],
                            'false' => [
                                new PropertyMetadata(
                                    name: 'email',
                                    type: FieldType::TEXT,
                                    description: 'Where should problem report emails be sent?',
                                    required: true,
                                    default: 'webmaster@example.com',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'maildomain',
                                    type: FieldType::TEXT,
                                    description: 'If Horde cannot determine a user\'s email address, this domain will be appended to their username.',
                                    required: true,
                                    default: 'example.com',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'username',
                                    type: FieldType::TEXT,
                                    description: 'If requiring SMTP authentication without a global SMTP user (in section "Mailer" and allowing problem reporting for not authenticated users (in section "Menu Settings"), what username should be use for SMTP authentication?',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'password',
                                    type: FieldType::TEXT,
                                    description: 'The password to use',
                                    nativeBooleans: true,
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'attachments',
                    type: FieldType::BOOLEAN,
                    description: 'Allow users to upload file attachments to the problem report?',
                    default: true,
                ),
            ],
        );
    }

    public function menu(): ConfigSection
    {
        return new ConfigSection(
            'menu',
            'Menu',
            [
                new PropertyMetadata(
                    name: 'links',
                    type: FieldType::OBJECT,
                    objectFields: [
                        new PropertyMetadata(
                            name: 'help',
                            type: FieldType::ENUM,
                            description: 'Should we display help links in the menu?',
                            required: true,
                            default: 'all',
                            options: [
                                'all' => 'All users',
                                'authenticated' => 'Authenticated users',
                                'never' => 'Never',
                            ],
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'prefs',
                            type: FieldType::ENUM,
                            description: 'Should we display preferences links in the menu? You still need to configure a preference backend in the "Preferences" section.',
                            required: true,
                            default: 'authenticated',
                            options: [
                                'all' => 'All users',
                                'authenticated' => 'Authenticated users',
                                'never' => 'Never',
                            ],
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'problem',
                            type: FieldType::ENUM,
                            description: 'Should we display problem reporting links in the menu?',
                            required: true,
                            default: 'all',
                            options: [
                                'all' => 'All users',
                                'authenticated' => 'Authenticated users',
                                'never' => 'Never',
                            ],
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'login',
                            type: FieldType::ENUM,
                            description: 'Should we display a login link in the menu when not logged in?',
                            required: true,
                            default: 'all',
                            options: [
                                'all' => 'All users',
                                'never' => 'Never',
                            ],
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'logout',
                            type: FieldType::ENUM,
                            description: 'Should we display a logout link in the menu when logged in?',
                            required: true,
                            default: 'authenticated',
                            options: [
                                'authenticated' => 'Authenticated users',
                                'never' => 'Never',
                            ],
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'login',
                            type: FieldType::ENUM,
                            description: 'Should we display a login link in the menu when not logged in?',
                            required: true,
                            default: 'all',
                            options: [
                                'all' => 'All users',
                                'never' => 'Never',
                            ],
                            nativeBooleans: true,
                        ),
                        new PropertyMetadata(
                            name: 'logout',
                            type: FieldType::ENUM,
                            description: 'Should we display a logout link in the menu when logged in?',
                            required: true,
                            default: 'authenticated',
                            options: [
                                'authenticated' => 'Authenticated users',
                                'never' => 'Never',
                            ],
                            nativeBooleans: true,
                        ),
                    ],
                ),
                new PropertyMetadata(
                    name: 'problem_button',
                    type: FieldType::BOOLEAN,
                    description: 'Should we also display a floating "Report a problem" button on every page? It is shown only to the users allowed to see the problem reporting link above.',
                    default: false,
                ),
            ],
        );
    }

    public function portal(): ConfigSection
    {
        return new ConfigSection(
            'portal',
            'Portal Blocks',
            [
                new PropertyMetadata(
                    name: 'fixed_blocks',
                    type: FieldType::MULTI_ENUM,
                    description: 'Which blocks should always be displayed in the portal?',
                    default: [],
                    optionsSource: 'configspecial:horde:blocks',
                ),
            ],
        );
    }

    public function fortune(): ConfigSection
    {
        return new ConfigSection(
            'fortune',
            'Portal Blocks',
            [
                new PropertyMetadata(
                    name: 'exec_path',
                    type: FieldType::TEXT,
                    description: 'Path to fortune executable, e.g. /usr/games/fortune',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function accounts(): ConfigSection
    {
        return new ConfigSection(
            'accounts',
            'Portal Blocks',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'What driver should we use?',
                    required: true,
                    default: 'null',
                    options: [
                        'null' => 'None',
                        'localhost' => 'Localhost',
                        'finger' => 'Finger',
                        'ldap' => 'LDAP',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'null' => [],
                            'localhost' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'quota_path',
                                            type: FieldType::TEXT,
                                            description: 'Path to the quota program',
                                            required: true,
                                            default: '/usr/bin/quota',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'grep_path',
                                            type: FieldType::TEXT,
                                            description: 'Path to the grep program',
                                            required: true,
                                            default: '/bin/grep',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'translateMountPoint',
                                            type: FieldType::BOOLEAN,
                                            description: 'Should we translate home directories to mount point device names?',
                                            required: true,
                                            default: false,
                                        ),
                                        new PropertyMetadata(
                                            name: 'translationTable',
                                            type: FieldType::TEXT,
                                            description: 'File to translate directory names to mount point device names?',
                                            required: true,
                                            default: '/etc/mtab',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'finger' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'finger_path',
                                            type: FieldType::TEXT,
                                            description: 'Path to the finger program',
                                            required: true,
                                            default: '/usr/bin/finger',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'host',
                                            type: FieldType::TEXT,
                                            description: 'Host to request finger information from',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'ldap' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->ldap(
                                            'driverconfig',
                                            extra: [
                                                new PropertyMetadata(
                                                    name: 'attr',
                                                    type: FieldType::TEXT,
                                                    description: 'LDAP attribute to search on',
                                                    required: true,
                                                    default: 'uid',
                                                    nativeBooleans: true,
                                                ),
                                                new PropertyMetadata(
                                                    name: 'strip',
                                                    type: FieldType::BOOLEAN,
                                                    description: 'Strip domain from user name?',
                                                    required: true,
                                                    default: false,
                                                ),
                                            ],
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function user(): ConfigSection
    {
        return new ConfigSection(
            'user',
            'User Capabilities and Constraints',
            [
                new PropertyMetadata(
                    name: 'verify_from_addr',
                    type: FieldType::BOOLEAN,
                    description: 'If users are adding new From: addresses to their identities, should we send them a confirmation message to verify that the email address is really theirs?',
                    required: true,
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'select_view',
                    type: FieldType::BOOLEAN,
                    description: 'Allow user to select the application view mode on login?',
                    required: true,
                    default: 'true',
                    options: [
                        'true' => 'Yes',
                        'false' => 'No',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'true' => [
                                new PropertyMetadata(
                                    name: 'select_basic_view',
                                    type: FieldType::BOOLEAN,
                                    description: 'Allow users to select Basic view mode? Basic view is a form-based interface with no JavaScript, useful for accessibility and low-bandwidth connections.',
                                    required: true,
                                    default: false,
                                ),
                                new PropertyMetadata(
                                    name: 'select_minimal_view',
                                    type: FieldType::BOOLEAN,
                                    description: 'Allow users to select Minimal view mode? Minimal view is a legacy CSS-only mobile interface, largely superseded by the Smartmobile mode.',
                                    required: true,
                                    default: false,
                                ),
                            ],
                            'false' => [
                                new PropertyMetadata(
                                    name: 'force_view',
                                    type: FieldType::ENUM,
                                    description: 'Force an application view to be used for all users?',
                                    required: true,
                                    default: '',
                                    options: [
                                        '' => 'None (use user\'s browser and application        preferences)',
                                        'basic' => 'Basic',
                                        'dynamic' => 'Dynamic',
                                        'mobile' => 'Mobile',
                                        'smartmobile' => 'Smartphone',
                                    ],
                                    nativeBooleans: true,
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function api(): ConfigSection
    {
        return new ConfigSection(
            'api',
            'API Keys',
            [
                new PropertyMetadata(
                    name: 'googlemaps',
                    type: FieldType::PASSWORD,
                    description: 'Google Maps API Key',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'googlesafebrowsing',
                    type: FieldType::PASSWORD,
                    description: 'Google Safe Browsing API Key',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'googlesearch',
                    type: FieldType::PASSWORD,
                    description: 'Google AJAX Search API Key',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'bing',
                    type: FieldType::PASSWORD,
                    description: 'Bing Maps API Key',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'geonames',
                    type: FieldType::PASSWORD,
                    description: 'Geonames.org API Key',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function facebook(): ConfigSection
    {
        return new ConfigSection(
            'facebook',
            'API Keys',
            [
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    required: true,
                    default: 'false',
                    options: [
                        'false' => 'Disabled',
                        'true' => 'Enabled',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'false' => [],
                            'true' => [
                                new PropertyMetadata(
                                    name: 'id',
                                    type: FieldType::TEXT,
                                    description: 'Application API ID',
                                    required: true,
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'secret',
                                    type: FieldType::TEXT,
                                    description: 'Application Secret',
                                    required: true,
                                    nativeBooleans: true,
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function twitter(): ConfigSection
    {
        return new ConfigSection(
            'twitter',
            'API Keys',
            [
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    required: true,
                    default: 'false',
                    options: [
                        'false' => 'Disabled',
                        'true' => 'Enabled',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'false' => [],
                            'true' => [
                                new PropertyMetadata(
                                    name: 'key',
                                    type: FieldType::TEXT,
                                    description: 'OAuth Consumer Key:',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'secret',
                                    type: FieldType::TEXT,
                                    description: 'OAuth Consumer Secret:',
                                    nativeBooleans: true,
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function weather(): ConfigSection
    {
        return new ConfigSection(
            'weather',
            'API Keys',
            [
                new PropertyMetadata(
                    name: 'provider',
                    type: FieldType::SWITCH,
                    required: true,
                    default: 'false',
                    options: [
                        'false' => 'None',
                        'Owm' => 'Open Weather Map. Free, requires registration.',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'false' => [],
                            'Owm' => [
                                new PropertyMetadata(
                                    name: 'params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'key',
                                            type: FieldType::TEXT,
                                            description: 'API Key. For information on registration see https://openweathermap.org/api',
                                            required: true,
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'lifetime',
                                            type: FieldType::INTEGER,
                                            description: 'Lifetime of the cached weather information, in seconds.',
                                            required: true,
                                            default: 21600,
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function maps(): ConfigSection
    {
        return new ConfigSection(
            'maps',
            'Maps',
            [
                new PropertyMetadata(
                    name: 'driver',
                    type: FieldType::SWITCH,
                    description: 'Which driver should we use for inline maps?',
                    required: true,
                    default: 'false',
                    options: [
                        'false' => 'No inline map support',
                        'Horde' => 'Horde driver (support for various map providers)',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'false' => [],
                            'Horde' => [
                                new PropertyMetadata(
                                    name: 'providers',
                                    type: FieldType::MULTI_ENUM,
                                    description: 'Which layers should we add to the map?',
                                    required: true,
                                    default: [],
                                    optionsSource: 'configspecial:horde:mapsources',
                                ),
                                new PropertyMetadata(
                                    name: 'geocoder',
                                    type: FieldType::ENUM,
                                    description: 'Which Geocoder service should we use?',
                                    required: true,
                                    default: 'false',
                                    optionsSource: 'configspecial:horde:geocoders',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'geodriver',
                                    type: FieldType::ENUM,
                                    description: 'Which driver should we use for storing geolocation information?',
                                    required: true,
                                    default: 'false',
                                    options: [
                                        'false' => 'None',
                                        'Mysql' => 'MySQL spatial extensions',
                                        'Sql' => 'General SQL (no spatial index support)',
                                    ],
                                    nativeBooleans: true,
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function imap(): ConfigSection
    {
        return new ConfigSection(
            'imap',
            'IMAP Server',
            [
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    description: 'Use an IMAP server?',
                    required: true,
                    default: false,
                    options: [
                        'false' => 'Disabled',
                        'true' => 'Enabled',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'false' => [],
                            'true' => [
                                new PropertyMetadata(
                                    name: 'server',
                                    type: FieldType::TEXT,
                                    description: 'Server address',
                                    required: true,
                                    default: 'localhost',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'port',
                                    type: FieldType::INTEGER,
                                    description: 'Server port',
                                    required: true,
                                    default: 143,
                                ),
                                new PropertyMetadata(
                                    name: 'secure',
                                    type: FieldType::ENUM,
                                    description: 'The encryption to use to connect to the IMAP server.',
                                    required: true,
                                    default: 'tls',
                                    options: [
                                        'none' => 'none',
                                        'tls' => 'tls',
                                        'ssl' => 'ssl',
                                    ],
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'debug',
                                    type: FieldType::TEXT,
                                    description: 'A path to a IMAP protocol debug file. Leave empty for no protocol level debug logging.',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'maildomain',
                                    type: FieldType::TEXT,
                                    description: 'Default maildomain',
                                    required: true,
                                    default: 'example.com',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'cache_folders',
                                    type: FieldType::BOOLEAN,
                                    description: 'Cache IMAP folders?',
                                    required: true,
                                    default: true,
                                ),
                                new PropertyMetadata(
                                    name: 'cache',
                                    type: FieldType::ENUM,
                                    description: 'The caching backend for the IMAP cache.',
                                    required: true,
                                    default: 'Mock',
                                    options: [
                                        'Mock' => 'None',
                                        'Horde' => 'Horde_Cache (Requires a properly configured Horde_Cache backend.',
                                    ],
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'strategy',
                                    type: FieldType::ENUM,
                                    description: 'The synchronization strategy to use. This determines how often the local cache is synchronized against the IMAP server. If you have a CONDSTORE and QRESYNC capable IMAP server you should choose \'Synchronization Token\'.',
                                    required: true,
                                    default: 'Token',
                                    options: [
                                        'Token' => 'Synchronization Token',
                                        'OncePerSession' => 'Once Per Session',
                                        'TimeBased' => 'Time-based',
                                    ],
                                    nativeBooleans: true,
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function hashtable(): ConfigSection
    {
        return new ConfigSection(
            'hashtable',
            'Distributed Hash Table',
            [
                $this->drivers->select('hashtable', 'driver', 'What backend should we use for the distributed hash table?', 'none'),
            ],
        );
    }

    public function activesync(): ConfigSection
    {
        return new ConfigSection(
            'activesync',
            'ActiveSync',
            [
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    description: 'Enable ActiveSync server?',
                    required: true,
                    default: false,
                    options: [
                        'false' => 'Disabled',
                        'true' => 'Enabled',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'false' => [],
                            'true' => [
                                new PropertyMetadata(
                                    name: 'storage',
                                    type: FieldType::SWITCH,
                                    required: true,
                                    default: 'Sql',
                                    options: [
                                        'Nosql' => 'NoSQL Database',
                                        'Sql' => 'SQL Database',
                                    ],
                                    conditionalFields: new ConditionalFields(
                                        cases: [
                                            'Nosql' => [
                                                new PropertyMetadata(
                                                    name: 'params',
                                                    type: FieldType::OBJECT,
                                                    objectFields: [
                                                        $this->drivers->noSql(
                                                            'driverconfig',
                                                        ),
                                                    ],
                                                ),
                                            ],
                                            'Sql' => [
                                                new PropertyMetadata(
                                                    name: 'params',
                                                    type: FieldType::OBJECT,
                                                    objectFields: [
                                                        $this->drivers->sql(
                                                            'driverconfig',
                                                        ),
                                                    ],
                                                ),
                                            ],
                                        ],
                                    ),
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'emailsync',
                                    type: FieldType::BOOLEAN,
                                    description: 'Enable Email support?',
                                    required: true,
                                    default: true,
                                    options: [
                                        'false' => 'Disabled',
                                        'true' => 'Enabled',
                                    ],
                                    conditionalFields: new ConditionalFields(
                                        cases: [
                                            'false' => [],
                                            'true' => [
                                                new PropertyMetadata(
                                                    name: 'no_maillogsync',
                                                    type: FieldType::BOOLEAN,
                                                    description: 'Disable synchronization of Reply/Forward state? Normally Horde will attempt to keep ActiveSync clients updated with the Reply/Forward state and details provided by a maillog if one is available. Not all clients will display this information, and for accounts with a large number of folders containing a large number of messages this may be expensive. If you are noticing performance issues, especially with Outlook 2013 try disabling the maillog.',
                                                    required: true,
                                                    default: false,
                                                ),
                                            ],
                                        ],
                                    ),
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'version',
                                    type: FieldType::ENUM,
                                    description: 'What is the highest version of EAS that Horde should support? All versions are backwards compatible so selecting a higher version also includes support for the lower versions as well. 16.1 is feature complete but added late befor release, thus classified as experimental.',
                                    required: true,
                                    default: '16.0',
                                    options: [
                                        '2.5' => 'Exchange 2003 (EAS 2.5)',
                                        12 => 'Exchange 2007 (EAS 12.0)',
                                        '12.1' => 'Exchange 2007sp1 (EAS 12.1)',
                                        14 => 'Exchange 2010sp1 (EAS 14.0)',
                                        '14.1' => 'Exchange 2010sp2 (EAS 14.1)',
                                        '16.0' => 'Exchange 2013 (EAS 16.0)',
                                        '16.1' => 'Exchange Online / EAS 16.1 Experimental',
                                    ],
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'auth',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'type',
                                            type: FieldType::SWITCH,
                                            description: 'Select the authentication methods that should be supported.',
                                            required: true,
                                            default: 'basic',
                                            options: [
                                                'basic' => 'HTTP Basic',
                                                'cert' => 'Client Certificates',
                                                'basic_cert' => 'HTTP Basic with Client Certificates',
                                            ],
                                            conditionalFields: new ConditionalFields(
                                                cases: [
                                                    'basic' => [],
                                                    'cert' => [
                                                        new PropertyMetadata(
                                                            name: 'params',
                                                            type: FieldType::OBJECT,
                                                            objectFields: [
                                                                new PropertyMetadata(
                                                                    name: 'username_field',
                                                                    type: FieldType::TEXT,
                                                                    description: 'The X509 field containing the username',
                                                                    required: true,
                                                                    default: 'SSL_CLIENT_S_DN_CN',
                                                                    nativeBooleans: true,
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'password_source',
                                                                    type: FieldType::SWITCH,
                                                                    description: 'Where should Horde attempt to find user passwords?',
                                                                    required: true,
                                                                    default: 'none',
                                                                    options: [
                                                                        'none' => 'Either no passwords are needed, or the                postauthenticate hook will provide them.',
                                                                        'unified' => 'A single password will be used for all                users. ONLY USE THIS IF YOU KNOW WHAT YOU ARE DOING! YOUR SYSTEM MUST                BE PROPERLY SECURED!',
                                                                    ],
                                                                    conditionalFields: new ConditionalFields(
                                                                        cases: [
                                                                            'none' => [],
                                                                            'unified' => [
                                                                                new PropertyMetadata(
                                                                                    name: 'password',
                                                                                    type: FieldType::TEXT,
                                                                                    description: 'The password to use.',
                                                                                    required: true,
                                                                                    nativeBooleans: true,
                                                                                ),
                                                                            ],
                                                                        ],
                                                                    ),
                                                                    nativeBooleans: true,
                                                                ),
                                                            ],
                                                        ),
                                                    ],
                                                    'basic_cert' => [
                                                        new PropertyMetadata(
                                                            name: 'params',
                                                            type: FieldType::OBJECT,
                                                            objectFields: [
                                                                new PropertyMetadata(
                                                                    name: 'username_field',
                                                                    type: FieldType::TEXT,
                                                                    description: 'The X509 field containing the username',
                                                                    required: true,
                                                                    default: 'SSL_CLIENT_S_DN_CN',
                                                                    nativeBooleans: true,
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'password_source',
                                                                    type: FieldType::SWITCH,
                                                                    description: 'Where should Horde attempt to find user passwords?',
                                                                    required: true,
                                                                    default: 'none',
                                                                    options: [
                                                                        'none' => 'Either no passwords are needed, or the                postauthenticate hook will provide them.',
                                                                        'unified' => 'A single password will be used for all                users. ONLY USE THIS IF YOU KNOW WHAT YOU ARE DOING! YOUR SYSTEM MUST                BE PROPERLY SECURED!',
                                                                    ],
                                                                    conditionalFields: new ConditionalFields(
                                                                        cases: [
                                                                            'none' => [],
                                                                            'unified' => [
                                                                                new PropertyMetadata(
                                                                                    name: 'password',
                                                                                    type: FieldType::TEXT,
                                                                                    description: 'The password to use.',
                                                                                    required: true,
                                                                                    nativeBooleans: true,
                                                                                ),
                                                                            ],
                                                                        ],
                                                                    ),
                                                                    nativeBooleans: true,
                                                                ),
                                                            ],
                                                        ),
                                                    ],
                                                ],
                                            ),
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                                new PropertyMetadata(
                                    name: 'autodiscovery',
                                    type: FieldType::ENUM,
                                    description: 'Some devices attempt to use an Autodiscovery service to configure the device\'s account using only the user\'s email address and password. For this to work you must create an alias on your webserver to point /autodiscover/autodiscover.xml to /horde/rpc.php. Also, Horde must be able to determine the user\'s username given the email address. Set the method you want Horde to use to attempt to determine this below. If this fails, the device will fall back to requiring manual account configuration. See http://wiki.horde.org/ActiveSync for more information',
                                    required: true,
                                    default: 'full',
                                    options: [
                                        'full' => 'Use the full email address as the username',
                                        'user' => 'Use only the username - everything after and including the        first @ will be stripped.',
                                        'hook' => 'Use a custom hook. You must create this hook in the        hooks.php file.',
                                    ],
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'outlookdiscovery',
                                    type: FieldType::BOOLEAN,
                                    description: 'Horde can answer Autodiscover requests from Microsoft Outlook clients to send configuration information for things like IMAP/POP3/SMTP servers. Should this be enabled? NOTE: This does not enable syncing between Horde and Microsoft Outlook!',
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
                                                    name: 'hosts',
                                                    type: FieldType::OBJECT,
                                                    objectFields: [
                                                        new PropertyMetadata(
                                                            name: 'imap',
                                                            type: FieldType::OBJECT,
                                                            objectFields: [
                                                                new PropertyMetadata(
                                                                    name: 'host',
                                                                    type: FieldType::TEXT,
                                                                    description: 'IMAP host',
                                                                    nativeBooleans: true,
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'port',
                                                                    type: FieldType::INTEGER,
                                                                    description: 'IMAP port',
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'encryption',
                                                                    type: FieldType::ENUM,
                                                                    description: 'Encryption level',
                                                                    required: true,
                                                                    default: 'None',
                                                                    options: [
                                                                        'None' => 'None',
                                                                        'SSL' => 'SSL',
                                                                        'TLS' => 'TLS',
                                                                    ],
                                                                    nativeBooleans: true,
                                                                ),
                                                            ],
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'pop',
                                                            type: FieldType::OBJECT,
                                                            objectFields: [
                                                                new PropertyMetadata(
                                                                    name: 'host',
                                                                    type: FieldType::TEXT,
                                                                    description: 'POP3 host',
                                                                    nativeBooleans: true,
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'port',
                                                                    type: FieldType::INTEGER,
                                                                    description: 'POP3 port',
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'encryption',
                                                                    type: FieldType::ENUM,
                                                                    description: 'Encryption level',
                                                                    required: true,
                                                                    default: 'None',
                                                                    options: [
                                                                        'None' => 'None',
                                                                        'SSL' => 'SSL',
                                                                        'TLS' => 'TLS',
                                                                    ],
                                                                    nativeBooleans: true,
                                                                ),
                                                            ],
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'smtp',
                                                            type: FieldType::OBJECT,
                                                            objectFields: [
                                                                new PropertyMetadata(
                                                                    name: 'host',
                                                                    type: FieldType::TEXT,
                                                                    description: 'SMTP host',
                                                                    required: true,
                                                                    nativeBooleans: true,
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'port',
                                                                    type: FieldType::INTEGER,
                                                                    description: 'SMTP port',
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'popauth',
                                                                    type: FieldType::BOOLEAN,
                                                                    description: 'Require Pop Auth?',
                                                                    default: false,
                                                                ),
                                                                new PropertyMetadata(
                                                                    name: 'encryption',
                                                                    type: FieldType::ENUM,
                                                                    description: 'Encryption level',
                                                                    required: true,
                                                                    default: 'None',
                                                                    options: [
                                                                        'None' => 'None',
                                                                        'SSL' => 'SSL',
                                                                        'TLS' => 'TLS',
                                                                    ],
                                                                    nativeBooleans: true,
                                                                ),
                                                            ],
                                                        ),
                                                    ],
                                                ),
                                            ],
                                        ],
                                    ),
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'logging',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'type',
                                            type: FieldType::SWITCH,
                                            description: 'For debugging, it may be useful have a log of the Wbxml stream along with some other activesync-related data. If you want to do this, set this to either Per Device or Single File and enter the appropriate path. If detailed debug logging is not needed, set this to None.',
                                            required: true,
                                            default: 'false',
                                            options: [
                                                'false' => 'None',
                                                'perdevice' => 'Per Device',
                                                'onefile' => 'Single file',
                                                'perrequest' => 'Per Request: Recommended only for           ocassional debugging use as this will generate many log files.',
                                            ],
                                            conditionalFields: new ConditionalFields(
                                                cases: [
                                                    'false' => [],
                                                    'perdevice' => [
                                                        new PropertyMetadata(
                                                            name: 'path',
                                                            type: FieldType::TEXT,
                                                            description: 'Path to custom log directory.',
                                                            required: true,
                                                            nativeBooleans: true,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'level',
                                                            type: FieldType::ENUM,
                                                            description: 'Should Horde include all the raw data in the Wbxml log stream? If set to Detailed, the entire raw content is logged. If set to Protocol, all protocol level detail is included, but any Wbxml tag content over 50 bytes is logged only as the size of the data.',
                                                            default: '2',
                                                            options: [
                                                                2 => 'Protocol',
                                                                1 => 'Detailed',
                                                            ],
                                                            nativeBooleans: true,
                                                        ),
                                                    ],
                                                    'onefile' => [
                                                        new PropertyMetadata(
                                                            name: 'path',
                                                            type: FieldType::TEXT,
                                                            description: 'Log file name.',
                                                            required: true,
                                                            nativeBooleans: true,
                                                        ),
                                                    ],
                                                    'perrequest' => [
                                                        new PropertyMetadata(
                                                            name: 'path',
                                                            type: FieldType::TEXT,
                                                            description: 'Path to custom log directory.',
                                                            required: true,
                                                            nativeBooleans: true,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'level',
                                                            type: FieldType::ENUM,
                                                            description: 'Should Horde include all the raw data in the Wbxml log stream? If set to Detailed, the entire raw content is logged. If set to Protocol, all protocol level detail is included, but any Wbxml tag content over 50 bytes is logged only as the size of the data.',
                                                            default: '1',
                                                            options: [
                                                                2 => 'Protocol',
                                                                1 => 'Detailed',
                                                            ],
                                                            nativeBooleans: true,
                                                        ),
                                                    ],
                                                ],
                                            ),
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                                new PropertyMetadata(
                                    name: 'ping',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'deviceping',
                                            type: FieldType::BOOLEAN,
                                            description: 'Allow devices to manage the heartbeat or force Horde to use a specific heartbeat for every device?',
                                            required: true,
                                            default: 'true',
                                            options: [
                                                'true' => 'Device managed heartbeat',
                                                'false' => 'Forced heartbeat',
                                            ],
                                            conditionalFields: new ConditionalFields(
                                                cases: [
                                                    'true' => [
                                                        new PropertyMetadata(
                                                            name: 'heartbeatmin',
                                                            type: FieldType::INTEGER,
                                                            description: 'The minimum number of seconds to wait before sending results. This value must be greater than zero.',
                                                            required: true,
                                                            default: 60,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'heartbeatmax',
                                                            type: FieldType::INTEGER,
                                                            description: 'The maximum number of seconds to wait before sending results. Note this value must not be greater than 3540 (59 minutes).',
                                                            required: true,
                                                            default: 2700,
                                                        ),
                                                        new PropertyMetadata(
                                                            name: 'heartbeatdefault',
                                                            type: FieldType::INTEGER,
                                                            description: 'If the client does not request a heartbeat interval, this interval will be used by default.',
                                                            required: true,
                                                            default: 480,
                                                        ),
                                                    ],
                                                    'false' => [
                                                        new PropertyMetadata(
                                                            name: 'forcedheartbeat',
                                                            type: FieldType::INTEGER,
                                                            description: 'The number of seconds to force the server to wait before sending PING results.',
                                                            required: true,
                                                            default: 60,
                                                        ),
                                                    ],
                                                ],
                                            ),
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'waitinterval',
                                            type: FieldType::INTEGER,
                                            description: 'How many seconds should elapse between checks for changes? Increasing this value will cause the server to wait longer between checks for changes during the heartbeat, essentially reducing the number of checks done during each heartbeat. Lowering this value will increase the number of checks that are done during each heartbeat.',
                                            required: true,
                                            default: 15,
                                        ),
                                        new PropertyMetadata(
                                            name: 'maximumwindowsize',
                                            type: FieldType::INTEGER,
                                            description: 'The Maximum Collection Window Size to use, overriding the client sent value. Set to 0 to use the client value.',
                                            required: true,
                                            default: 0,
                                        ),
                                        new PropertyMetadata(
                                            name: 'maximumrequestwindowsize',
                                            type: FieldType::INTEGER,
                                            description: 'The Maximum Request Window Size to use, overriding the client sent value. Set to 0 to use the client value.',
                                            required: true,
                                            default: 0,
                                        ),
                                    ],
                                ),
                                new PropertyMetadata(
                                    name: 'sync',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'streaming',
                                            type: FieldType::BOOLEAN,
                                            description: 'Stream Sync responses incrementally instead of buffering the full response. Recommended for deployments with Android Gmail/Nine clients.',
                                            required: true,
                                            default: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'maxmessagesperresponse',
                                            type: FieldType::INTEGER,
                                            description: 'Maximum number of exported changes per Sync response when streaming; more changes are announced via MOREAVAILABLE and delivered in follow-up requests. Only used when streaming is enabled. 0 disables the cap and honors only the client window size.',
                                            required: true,
                                            default: 10,
                                        ),
                                        new PropertyMetadata(
                                            name: 'maxmessagetime',
                                            type: FieldType::INTEGER,
                                            description: 'Soft cap in seconds for assembling a single message when streaming; if one message takes longer, the batch is stopped after it and remaining changes are delivered in follow-up requests. Only used when streaming is enabled. 0 disables the cap.',
                                            required: true,
                                            default: 0,
                                        ),
                                        new PropertyMetadata(
                                            name: 'maxrequestduration',
                                            type: FieldType::INTEGER,
                                            description: 'Whole-request wall-clock cap in seconds (including processing of client-sent changes) when streaming; the export loop stops once exceeded and remaining changes are delivered in follow-up requests. Only used when streaming is enabled. 0 disables the cap.',
                                            required: true,
                                            default: 0,
                                        ),
                                        new PropertyMetadata(
                                            name: 'maxresponsetime',
                                            type: FieldType::INTEGER,
                                            description: 'Legacy time budget: maximum seconds per Sync response before emitting MOREAVAILABLE and continuing in the next request. Only used when streaming is disabled. 0 disables the time budget.',
                                            required: true,
                                            default: 25,
                                        ),
                                        new PropertyMetadata(
                                            name: 'maxsearchtime',
                                            type: FieldType::INTEGER,
                                            description: 'Wall-clock cap in seconds for mailbox Search IMAP work. Used only for clients that need a complete Search document quickly (Gmail Android). When exceeded, Horde stops scanning further folders and returns the hits found so far as a complete Search response. 0 disables the cap.',
                                            required: true,
                                            default: 20,
                                        ),
                                        new PropertyMetadata(
                                            name: 'forcetruncationsize',
                                            type: FieldType::INTEGER,
                                            description: 'Forced BodyPreference TruncationSize in bytes for Sync (0 = honor client; overrides client preference in both directions).',
                                            required: true,
                                            default: 0,
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function oauthServer(): ConfigSection
    {
        return new ConfigSection(
            'oauth_server',
            'OAuth2 / OIDC Server',
            [
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    description: 'Enable the OAuth2 / OIDC server endpoints? When enabled, Horde serves /oauth2/* and /.well-known/* routes for token issuance, introspection, discovery, and JWKS.',
                    required: true,
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'private_key_file',
                    type: FieldType::TEXT,
                    description: 'Path to RSA private key (PEM format) used for signing OAuth2 access tokens and OIDC ID tokens (RS256). If the file does not exist, Horde generates a 2048-bit RSA keypair automatically on first use via php-openssl. The file is created with mode 0600. You can also generate one manually: openssl genrsa -out ${HORDE_CONFIG_BASE}/horde/oauth2.pem 2048 chmod 600 ${HORDE_CONFIG_BASE}/horde/oauth2.pem The public key is derived automatically from this file and exposed via the /.well-known/jwks.json endpoint so relying parties can verify tokens. NOTE: This is NOT the same as the JWT session secret (auth.jwt.secret_file). Session tokens use HS256 (symmetric HMAC); OAuth2 tokens use RS256 (asymmetric RSA). They are cryptographically incompatible and must be separate files. Example: /var/horde/secrets/oauth2.pem',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'key_id',
                    type: FieldType::TEXT,
                    description: 'Key ID (kid) published in the JWKS endpoint. Change this when you rotate the signing key so relying parties can distinguish old from new keys during the rotation window.',
                    default: 'horde-1',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'issuer',
                    type: FieldType::TEXT,
                    description: 'OAuth2/OIDC issuer identifier. Must be an absolute URL. Used in token claims and the discovery document. Leave empty to auto-detect from the Horde base URL.',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'access_token_ttl',
                    type: FieldType::INTEGER,
                    description: 'Access token lifetime in seconds. Recommended: 3600 (1 hour). Shorter values are more secure but cause more token refresh traffic.',
                    required: true,
                    default: 3600,
                ),
                new PropertyMetadata(
                    name: 'refresh_token_ttl',
                    type: FieldType::INTEGER,
                    description: 'Refresh token lifetime in seconds. Recommended: 2592000 (30 days). Set to 0 to disable refresh tokens entirely.',
                    required: true,
                    default: 2592000,
                ),
            ],
        );
    }

    public function oauthLogin(): ConfigSection
    {
        return new ConfigSection(
            'oauth_login',
            'OAuth/OIDC Login',
            [
                new PropertyMetadata(
                    name: 'enabled',
                    type: FieldType::BOOLEAN,
                    description: 'Show OAuth/OIDC login buttons on the login page? When enabled, each configured and enabled provider with a Client ID appears as a button below the username/password form.',
                    required: true,
                    default: false,
                ),
                new PropertyMetadata(
                    name: 'show_connected_accounts',
                    type: FieldType::BOOLEAN,
                    description: 'Show the Connected Accounts link in the user settings menu? Disable this to hide the Connected Accounts feature',
                    required: true,
                    default: true,
                ),
                new PropertyMetadata(
                    name: 'flow_store_driver',
                    type: FieldType::SWITCH,
                    description: 'Where to store in-progress OAuth flows (state + PKCE verifier)?',
                    required: true,
                    default: 'File',
                    options: [
                        'File' => 'Filesystem (one file per flow, single-server)',
                        'Sql' => 'SQL Database (shared across workers/servers)',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'File' => [
                                new PropertyMetadata(
                                    name: 'flow_store_params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        new PropertyMetadata(
                                            name: 'directory',
                                            type: FieldType::TEXT,
                                            description: 'Directory for flow files. Leave empty to use Horde\'s configured temp directory.',
                                            nativeBooleans: true,
                                        ),
                                        new PropertyMetadata(
                                            name: 'prefix',
                                            type: FieldType::TEXT,
                                            description: 'Filename prefix (default: horde_oauth_)',
                                            nativeBooleans: true,
                                        ),
                                    ],
                                ),
                            ],
                            'Sql' => [
                                new PropertyMetadata(
                                    name: 'flow_store_params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function passwordCredentials(): ConfigSection
    {
        return new ConfigSection(
            'password_credentials',
            'Password Credentials',
            [
                new PropertyMetadata(
                    name: 'storage_driver',
                    type: FieldType::SWITCH,
                    description: 'Where to store password credentials?',
                    required: true,
                    default: 'sql',
                    options: [
                        'null' => 'Disabled (no password credential storage)',
                        'sql' => 'SQL Database encrypted with libsodium',
                    ],
                    conditionalFields: new ConditionalFields(
                        cases: [
                            'null' => [
                                new PropertyMetadata(
                                    name: 'storage_factory',
                                    type: FieldType::TEXT,
                                    description: 'Credential store factory class. Leave empty to keep password credential storage disabled.',
                                    required: true,
                                    nativeBooleans: true,
                                ),
                            ],
                            'sql' => [
                                new PropertyMetadata(
                                    name: 'storage_factory',
                                    type: FieldType::TEXT,
                                    description: 'Credential store factory class. Use Horde\\Horde\\Factory\\CredentialStoreFactory unless you want to provide your own implementation.',
                                    required: true,
                                    default: 'Horde\\Horde\\Factory\\CredentialStoreFactory',
                                    nativeBooleans: true,
                                ),
                                new PropertyMetadata(
                                    name: 'storage_params',
                                    type: FieldType::OBJECT,
                                    objectFields: [
                                        $this->drivers->sql(
                                            'driverconfig',
                                        ),
                                    ],
                                ),
                            ],
                        ],
                    ),
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'authorization_factory',
                    type: FieldType::TEXT,
                    description: 'Password credential authorization service factory. Use Horde\\Horde\\Factory\\PasswordServiceAuthorizationServiceFactory to enable Base password credential handling.',
                    required: true,
                    default: 'Horde\\Horde\\Factory\\PasswordServiceAuthorizationServiceFactory',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function serviceCredentials(): ConfigSection
    {
        return new ConfigSection(
            'service_credentials',
            'Service Credentials',
            [
                new PropertyMetadata(
                    name: 'manager_factory',
                    type: FieldType::TEXT,
                    description: 'Unified service credential manager factory. Use Horde\\Horde\\Factory\\ServiceCredentialManagerFactory to enable Base service credential access.',
                    required: true,
                    default: 'Horde\\Horde\\Factory\\ServiceCredentialManagerFactory',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function serviceTypes(): ConfigSection
    {
        return new ConfigSection(
            'service_types',
            'Service Types',
            [
                new PropertyMetadata(
                    name: 'registry_factory',
                    type: FieldType::TEXT,
                    description: 'Service type registry factory class.',
                    default: 'Horde\\Core\\Factory\\ServiceTypeRegistryFactory',
                    nativeBooleans: true,
                ),
            ],
        );
    }

    public function oauthService(): ConfigSection
    {
        return new ConfigSection(
            'oauth_service',
            'OAuth Service Authorization',
            [
                new PropertyMetadata(
                    name: 'authorization_factory',
                    type: FieldType::TEXT,
                    description: 'Service authorization factory. Use Horde\\Horde\\Factory\\ServiceAuthorizationServiceFactory.',
                    required: true,
                    default: 'Horde\\Horde\\Factory\\ServiceAuthorizationServiceFactory',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'authorization_repository_factory',
                    type: FieldType::TEXT,
                    description: 'Service authorization repository factory. Use Horde\\Horde\\Factory\\ServiceAuthorizationRepositoryFactory.',
                    required: true,
                    default: 'Horde\\Horde\\Factory\\ServiceAuthorizationRepositoryFactory',
                    nativeBooleans: true,
                ),
                new PropertyMetadata(
                    name: 'token_grant_repository_factory',
                    type: FieldType::TEXT,
                    description: 'Token grant repository factory. Use Horde\\Horde\\Factory\\TokenGrantRepositoryFactory.',
                    required: true,
                    default: 'Horde\\Horde\\Factory\\TokenGrantRepositoryFactory',
                    nativeBooleans: true,
                ),
            ],
        );
    }
}
