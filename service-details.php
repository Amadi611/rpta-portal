<?php
require_once __DIR__.'/config.php';
$serviceCatalog=require __DIR__.'/includes/service_details.php';
$requestedService=$_GET['service']??'';
if(!is_string($requestedService)||!isset($serviceCatalog[$requestedService])){
	http_response_code(404);
	$title='Service not found';
	$pageStyles=['assets/service-details.css'];
	include __DIR__.'/includes/header.php';
	$errorMessage=lang()==='si'?'මෙම සේවාව සොයාගත නොහැක.':(lang()==='ta'?'இந்தச் சேவையைக் கண்டறிய முடியவில்லை.':'This service could not be found.');
	$returnLabel=lang()==='si'?'ප්‍රධාන පිටුවට යන්න':(lang()==='ta'?'முகப்புப் பக்கத்திற்குச் செல்லவும்':'Return to the portal');
	?>
	<div class="page service-details-page">
		<div class="notice danger" role="alert"><?=h($errorMessage)?></div>
		<a class="secondary-btn" href="<?=h(BASE_URL.'/index.php')?>"><?=h($returnLabel)?></a>
	</div>
	<?php
	include __DIR__.'/includes/footer.php';
	exit;
}
$service=$serviceCatalog[$requestedService];
$language=lang();
$serviceTitle=$service['title'][$language];
$pdfPath=$service['pdf_path']??'';
$pdfAvailable=is_string($pdfPath)&&is_file(__DIR__.'/'.$pdfPath);
if(!$pdfAvailable) error_log('Service application PDF is missing for '.$requestedService.'.');
$title=$serviceTitle;
$pageStyles=['assets/service-details.css'];
include __DIR__.'/includes/header.php';
$backUrl=logged_in()?BASE_URL.'/dashboard.php':BASE_URL.'/index.php#documents-to-bring';
$pageCopy=[
	'en'=>[
		'back'=>'Back to services',
		'eyebrow'=>'SPRPTA CLIENT SERVICE',
		'subtitle'=>'Application information and supporting documents',
		'download_title'=>'Official application form',
		'download_description'=>'Download the SPRPTA bus transfer application to complete and submit.',
		'download'=>'Download application PDF',
		'download_aria'=>'Application PDF',
		'pdf_unavailable'=>'The application PDF is currently unavailable. Please try again later.'
	],
	'si'=>[
		'back'=>'ආපසු',
		'eyebrow'=>'SPRPTA සේවාව',
		'subtitle'=>'අයදුම්පත් තොරතුරු සහ උපකාරක ලේඛන',
		'download_title'=>'නිල අයදුම්පත්‍රය',
		'download_description'=>'පුරවා ඉදිරිපත් කිරීම සඳහා SPRPTA බස් රථ මාරු කිරීමේ අයදුම්පත බාගන්න.',
		'download'=>'අයදුම්පත් PDF බාගන්න',
		'download_aria'=>'අයදුම්පත් PDF ගොනුව',
		'pdf_unavailable'=>'අයදුම්පත් PDF ගොනුව දැනට ලබාගත නොහැක. කරුණාකර පසුව නැවත උත්සාහ කරන්න.'
	],
	'ta'=>[
		'back'=>'திரும்ப',
		'eyebrow'=>'SPRPTA சேவை',
		'subtitle'=>'விண்ணப்பத் தகவல்கள் மற்றும் ஆதார ஆவணங்கள்',
		'download_title'=>'அதிகாரப்பூர்வ விண்ணப்பப் படிவம்',
		'download_description'=>'பூர்த்தி செய்து சமர்ப்பிக்க SPRPTA பேருந்து பரிமாற்ற விண்ணப்பத்தைப் பதிவிறக்கவும்.',
		'download'=>'விண்ணப்ப PDF பதிவிறக்கவும்',
		'download_aria'=>'விண்ணப்ப PDF',
		'pdf_unavailable'=>'விண்ணப்ப PDF தற்போது கிடைக்கவில்லை. மீண்டும் பின்னர் முயற்சிக்கவும்.'
	]
];
$checklistTitle=$service['checklist_title'][$language]??$service['checklist_title']['en'];
$requiredDocuments=$service['required_documents'][$language]??$service['required_documents']['en'];
?>
<div class="page service-details-page">
	<div class="service-details-toolbar">
		<a class="secondary-btn" href="<?=h($backUrl)?>"><span aria-hidden="true">←</span> <?=h($pageCopy[$language]['back'])?></a>
	</div>
	<article class="service-detail-card" aria-labelledby="service-detail-title">
		<header class="service-detail-heading">
			<span class="service-detail-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 7.5h16v11H4zM7 7.5V5h10v2.5M7 11h10M7 14.5h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 18.5v1m8-1v1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
			</span>
			<div>
				<p class="service-detail-eyebrow"><?=h($pageCopy[$language]['eyebrow'])?></p>
				<h2 id="service-detail-title"><?=h($serviceTitle)?></h2>
				<p class="service-detail-subtitle"><?=h($pageCopy[$language]['subtitle'])?></p>
			</div>
		</header>
		<div class="service-detail-content">
			<section class="service-checklist" aria-labelledby="service-checklist-title">
				<h3 id="service-checklist-title"><?=h($checklistTitle)?></h3>
				<ol>
					<?php foreach($requiredDocuments as $requiredDocument):?>
						<li><?=h($requiredDocument)?></li>
					<?php endforeach;?>
				</ol>
			</section>
			<aside class="service-download-card" aria-label="<?=h($pageCopy[$language]['download_aria'])?>">
				<span class="service-pdf-badge" aria-hidden="true">PDF</span>
				<h3><?=h($pageCopy[$language]['download_title'])?></h3>
				<p><?=h($pageCopy[$language]['download_description'])?></p>
				<?php if($pdfAvailable):?>
					<a class="primary-btn service-download-button" href="<?=h(BASE_URL.'/'.$pdfPath)?>" download="<?=h($service['pdf_download_name'])?>">
						<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 16v4h14v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
						<?=h($pageCopy[$language]['download'])?>
					</a>
				<?php else:?>
					<p class="notice danger" role="alert"><?=h($pageCopy[$language]['pdf_unavailable'])?></p>
				<?php endif;?>
			</aside>
		</div>
	</article>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
