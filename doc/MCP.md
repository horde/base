# Horde MCP Server

Horde conceptionally has three MCP server types

- The administrative MCP API
- The user-accessible MCP RPC API
- Application specific MCP

## Administrative MCP

The administrative MCP drives (most of) hordectl resource management.
It provides the metadata for hordectl to plug into individual horde apps' resource types without any build dependency.
This MCP is currently only available through the admin token and only prevents actions on resources when they are technically impossible.
It is not a generic purpose API.

The endpoint is `POST /api/v1/admin/mcp`, relative to the Horde base application's web root. 
If Horde is installed under `/horde` consequently the URL is `/horde/api/v1/admin/mcp`.

Enable the admin API and configure its bearer secret in `conf.php`:

```php
$conf['admin_api']['enabled'] = true;
$conf['admin_api']['admin_secret'] = '<generated secret>';
```

Send the secret as `Authorization: Bearer <generated secret>`. 
It must be at least 51 characters. Generate it with hordectl and keep it out of source control. Never share it with anybody. 
The `admin_api.path` setting does not change this fixed MCP route.
If you fear this token might have been compromised, immediately change it.

## The RPC API MCP

The generic Horde RPC API is exposed as xmlrpc, json-rpc, SOAP and MCP.
It can be accessed with normal user privileges. Business logic safeguards are equivalent to other API protocols.
Apps automatically plug into this API.

## Application specific MCP

These MCPs have distinct endpoints inside each application and bespoke tool catalogs with no relation to horde's generic RPC APIs.
They can be public/readonly or use any authentication scheme (Oauth 2, bearer token, ...) as best fits the applications' context.

