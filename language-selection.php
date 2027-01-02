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

    <div class="language-welcome" aria-label="Choose a language">
      <span lang="si">සිංහල</span>
      <span class="welcome-divider" aria-hidden="true"></span>
      <span lang="ta">தமிழ்</span>
      <span class="welcome-divider" aria-hidden="true"></span>
      <span lang="en">Welcome</span>
    </div>

    <p class="language-prompt" lang="si">ඔබ කැමති භාෂාව තෝරන්න</p>
    <p class="language-prompt" lang="ta">தயவு செய்து உங்களுக்குப் பிடித்த மொழியைத் தேர்வு செய்யவும்</p>
    <p class="language-prompt" lang="en">Please select your preferred language</p>
    
    <div class="language-buttons">
      <a href="<?=h(BASE_URL)?>/index.php?lang=si" class="lang-btn" lang="si">
        <div class="lang-text-wrapper">
          <span class="lang-text">සිංහල</span>
        </div>
      </a>
      <a href="<?=h(BASE_URL)?>/index.php?lang=ta" class="lang-btn" lang="ta">
        <div class="lang-text-wrapper">
          <span class="lang-text">தமிழ்</span>
        </div>
      </a>
      <a href="<?=h(BASE_URL)?>/index.php?lang=en" class="lang-btn" lang="en">
        <div class="lang-text-wrapper">
          <span class="lang-text">English</span>
        </div>
      </a>
    </div>
    
    <div class="additional-buttons">
      <a href="<?=h(BASE_URL)?>/feedback.php" class="additional-btn feedback-btn">
        <span class="btn-label-en">Feedback</span>
      </a>
      <a href="<?=h(BASE_URL)?>/index.php" class="additional-btn service-btn">
        <span class="btn-label-en">Our Service</span>
      </a>
    </div>
  </div>
</div>
</body>
</html>
