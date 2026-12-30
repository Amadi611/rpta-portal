<?php
require_once __DIR__.'/config.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Language Selection - SPRPTA Client Service Portal</title>
  <link rel="stylesheet" href="<?=BASE_URL?>/assets/language-selection.css?v=<?=filemtime(__DIR__.'/assets/language-selection.css')?>">
</head>
<body>
<div class="language-selection-container">
  <div class="language-selection-card">
    <div class="logo-section">
      <img src="<?=h(BASE_URL)?>/assets/images/sprpta_official_logo.png" alt="SPRPTA Logo" class="sprpta-logo">
    </div>
    
    <h1 class="portal-title">Client Service Portal</h1>
    
    <div class="language-buttons">
      <a href="<?=h(BASE_URL)?>/index.php?lang=si" class="lang-btn">
        <div class="lang-text-wrapper">
          <span class="lang-text">සිංහල</span>
          <span class="lang-subtitle">Sinhala</span>
        </div>
      </a>
      <a href="<?=h(BASE_URL)?>/index.php?lang=ta" class="lang-btn">
        <div class="lang-text-wrapper">
          <span class="lang-text">தமிழ்</span>
          <span class="lang-subtitle">Tamil</span>
        </div>
      </a>
      <a href="<?=h(BASE_URL)?>/index.php?lang=en" class="lang-btn">
        <div class="lang-text-wrapper">
          <span class="lang-text">English</span>
          <span class="lang-subtitle">English</span>
        </div>
      </a>
    </div>
    
    <div class="additional-buttons">
      <a href="<?=h(BASE_URL)?>/feedback.php" class="additional-btn feedback-btn">
        <div class="btn-label-wrapper">
          <span class="btn-label-en">Feedback</span>
          <span class="btn-label-si">ප්‍රතිචාර</span>
          <span class="btn-label-ta">கருத்து</span>
        </div>
      </a>
      <a href="<?=h(BASE_URL)?>/index.php" class="additional-btn service-btn">
        <div class="btn-label-wrapper">
          <span class="btn-label-en">Our Service</span>
          <span class="btn-label-si">අපගේ සේවා</span>
          <span class="btn-label-ta">எங்கள் சேவை</span>
        </div>
      </a>
    </div>
  </div>
</div>
</body>
</html>
