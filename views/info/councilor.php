<?php
$records = $this->councilor_records ?? [];
if (!$records): ?>
<div class="alert alert-warning mt-4"><?= htmlspecialchars(CouncilHelper::t('找不到議員資料')) ?></div>
<?php return; endif;

$latest = $records[0];
$person_code = $latest->{'人物代碼'} ?? '';
$tab = $this->profile_tab ?? 'profile';
?>

<div class="pt-4 pb-3">
  <h1 class="h3 fw-semibold mb-3">
    <?php if (!empty($this->councilor_has_candidate)): ?>
    <a href="/info/candidate/<?= urlencode($person_code) ?>" class="link-body-emphasis text-decoration-none"><?= htmlspecialchars($latest->{'姓名'} ?? '') ?></a>
    <?php else: ?>
    <?= htmlspecialchars($latest->{'姓名'} ?? '') ?>
    <?php endif; ?>
  </h1>

  <?php
    // 當過立法委員的，立法院的發言在 LyMeet（依姓名）；只當過立法委員的不顯示地方議會的發言記錄頁籤
    $_ly_name = null;
    $_has_local = false;
    foreach ($records as $_r) {
        if (($_r->{'議會代碼'} ?? '') === 'ly') {
            $_ly_name = $_ly_name ?? ($_r->{'姓名'} ?? null);
        } else {
            $_has_local = true;
        }
    }
  ?>
  <ul class="nav nav-tabs mb-3">
    <li class="nav-item">
      <a class="nav-link <?= $tab === 'profile' ? 'active' : '' ?>" href="/info/councilor/<?= urlencode($person_code) ?>">基本資料</a>
    </li>
    <?php if ($_has_local || $tab === 'speeches'): ?>
    <li class="nav-item">
      <a class="nav-link <?= $tab === 'speeches' ? 'active' : '' ?>" href="/info/councilor/<?= urlencode($person_code) ?>/speeches">發言記錄</a>
    </li>
    <?php endif; ?>
    <?php if ($_ly_name): ?>
    <li class="nav-item">
      <a class="nav-link" href="<?= htmlspecialchars('https://lymeet.openfun.app/legislator/' . rawurlencode($_ly_name)) ?>" target="_blank" rel="noopener">立法院發言（LyMeet）↗</a>
    </li>
    <?php endif; ?>
    <li class="nav-item">
      <a class="nav-link <?= $tab === 'bills' ? 'active' : '' ?>" href="/info/councilor/<?= urlencode($person_code) ?>/bills">提案記錄</a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $tab === 'elections' ? 'active' : '' ?>" href="/info/councilor/<?= urlencode($person_code) ?>/elections">選舉紀錄</a>
    </li>
  </ul>

  <?= $this->partial('info/councilor_' . $tab, $this) ?>
</div>
