<div class="settings-page">
  <h1 class="settings-page-title"><?php echo _("Connected Accounts") ?></h1>

  <?php if (count($this->providers)): ?>
  <ul class="settings-provider-list">
    <?php foreach ($this->providers as $item): ?>
    <li class="settings-provider-item">
      <div class="settings-provider-info">
        <span class="settings-provider-name"><?php echo $this->h($item['config']['name']) ?></span>
        <span class="settings-provider-type"><?php echo $this->h($item['config']['type']) ?></span>
      </div>

      <div class="settings-provider-status">
        <?php if ($item['bound']): ?>
          <span class="settings-status settings-status-linked"><?php echo _("Linked") ?></span>
          <?php foreach ($item['links'] as $link): ?>
            <span class="settings-provider-external">
              <?php if ($link['profile_url']): ?>
                <a href="<?php echo $this->h($link['profile_url']) ?>" target="_blank" rel="noopener"><?php echo $this->h($link['external_name'] ?? $link['external_id']) ?></a>
              <?php else: ?>
                <?php echo $this->h($link['external_name'] ?? $link['external_id']) ?>
              <?php endif ?>
            </span>
          <?php endforeach ?>
        <?php else: ?>
          <span class="settings-status settings-status-unlinked"><?php echo _("Not linked") ?></span>
        <?php endif ?>
      </div>

      <div class="settings-provider-actions">
        <?php if ($item['bound']): ?>
          <?php foreach ($item['links'] as $link): ?>
            <form method="post" action="<?php echo $this->h($this->baseUrl) ?>/disconnect/<?php echo $this->h($item['config']['provider_id']) ?>">
              <input type="hidden" name="link_id" value="<?php echo $this->h((string) $link['link_id']) ?>">
              <button type="submit" class="btn btn-sm btn-danger"><?php echo _("Disconnect") ?>: <?php echo $this->h($link['external_name'] ?? $link['external_id']) ?></button>
            </form>
          <?php endforeach ?>
        <?php else: ?>
          <form method="post" action="<?php echo $this->h($this->baseUrl) ?>/connect/<?php echo $this->h($item['config']['provider_id']) ?>">
            <button type="submit" class="btn btn-sm btn-primary"><?php echo _("Connect") ?></button>
          </form>
        <?php endif ?>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
  <div class="settings-empty">
    <?php echo _("No OAuth providers are configured. Contact your administrator.") ?>
  </div>
  <?php endif; ?>

  <?php if (!empty($this->serviceTypes)): ?>
  <h2 class="settings-section-title"><?php echo _("Configured Service Accounts") ?></h2>
  <ul class="settings-provider-list">
    <?php foreach ($this->serviceTypes as $serviceType): ?>
      <?php foreach ($serviceType['targets'] as $target): ?>
      <li class="settings-provider-item">
        <div class="settings-provider-info">
          <span class="settings-provider-name"><?php echo $this->h($serviceType['label']) ?></span>
          <span class="settings-provider-type"><?php echo $this->h($target['label']) ?></span>
        </div>
        <div class="settings-provider-actions">
          <form method="post" action="<?php echo $this->h($this->baseUrl) ?>/authorize/<?php echo $this->h($target['provider_id']) ?>">
            <input type="hidden" name="service_type_id" value="<?php echo $this->h($serviceType['id']) ?>">
            <input type="hidden" name="target_id" value="<?php echo $this->h($target['id']) ?>">
            <input type="hidden" name="return_url" value="<?php echo $this->h($this->baseUrl) ?>/">
            <label>
              <?php echo _("Account ID") ?>
              <input type="text" name="account_id" required>
            </label>
            <button type="submit" class="btn btn-sm btn-primary"><?php echo _("Authorize") ?></button>
          </form>
        </div>
      </li>
      <?php endforeach ?>
    <?php endforeach ?>
  </ul>
  <?php endif; ?>

  <h2 class="settings-section-title"><?php echo _("Password Credentials") ?></h2>
  <?php if (!empty($this->passwordCredentials)): ?>
  <ul class="settings-provider-list">
    <?php foreach ($this->passwordCredentials as $credential): ?>
    <li class="settings-provider-item">
      <div class="settings-provider-info">
        <span class="settings-provider-name"><?php echo $this->h($credential['provider_id']) ?></span>
        <span class="settings-provider-type"><?php echo $this->h($credential['purpose']) ?></span>
        <?php if ($credential['target_key'] !== null): ?>
          <span class="settings-provider-external"><?php echo $this->h($credential['target_key']) ?><?php if ($credential['account_id'] !== null): ?>:<?php echo $this->h($credential['account_id']) ?><?php endif ?></span>
        <?php endif ?>
      </div>
      <div class="settings-provider-status">
        <span class="settings-status settings-status-linked"><?php echo _("Stored") ?></span>
      </div>
      <div class="settings-provider-actions">
        <form method="post" action="<?php echo $this->h($this->baseUrl) ?>/password/<?php echo $this->h($credential['provider_id']) ?>/<?php echo $this->h($credential['purpose']) ?>/revoke">
          <?php if ($credential['target_key'] !== null && $credential['account_id'] !== null): ?>
            <input type="hidden" name="target_key" value="<?php echo $this->h($credential['target_key']) ?>">
            <input type="hidden" name="account_id" value="<?php echo $this->h($credential['account_id']) ?>">
          <?php endif ?>
          <button type="submit" class="btn btn-sm btn-danger"><?php echo _("Forget") ?></button>
        </form>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
  <p class="settings-section-desc"><?php echo _("No password credentials are stored.") ?></p>
  <?php endif; ?>

  <h2 class="settings-section-title"><?php echo _("Service Authorizations") ?></h2>
  <?php if (!empty($this->authorizations)): ?>
  <ul class="settings-provider-list">
    <?php foreach ($this->authorizations as $authorization): ?>
    <li class="settings-provider-item">
      <div class="settings-provider-info">
        <span class="settings-provider-name"><?php echo $this->h($authorization['provider_id']) ?></span>
        <span class="settings-provider-type"><?php echo $this->h($authorization['purpose']) ?></span>
        <?php if ($authorization['target_key'] !== null): ?>
          <span class="settings-provider-external"><?php echo $this->h($authorization['target_key']) ?><?php if ($authorization['account_id'] !== null): ?>:<?php echo $this->h($authorization['account_id']) ?><?php endif ?></span>
        <?php endif ?>
      </div>
      <div class="settings-provider-status">
        <span class="settings-status settings-status-linked"><?php echo _("Authorized") ?></span>
        <?php if (!empty($authorization['scopes'])): ?>
          <span class="settings-provider-external"><?php echo $this->h(implode(' ', $authorization['scopes'])) ?></span>
        <?php endif ?>
      </div>
      <div class="settings-provider-actions">
        <form method="post" action="<?php echo $this->h($this->baseUrl) ?>/authorizations/<?php echo $this->h($authorization['provider_id']) ?>/<?php echo $this->h($authorization['purpose']) ?>/revoke">
          <?php if ($authorization['target_key'] !== null && $authorization['account_id'] !== null): ?>
            <input type="hidden" name="target_key" value="<?php echo $this->h($authorization['target_key']) ?>">
            <input type="hidden" name="account_id" value="<?php echo $this->h($authorization['account_id']) ?>">
          <?php endif ?>
          <button type="submit" class="btn btn-sm btn-danger"><?php echo _("Revoke") ?></button>
        </form>
      </div>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
  <p class="settings-section-desc"><?php echo _("No service authorizations have been granted.") ?></p>
  <?php endif; ?>

  <?php if (!empty($this->superseded)): ?>
  <h2 class="settings-section-title"><?php echo _("Merged Identities") ?></h2>
  <p class="settings-section-desc"><?php echo _("Previously separate identities which have since been merged into your account. Resources owned by them may need migration.") ?></p>
  <ul class="settings-superseded-list">
    <?php foreach ($this->superseded as $entry): ?>
    <li class="settings-superseded-item">
      <span class="settings-superseded-role"><?php echo $this->h(_($entry['identity']->role->value)) ?></span>
      <?php if ($entry['identity']->displayName): ?>
        <span class="settings-superseded-name"><?php echo $this->h($entry['identity']->displayName) ?></span>
      <?php endif ?>
      <?php if ($entry['identity']->primaryEmail): ?>
        <span class="settings-superseded-email">&lt;<?php echo $this->h($entry['identity']->primaryEmail) ?>&gt;</span>
      <?php endif ?>
      <?php if (!$entry['identity']->displayName && !$entry['identity']->primaryEmail && empty($entry['links'])): ?>
        <span class="settings-superseded-id"><?php echo $this->h($entry['identity']->id) ?></span>
      <?php endif ?>
      <?php if (!empty($entry['links'])): ?>
      <ul class="settings-superseded-links">
        <?php foreach ($entry['links'] as $link): ?>
          <?php if ($link->provider !== 'local:user'): ?>
          <li>
            <?php echo $this->h($link->provider) ?>:
            <?php echo $this->h($link->externalDisplayName ?? $link->externalId) ?>
          </li>
          <?php endif ?>
        <?php endforeach ?>
      </ul>
      <?php endif ?>
    </li>
    <?php endforeach ?>
  </ul>
  <?php endif ?>
</div>
