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
$downloadDocuments=$service['download_documents']??null;
$applicationCopy=$service['application'][$language]??$service['application']['en']??null;
$pdfPath=$service['pdf_path']??'';
$pdfAvailable=is_string($pdfPath)&&is_file(__DIR__.'/'.$pdfPath);
$hasDownloadPanel=empty($service['no_downloads']);
if($hasDownloadPanel&&!$pdfAvailable&&!is_array($downloadDocuments)) error_log('Service application PDF is missing for '.$requestedService.'.');
if(is_array($downloadDocuments)){
	foreach($downloadDocuments as $downloadDocument){
		if(!is_file(__DIR__.'/'.$downloadDocument['file_path'])){
			error_log('Service application PDF is missing for '.$requestedService.': '.$downloadDocument['file_path']);
		}
	}
}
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
		'download_description'=>'Download the SPRPTA application to complete and submit.',
		'download'=>'Download application PDF',
		'download_aria'=>'Application PDF',
		'downloads_aria'=>'Conductor license application PDFs',
		'downloads_title'=>'Download application forms',
		'downloads_description'=>'Download the official conductor license applications and medical report.',
		'pdf_unavailable'=>'The application PDF is currently unavailable. Please try again later.'
	],
	'si'=>[
		'back'=>'ආපසු',
		'eyebrow'=>'SPRPTA සේවාව',
		'subtitle'=>'අයදුම්පත් තොරතුරු සහ උපකාරක ලේඛන',
		'download_title'=>'නිල අයදුම්පත්‍රය',
		'download_description'=>'පුරවා ඉදිරිපත් කිරීම සඳහා SPRPTA අයදුම්පත බාගන්න.',
		'download'=>'අයදුම්පත් PDF බාගන්න',
		'download_aria'=>'අයදුම්පත් PDF ගොනුව',
		'downloads_aria'=>'කොන්දොස්තර බලපත්‍ර අයදුම්පත් PDF ගොනු',
		'downloads_title'=>'අයදුම්පත්‍ර බාගන්න',
		'downloads_description'=>'නිල කොන්දොස්තර බලපත්‍ර අයදුම්පත් සහ වෛද්‍ය වාර්තාව බාගන්න.',
		'pdf_unavailable'=>'අයදුම්පත් PDF ගොනුව දැනට ලබාගත නොහැක. කරුණාකර පසුව නැවත උත්සාහ කරන්න.'
	],
	'ta'=>[
		'back'=>'திரும்ப',
		'eyebrow'=>'SPRPTA சேவை',
		'subtitle'=>'விண்ணப்பத் தகவல்கள் மற்றும் ஆதார ஆவணங்கள்',
		'download_title'=>'அதிகாரப்பூர்வ விண்ணப்பப் படிவம்',
		'download_description'=>'பூர்த்தி செய்து சமர்ப்பிக்க SPRPTA விண்ணப்பத்தைப் பதிவிறக்கவும்.',
		'download'=>'விண்ணப்ப PDF பதிவிறக்கவும்',
		'download_aria'=>'விண்ணப்ப PDF',
		'downloads_aria'=>'நடத்துநர் உரிம விண்ணப்ப PDFகள்',
		'downloads_title'=>'விண்ணப்பங்களைப் பதிவிறக்கவும்',
		'downloads_description'=>'அதிகாரப்பூர்வ நடத்துநர் உரிம விண்ணப்பங்கள் மற்றும் மருத்துவ அறிக்கையைப் பதிவிறக்கவும்.',
		'pdf_unavailable'=>'விண்ணப்ப PDF தற்போது கிடைக்கவில்லை. மீண்டும் பின்னர் முயற்சிக்கவும்.'
	]
];
$checklistSections=$service['checklist_sections']??[
	[
		'title'=>$service['checklist_title'],
		'items'=>$service['required_documents']
	]
];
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
		<div class="service-detail-content<?=!$hasDownloadPanel?' service-detail-content-no-downloads':''?>">
			<div class="service-checklist-group">
				<?php foreach($checklistSections as $sectionIndex=>$checklistSection):?>
					<section class="service-checklist" aria-labelledby="service-checklist-title-<?=$sectionIndex?>">
						<h3 id="service-checklist-title-<?=$sectionIndex?>"><?=h($checklistSection['title'][$language]??$checklistSection['title']['en'])?></h3>
						<?php if(isset($checklistSection['download'])):?>
							<?php $sectionDownload=$checklistSection['download'];?>
							<?php if(is_file(__DIR__.'/'.$sectionDownload['file_path'])):?>
								<a class="primary-btn service-download-button service-checklist-download" href="<?=h(BASE_URL.'/'.$sectionDownload['file_path'])?>" download="<?=h($sectionDownload['download_name'])?>">
									<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 16v4h14v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
									<?=h($sectionDownload['title'][$language]??$sectionDownload['title']['en'])?>
								</a>
							<?php else:?>
								<p class="notice danger" role="alert"><?=h($pageCopy[$language]['pdf_unavailable'])?></p>
							<?php endif;?>
						<?php endif;?>
						<ol>
							<?php foreach($checklistSection['items'][$language]??$checklistSection['items']['en'] as $requiredDocument):?>
								<li><?=h($requiredDocument)?></li>
							<?php endforeach;?>
						</ol>
					</section>
				<?php endforeach;?>
			</div>
			<?php if($hasDownloadPanel):?>
			<aside class="service-download-card" aria-label="<?=h($pageCopy[$language][is_array($downloadDocuments)?'downloads_aria':'download_aria'])?>">
				<span class="service-pdf-badge" aria-hidden="true">PDF</span>
				<?php if(is_array($downloadDocuments)):?>
					<h3><?=h($pageCopy[$language]['downloads_title'])?></h3>
					<p><?=h($pageCopy[$language]['downloads_description'])?></p>
					<div class="service-download-list">
						<?php foreach($downloadDocuments as $downloadDocument):?>
							<?php if(is_file(__DIR__.'/'.$downloadDocument['file_path'])):?>
								<a class="primary-btn service-download-button" href="<?=h(BASE_URL.'/'.$downloadDocument['file_path'])?>" download="<?=h($downloadDocument['download_name'])?>">
									<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 16v4h14v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
									<?=h($downloadDocument['title'][$language]??$downloadDocument['title']['en'])?>
								</a>
							<?php else:?>
								<p class="notice danger" role="alert"><?=h($pageCopy[$language]['pdf_unavailable'])?></p>
							<?php endif;?>
						<?php endforeach;?>
					</div>
				<?php else:?>
					<h3><?=h($applicationCopy['title']??$pageCopy[$language]['download_title'])?></h3>
					<p><?=h($applicationCopy['description']??$pageCopy[$language]['download_description'])?></p>
					<?php if($pdfAvailable):?>
						<a class="primary-btn service-download-button" href="<?=h(BASE_URL.'/'.$pdfPath)?>" download="<?=h($service['pdf_download_name'])?>">
							<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4M5 16v4h14v-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<?=h($applicationCopy['button']??$pageCopy[$language]['download'])?>
						</a>
					<?php else:?>
						<p class="notice danger" role="alert"><?=h($pageCopy[$language]['pdf_unavailable'])?></p>
					<?php endif;?>
				<?php endif;?>
			</aside>
			<?php endif;?>
		</div>
	</article>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
