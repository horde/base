<?php if ($this->basicView): ?>
<?php if ($this->sidebar): ?>
<?php echo $this->sidebar ?>
<?php elseif ($this->pageOutput->topbar): ?>
</div>
</div>
<?php endif ?>
<?php endif ?>
<?php if ($this->pageOutput->topbar && !$this->smartmobileView): ?>
</div>
<?php endif; ?>
<?php
/* Floating "Report a problem" button (menu.problem_button):
 * full pages only (pages without the topbar are popups or minimal views),
 * never on the problem reporting page itself. */
$problemLink = null;
if ($this->pageOutput->topbar
    && !$this->minimalView
    && !$this->smartmobileView
    && $GLOBALS['injector']->get(\Horde\Horde\HordeConfig::class)->get('menu.problem_button')
    && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'problem.php'
    && $GLOBALS['registry']->showService('problem')) {
    $problemLink = $GLOBALS['registry']->getServiceLink('problem', $GLOBALS['registry']->getApp());
}
?>
<?php if ($problemLink): ?>
<?php /* dgettext(): an application's text domain may be active here. */ ?>
<a class="horde-default horde-problem-button" href="<?php echo htmlspecialchars((string)$problemLink->setRaw(true)) ?>"><?php echo htmlspecialchars(dgettext('horde', "Report a problem")) ?></a>
<?php endif ?>
<?php if (!$this->minimalView): ?>
<?php if ($this->outputJs): ?>
  <?php $this->pageOutput->includeScriptFiles(); ?>
  <?php $this->pageOutput->outputInlineScript(); ?>
<?php if ($this->smartmobileView): ?>
  <div id="horde-notification" style="display:none"></div>
<?php endif ?>
<?php endif ?>
<?php endif ?>
  <?php if (extension_loaded('newrelic')) {
      echo newrelic_get_browser_timing_footer();
  } ?>
 </body>
</html>
