<?php
require_once __DIR__.'/config.php';
$requestPath=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
$rootPath=rtrim(BASE_URL,'/');
if($requestPath===rtrim($rootPath,'/')||$requestPath===rtrim($rootPath,'/').'/'){
    header('Location: '.BASE_URL.'/language-selection.php');
    exit;
}
$title='Passenger Transport Services / මගී ප්‍රවාහන සේවා';
$pageStyles=['assets/home-background.css'];
$documentSectionData=require __DIR__.'/includes/application_documents.php';
$documentSection=$documentSectionData[lang()];
$homeDocumentTitle=$documentSection['home_title']??$documentSection['title'];
$homeDocumentRecords=home_document_records();
include __DIR__.'/includes/header.php';
$serviceHref=role()==='passenger'?'token.php':(logged_in()?'dashboard.php':'login.php');
?>
<div class="home-shell">
  <section class="home-hero">
    <div class="home-copy">
      <span class="home-official-badge">Official Government Portal</span>
      <h1><?=h(APP_NAME_EN)?></h1>
      <p class="home-service-title">SPRPTA Client Services</p>
      <p class="home-service-description">Online services, license registration, permits, and passenger transport guidance for the Southern Province.</p>
      <div class="home-actions">
        <?php if(logged_in()):?>
          <a class="home-button home-button-primary" href="<?=role()==='passenger'?'token.php':'dashboard.php'?>"><?=role()==='passenger'?'Request a service token':'Open dashboard'?></a>
        <?php else:?>
          <a class="home-button home-button-primary" href="register.php">Appointment Reservation</a>
          <a class="home-button home-button-secondary" href="<?=h(BASE_URL.'/feedback.php')?>">Feedback</a>
        <?php endif;?>
      </div>
      <div class="home-contact"><span>General Contact</span><a href="tel:<?=h(CONTACT_PHONE)?>"><?=h(CONTACT_PHONE)?></a></div>
    </div>
    <section class="home-document-guide" id="documents-to-bring" aria-labelledby="documents-to-bring-title">
      <div class="home-services-inner">
        <div class="home-document-guide-card">
          <div class="home-document-guide-heading">
            <h2 id="documents-to-bring-title"><?=h($homeDocumentTitle)?></h2>
          </div>
          <div class="home-document-link-grid" lang="<?=h(lang())?>">
            <?php if($homeDocumentRecords===false):?><p class="notice danger" role="alert">Home page documents could not be loaded. Please try again later.</p><?php else:foreach($homeDocumentRecords as $document):?>
              <?php if(!empty($document['file_path'])||home_document_has_service_detail($document)):?>
                <a class="home-button home-button-primary home-document-button" href="<?=h(home_document_url($document))?>" <?=home_document_has_service_detail($document)?'':'target="_blank" rel="noopener noreferrer"'?>><span class="document-pdf-icon" aria-hidden="true"><?=!empty($document['file_path'])?'PDF':'INFO'?></span><span><?=h($document['label'])?></span></a>
              <?php else:?>
                <span class="home-button home-button-primary home-document-button" aria-disabled="true"><span class="document-pdf-icon" aria-hidden="true">INFO</span><span><?=h($document['label'])?></span></span>
              <?php endif;?>
            <?php endforeach;endif;?>
          </div>
        </div>
      </div>
    </section>
  </section>
  <section class="home-services" id="services" aria-labelledby="home-services-title">
    <div class="home-services-inner">
      <div class="home-services-header">
        <h2 id="home-services-title">How can we help you?</h2>
        <span>Choose a service to get started</span>
      </div>
      <div class="home-service-grid home-service-grid-portal">
        <a class="home-service home-service-card" href="<?=BASE_URL?>/register.php">
          <span class="home-service-icon home-service-icon-register" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <circle cx="12" cy="8" r="3.2" stroke="currentColor" stroke-width="1.8"/>
              <path d="M5.5 18.2a6.5 6.5 0 0 1 13 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
              <path d="M18.8 5.5v5.2M16.2 8h5.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
          </span>
          <h3>Client registration</h3>
          <p>New to the portal? Start here to create your client account.</p>
          <span class="home-service-action">Start registration <span aria-hidden="true">→</span></span>
        </a>
        <a class="home-service home-service-card" href="<?=logged_in() ? BASE_URL.'/dashboard.php' : BASE_URL.'/login.php'?>">
          <span class="home-service-icon home-service-icon-account" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M7 6.5h10a2.5 2.5 0 0 1 2.5 2.5v8A2.5 2.5 0 0 1 17 19.5H7A2.5 2.5 0 0 1 4.5 17V9A2.5 2.5 0 0 1 7 6.5Z" stroke="currentColor" stroke-width="1.8"/>
              <path d="M8 10h8M8 13.5h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
              <path d="M15.8 17.2 18.5 14.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
              <path d="M15.8 14.5 18.5 17.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
          </span>
          <h3>Your online account</h3>
          <p>Already registered? Sign in to continue to your account.</p>
          <span class="home-service-action"><?=logged_in() ? 'Open dashboard' : 'Login to your account'?> <span aria-hidden="true">→</span></span>
        </a>
        <button class="home-service home-service-card home-service-button" id="homeAssistant" type="button" onclick="document.getElementById('chatBox').classList.add('open');document.getElementById('chatInput').focus()">
          <span class="home-service-icon home-service-icon-help" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M7 6.5h10a2.5 2.5 0 0 1 2.5 2.5v6A2.5 2.5 0 0 1 17 17.5h-7L6 20v-2.5A2.5 2.5 0 0 1 3.5 15V9A2.5 2.5 0 0 1 6 6.5Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
              <path d="M10.2 10.3a2.2 2.2 0 0 1 4.1 1.4c0 1.3-1.3 1.7-1.8 2.2-.4.4-.5.8-.5 1.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
              <circle cx="12" cy="15.7" r="1" fill="currentColor"/>
            </svg>
          </span>
          <h3>Help &amp; enquiries</h3>
          <p>Not sure where to begin? Get in touch for help with your next step.</p>
          <span class="home-service-action">Find support <span aria-hidden="true">→</span></span>
        </button>
      </div>
    </div>
  </section>
  <section class="home-next-step home-purpose" aria-labelledby="home-purpose-title">
    <div class="home-next-step-inner">
      <div class="home-purpose-heading">
        <h2 id="home-purpose-title">Vision &amp; Mission</h2>
        <p>Our commitment to passenger transport across the Southern Province.</p>
      </div>
      <div class="home-purpose-grid">
        <article class="home-purpose-card home-purpose-vision">
          <span class="home-purpose-label">OUR VISION</span>
          <h3>To be the Premier Passenger Transport Services Facilitator in Sri Lanka</h3>
        </article>
        <article class="home-purpose-card home-purpose-mission">
          <span class="home-purpose-label">OUR MISSION</span>
          <p>To promote the development of passenger transport service with efficiency, quality and quantity to meet the transport needs of the passengers and to provide equitable distribution of the Passenger service in southern province on the basis of social needs in friendly manner.</p>
        </article>
      </div>
    </div>
  </section>
  <section class="home-help" id="help" aria-labelledby="home-help-title">
    <div class="home-services-inner">
      <div class="home-section-heading">
        <p class="home-eyebrow home-eyebrow-alt">SUPPORT FOR EVERY STEP</p>
        <h2 id="home-help-title">Help &amp; Guidance</h2>
        <p class="home-help-intro">Choose a topic below to go straight to the right place.</p>
      </div>
      <div class="home-help-grid">
        <div class="home-help-summary">
          <span class="home-help-summary-icon" aria-hidden="true">?</span>
          <h3>How can we help?</h3>
          <p>Use the portal to register, access documents, request a service token, and track your applications. Our team is ready to help if you need more support.</p>
        </div>
        <nav class="home-help-links" aria-label="Help topics">
          <a class="home-help-link" href="<?=BASE_URL?>/index.php#services">
            <span class="home-help-link-icon" aria-hidden="true">01</span>
            <span class="home-help-link-copy"><strong>Register or sign in</strong><small>Choose registration or sign in to your account.</small></span>
            <span class="home-help-link-arrow" aria-hidden="true">→</span>
          </a>
          <a class="home-help-link" href="<?=BASE_URL?>/index.php#services">
            <span class="home-help-link-icon" aria-hidden="true">02</span>
            <span class="home-help-link-copy"><strong>Browse our services</strong><small>View service information and application forms.</small></span>
            <span class="home-help-link-arrow" aria-hidden="true">→</span>
          </a>
          <a class="home-help-link" href="<?=BASE_URL?>/contact.php">
            <span class="home-help-link-icon" aria-hidden="true">03</span>
            <span class="home-help-link-copy"><strong>Complaints and service requests</strong><small>Send an inquiry or get in touch with the Authority.</small></span>
            <span class="home-help-link-arrow" aria-hidden="true">→</span>
          </a>
        </nav>
      </div>
    </div>
  </section>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>