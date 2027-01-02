<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../local_ai_config.php';
require_login();
if(!can_manage_home_services()) redirect('../dashboard.php');

if(empty($_SESSION['home_services_csrf'])) $_SESSION['home_services_csrf']=bin2hex(random_bytes(32));
$csrfToken=$_SESSION['home_services_csrf'];
$error='';

class HomeServiceTranslationException extends RuntimeException{}


function home_services_translation_has_valid_script($language,$sourceText,$translatedText){
	$allowedCharacterPatterns=[
		'en'=>'/^[\x{0009}-\x{000D}\x{0020}-\x{024F}\p{N}\p{P}\p{Z}\p{S}\p{M}]*$/u',
		'si'=>'/^[\x{0009}-\x{000D}\x{0020}-\x{024F}\x{0D80}-\x{0DFF}\p{N}\p{P}\p{Z}\p{S}\p{M}]*$/u',
		'ta'=>'/^[\x{0009}-\x{000D}\x{0020}-\x{024F}\x{0B80}-\x{0BFF}\p{N}\p{P}\p{Z}\p{S}\p{M}]*$/u'
	];
	$requiredScriptPatterns=[
		'en'=>'/[A-Za-z]/u',
		'si'=>'/[\x{0D80}-\x{0DFF}]/u',
		'ta'=>'/[\x{0B80}-\x{0BFF}]/u'
	];
	if(!isset($allowedCharacterPatterns[$language])) return false;
	if(preg_match($allowedCharacterPatterns[$language],$translatedText)!==1) return false;
	$sourceWithoutIdentifiers=preg_replace('~https?://\S+|\b[A-Z][A-Z0-9_-]{1,}\b~u','',$sourceText);
	if(!is_string($sourceWithoutIdentifiers)) return false;
	return preg_match('/\p{L}/u',$sourceWithoutIdentifiers)!==1||preg_match($requiredScriptPatterns[$language],$translatedText)===1;
}

function home_services_translate_fields($sourceLanguage,array $sourceFields){
	$languageNames=['en'=>'English','si'=>'Sinhala','ta'=>'Tamil'];
	if(!isset($languageNames[$sourceLanguage])) throw new HomeServiceTranslationException('Automatic translation failed. Review the text and try again.');
	$targetLanguages=array_values(array_diff(array_keys($languageNames),[$sourceLanguage]));
	$translations=[];
	foreach($languageNames as $language=>$languageName){
		$translations[$language]=$language===$sourceLanguage?$sourceFields:array_fill_keys(array_keys($sourceFields),'');
	}
	$fieldsToTranslate=array_filter($sourceFields,static function($value){return $value!=='';});
	if(!$fieldsToTranslate) return $translations;
	if(!function_exists('curl_init')) throw new HomeServiceTranslationException('Automatic translation is unavailable. Start the local AI service and try again.');
	$sourceJson=json_encode($fieldsToTranslate,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
	if($sourceJson===false) throw new HomeServiceTranslationException('Automatic translation failed. Review the text and try again.');
	if(function_exists('set_time_limit')&&!set_time_limit(300)) error_log('Could not extend the request time limit for home service translation.');
	foreach($targetLanguages as $language){
		$targetFields=array_fill_keys(array_keys($fieldsToTranslate),'TRANSLATED_TEXT');
		$shapeJson=json_encode($targetFields,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
		if($shapeJson===false) throw new HomeServiceTranslationException('Automatic translation failed. Review the text and try again.');
		$prompt="You are a professional {$languageNames[$sourceLanguage]} ({$sourceLanguage}) to {$languageNames[$language]} ({$language}) translator. Accurately convey the meaning and nuances while following the target language's grammar and vocabulary. Translate only the string values in this JSON object; preserve every key exactly. Return only valid JSON with exactly this structure: {$shapeJson}. Replace each TRANSLATED_TEXT placeholder with a real translation. Do not leave any value empty or repeat the placeholder. Preserve line breaks, official names, numbers, and URLs. Do not add information. Please translate the following JSON values:\n\n{$sourceJson}";
		$payload=json_encode([
			'model'=>LOCAL_TRANSLATION_MODEL,
			'messages'=>[['role'=>'user','content'=>$prompt]],
			'format'=>'json',
			'stream'=>false,
			'options'=>['temperature'=>0.1,'num_predict'=>1800]
		],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
		if($payload===false) throw new HomeServiceTranslationException('Automatic translation failed. Review the text and try again.');
		$curlHandle=curl_init(LOCAL_TRANSLATION_URL);
		if($curlHandle===false) throw new HomeServiceTranslationException('Automatic translation is unavailable. Start the local AI service and try again.');
		$curlOptionsSet=curl_setopt_array($curlHandle,[
			CURLOPT_RETURNTRANSFER=>true,
			CURLOPT_POST=>true,
			CURLOPT_HTTPHEADER=>['Content-Type: application/json'],
			CURLOPT_POSTFIELDS=>$payload,
			CURLOPT_CONNECTTIMEOUT=>8,
			CURLOPT_TIMEOUT=>135,
			CURLOPT_PROXY=>'',
			CURLOPT_NOPROXY=>'127.0.0.1,localhost'
		]);
		if(!$curlOptionsSet){
			curl_close($curlHandle);
			error_log('Home service translation request could not be configured.');
			throw new HomeServiceTranslationException('Automatic translation is unavailable. Start the local AI service and try again.');
		}
		$response=curl_exec($curlHandle);
		$httpStatus=(int)curl_getinfo($curlHandle,CURLINFO_HTTP_CODE);
		$curlError=curl_error($curlHandle);
		curl_close($curlHandle);
		if($response===false||$curlError!==''){
			error_log('Home service translation request failed: '.$curlError);
			throw new HomeServiceTranslationException('Automatic translation is unavailable. Start the local AI service and try again.');
		}
		if($httpStatus<200||$httpStatus>=300){
			error_log('Home service translation returned HTTP '.$httpStatus.'.');
			if($httpStatus===404) throw new HomeServiceTranslationException('The local translation model is missing. Run ollama pull translategemma:12b and try again.');
			throw new HomeServiceTranslationException('Automatic translation failed. Review the text and try again.');
		}
		$responseData=json_decode($response,true);
		$translatedData=is_array($responseData)?json_decode((string)($responseData['message']['content']??''),true):null;
		if(!is_array($translatedData)){
			error_log('Home service translation returned invalid JSON.');
			throw new HomeServiceTranslationException('Automatic translation failed. Review the text and try again.');
		}
		foreach($fieldsToTranslate as $field=>$sourceText){
			$translatedText=$translatedData[$field]??null;
			if(!is_string($translatedText)||trim($translatedText)===''||trim($translatedText)==='TRANSLATED_TEXT'){
				error_log('Home service translation omitted a required translated field.');
				throw new HomeServiceTranslationException('Automatic translation failed. Review the text and try again.');
			}
			$translatedText=trim($translatedText);
			if(!home_services_translation_has_valid_script($language,$sourceText,$translatedText)){
				error_log('Home service translation returned text in an unexpected language script.');
				throw new HomeServiceTranslationException('Automatic translation returned invalid language text. Check the local translation model and try again.');
			}
			$translations[$language][$field]=$translatedText;
		}
	}
	return $translations;
}

function home_services_untranslated_fields(array $sourceFields){
	return ['en'=>$sourceFields,'si'=>$sourceFields,'ta'=>$sourceFields];
}

function home_services_save_upload($fieldName){
	$upload=$_FILES[$fieldName]??null;
	if(!$upload||$upload['error']===UPLOAD_ERR_NO_FILE) return null;
	if($upload['error']!==UPLOAD_ERR_OK||$upload['size']>10485760||strtolower(pathinfo($upload['name'],PATHINFO_EXTENSION))!=='pdf') throw new RuntimeException('Invalid PDF upload.');
	$fileInfo=new finfo(FILEINFO_MIME_TYPE);
	if($fileInfo->file($upload['tmp_name'])!=='application/pdf') throw new RuntimeException('Invalid PDF file type.');
	$directory=realpath(__DIR__.'/../documents');
	if($directory===false) throw new RuntimeException('Documents directory is unavailable.');
	$fileName='home_service_'.bin2hex(random_bytes(12)).'.pdf';
	if(!move_uploaded_file($upload['tmp_name'],$directory.DIRECTORY_SEPARATOR.$fileName)) throw new RuntimeException('Could not save uploaded PDF.');
	return ['file_name'=>$fileName,'file_path'=>'documents/'.$fileName];
}

if($_SERVER['REQUEST_METHOD']==='POST'){
	$uploadedFilePath=null;
	$transactionOpen=false;
	$translationFallbackUsed=false;
	try{
		$postedToken=$_POST['csrf_token']??'';
		if(!is_string($postedToken)||!hash_equals($csrfToken,$postedToken)) throw new RuntimeException('Invalid form token.');
		$entity=$_POST['entity']??'';

		if($entity==='service_save'){
			$id=max(0,(int)($_POST['id']??0));
			$sourceLanguage=lang();
			$sourceFields=[];
			foreach(['label','heading','content','note'] as $field){
				$value=$_POST[$field.'_'.$sourceLanguage]??'';
				if(!is_string($value)) throw new RuntimeException('Enter valid service details.');
				$sourceFields[$field]=trim($value);
			}
			if($sourceFields['label']===''||$sourceFields['heading']==='') throw new RuntimeException('Service titles and card headings are required.');
			$allowPdfAdd=isset($_POST['allow_pdf_add'])?1:0;
			$uploadData=$_FILES['service_pdf']??null;
			$pdfUploadRequested=is_array($uploadData)&&($uploadData['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
			if($pdfUploadRequested&&$allowPdfAdd!==1) throw new RuntimeException('Enable PDF additions before attaching a PDF to this service.');
			$existingServiceFields=null;
			$fieldsToTranslate=$sourceFields;
			if($id>0){
				$serviceLookup=$conn->prepare('SELECT d.label_en,d.label_si,d.label_ta,s.heading_en,s.heading_si,s.heading_ta,s.content_en,s.content_si,s.content_ta,s.note_en,s.note_si,s.note_ta FROM home_documents d LEFT JOIN home_service_details s ON s.home_document_id=d.id WHERE d.id=? LIMIT 1');
				if(!$serviceLookup) throw new RuntimeException('Could not verify the selected service.');
				$serviceLookup->bind_param('i',$id);
				if(!$serviceLookup->execute()) throw new RuntimeException('Could not verify the selected service.');
				$existingServiceFields=$serviceLookup->get_result()->fetch_assoc();
				if(!$existingServiceFields) throw new RuntimeException('Selected service was not found.');
				$sourceLanguageIndex=array_search($sourceLanguage,['en','si','ta'],true);
				if($sourceLanguageIndex===false) throw new RuntimeException('Selected interface language is not supported.');
				$fieldColumns=[
					'label'=>['label_en','label_si','label_ta'],
					'heading'=>['heading_en','heading_si','heading_ta'],
					'content'=>['content_en','content_si','content_ta'],
					'note'=>['note_en','note_si','note_ta']
				];
				foreach($fieldColumns as $field=>$columns){
					$needsTranslation=trim((string)($existingServiceFields[$columns[$sourceLanguageIndex]]??''))!==$sourceFields[$field];
					if(!$needsTranslation&&$sourceFields[$field]!==''){
						foreach(['en','si','ta'] as $languageIndex=>$language){
							if($language!==$sourceLanguage&&trim((string)($existingServiceFields[$columns[$languageIndex]]??''))===''){
								$needsTranslation=true;
								break;
							}
						}
					}
					if(!$needsTranslation) unset($fieldsToTranslate[$field]);
				}
			}
			if($pdfUploadRequested){
				$pdfTitle=$_POST['pdf_title_'.$sourceLanguage]??'';
				if(!is_string($pdfTitle)||trim($pdfTitle)==='') throw new RuntimeException('Enter a PDF title in the selected language.');
				$sourceFields['pdf_title']=trim($pdfTitle);
				$fieldsToTranslate['pdf_title']=$sourceFields['pdf_title'];
			}
			try{
				$translatedFields=home_services_translate_fields($sourceLanguage,$fieldsToTranslate);
			}catch(HomeServiceTranslationException $exception){
				error_log('Home service translation unavailable; using entered text for all languages: '.$exception->getMessage());
				$translatedFields=home_services_untranslated_fields($fieldsToTranslate);
				$translationFallbackUsed=true;
			}
			$labels=[];$headings=[];$contents=[];$notes=[];
			foreach(['en','si','ta'] as $language){
				$labels[$language]=array_key_exists('label',$fieldsToTranslate)?($translatedFields[$language]['label']??''):($existingServiceFields['label_'.$language]??'');
				$headings[$language]=array_key_exists('heading',$fieldsToTranslate)?($translatedFields[$language]['heading']??''):($existingServiceFields['heading_'.$language]??'');
				$contents[$language]=array_key_exists('content',$fieldsToTranslate)?($translatedFields[$language]['content']??''):($existingServiceFields['content_'.$language]??'');
				$notes[$language]=array_key_exists('note',$fieldsToTranslate)?($translatedFields[$language]['note']??''):($existingServiceFields['note_'.$language]??'');
			}
			$sortOrder=max(0,(int)($_POST['sort_order']??0));
			$active=isset($_POST['active'])?1:0;
			$pdfTitles=[];
			$uploadedFile=null;
			if($pdfUploadRequested){
				foreach(['en','si','ta'] as $language) $pdfTitles[$language]=$translatedFields[$language]['pdf_title'];
				$pdfSortOrder=max(0,(int)($_POST['pdf_sort_order']??1));
				$uploadedFile=home_services_save_upload('service_pdf');
				if($uploadedFile===null) throw new RuntimeException('Choose a PDF file to add.');
				$uploadedFilePath=$uploadedFile['file_path'];
			}
			if(!$conn->begin_transaction()) throw new RuntimeException('Could not begin service update.');
			$transactionOpen=true;
			if($id>0){
				$serviceUpdate=$conn->prepare('UPDATE home_documents SET label_en=?,label_si=?,label_ta=?,active=?,sort_order=?,allow_pdf_add=? WHERE id=?');
				if(!$serviceUpdate) throw new RuntimeException('Could not prepare service update.');
				$serviceUpdate->bind_param('sssiiii',$labels['en'],$labels['si'],$labels['ta'],$active,$sortOrder,$allowPdfAdd,$id);
				if(!$serviceUpdate->execute()) throw new RuntimeException('Could not update service labels.');
				$detailUpdate=$conn->prepare('UPDATE home_service_details SET heading_en=?,heading_si=?,heading_ta=?,content_en=?,content_si=?,content_ta=?,note_en=?,note_si=?,note_ta=? WHERE home_document_id=?');
				if(!$detailUpdate) throw new RuntimeException('Could not prepare service details update.');
				$detailUpdate->bind_param('sssssssssi',$headings['en'],$headings['si'],$headings['ta'],$contents['en'],$contents['si'],$contents['ta'],$notes['en'],$notes['si'],$notes['ta'],$id);
				if(!$detailUpdate->execute()) throw new RuntimeException('Could not update service details.');
				if($detailUpdate->affected_rows===0){
					$detailExists=$conn->prepare('SELECT home_document_id FROM home_service_details WHERE home_document_id=? LIMIT 1');
					if(!$detailExists) throw new RuntimeException('Could not verify service details.');
					$detailExists->bind_param('i',$id);
					if(!$detailExists->execute()) throw new RuntimeException('Could not verify service details.');
					if(!$detailExists->get_result()->fetch_assoc()){
						$detailInsert=$conn->prepare('INSERT INTO home_service_details(home_document_id,heading_en,heading_si,heading_ta,content_en,content_si,content_ta,note_en,note_si,note_ta) VALUES(?,?,?,?,?,?,?,?,?,?)');
						if(!$detailInsert) throw new RuntimeException('Could not prepare service details insert.');
						$detailInsert->bind_param('isssssssss',$id,$headings['en'],$headings['si'],$headings['ta'],$contents['en'],$contents['si'],$contents['ta'],$notes['en'],$notes['si'],$notes['ta']);
						if(!$detailInsert->execute()) throw new RuntimeException('Could not add service details.');
					}
				}
			}else{
				$serviceInsert=$conn->prepare('INSERT INTO home_documents(label_en,label_si,label_ta,active,sort_order,allow_pdf_add) VALUES(?,?,?,?,?,?)');
				if(!$serviceInsert) throw new RuntimeException('Could not prepare service insert.');
				$serviceInsert->bind_param('sssiii',$labels['en'],$labels['si'],$labels['ta'],$active,$sortOrder,$allowPdfAdd);
				if(!$serviceInsert->execute()) throw new RuntimeException('Could not add service.');
				$id=(int)$conn->insert_id;
				$detailInsert=$conn->prepare('INSERT INTO home_service_details(home_document_id,heading_en,heading_si,heading_ta,content_en,content_si,content_ta,note_en,note_si,note_ta) VALUES(?,?,?,?,?,?,?,?,?,?)');
				if(!$detailInsert) throw new RuntimeException('Could not prepare service details insert.');
				$detailInsert->bind_param('isssssssss',$id,$headings['en'],$headings['si'],$headings['ta'],$contents['en'],$contents['si'],$contents['ta'],$notes['en'],$notes['si'],$notes['ta']);
				if(!$detailInsert->execute()) throw new RuntimeException('Could not add service details.');
			}
			if($uploadedFile!==null){
				$pdfActive=1;
				$initialPdfInsert=$conn->prepare('INSERT INTO home_service_files(home_document_id,title_en,title_si,title_ta,file_name,file_path,sort_order,active) VALUES(?,?,?,?,?,?,?,?)');
				if(!$initialPdfInsert) throw new RuntimeException('Could not prepare initial service PDF insert.');
				$initialPdfInsert->bind_param('isssssii',$id,$pdfTitles['en'],$pdfTitles['si'],$pdfTitles['ta'],$uploadedFile['file_name'],$uploadedFile['file_path'],$pdfSortOrder,$pdfActive);
				if(!$initialPdfInsert->execute()) throw new RuntimeException('Could not add the initial service PDF.');
			}
			if(!$conn->commit()) throw new RuntimeException('Could not commit service update.');
			$transactionOpen=false;
			$savedStatus=$uploadedFile!==null?'service_with_pdf':'service';
			if($translationFallbackUsed) $_SESSION['home_services_translation_fallback']=true;
			header('Location: home_services.php?edit='.$id.'&saved='.$savedStatus);
			exit;
		}

		if($entity==='file_save'){
			$serviceId=(int)($_POST['service_id']??0);
			$fileId=max(0,(int)($_POST['file_id']??0));
			if($fileId===0) throw new RuntimeException('Add new PDFs using the service form beside the services table.');
			$sourceLanguage=lang();
			$sourceTitle=$_POST['title_'.$sourceLanguage]??'';
			if(!is_string($sourceTitle)||trim($sourceTitle)==='') throw new RuntimeException('Enter a PDF title in the selected language.');
			$sourceTitle=trim($sourceTitle);
			$fileLookup=$conn->prepare('SELECT title_en,title_si,title_ta FROM home_service_files WHERE id=? AND home_document_id=? LIMIT 1');
			if(!$fileLookup) throw new RuntimeException('Could not verify the selected PDF.');
			$fileLookup->bind_param('ii',$fileId,$serviceId);
			if(!$fileLookup->execute()) throw new RuntimeException('Could not verify the selected PDF.');
			$existingFile=$fileLookup->get_result()->fetch_assoc();
			if(!$existingFile) throw new RuntimeException('Selected PDF was not found.');
			$titles=[];
			if($sourceTitle===$existingFile['title_'.$sourceLanguage]){
				foreach(['en','si','ta'] as $language) $titles[$language]=$existingFile['title_'.$language];
			}else{
				try{
					$translatedTitles=home_services_translate_fields($sourceLanguage,['title'=>$sourceTitle]);
				}catch(HomeServiceTranslationException $exception){
					error_log('Home service PDF title translation unavailable; using entered text for all languages: '.$exception->getMessage());
					$translatedTitles=home_services_untranslated_fields(['title'=>$sourceTitle]);
					$translationFallbackUsed=true;
				}
				foreach(['en','si','ta'] as $language) $titles[$language]=$translatedTitles[$language]['title'];
			}
			$sortOrder=max(0,(int)($_POST['sort_order']??0));
			$active=isset($_POST['active'])?1:0;
			$serviceExists=$conn->prepare('SELECT id FROM home_documents WHERE id=? LIMIT 1');
			if(!$serviceExists) throw new RuntimeException('Could not verify the selected service.');
			$serviceExists->bind_param('i',$serviceId);
			if(!$serviceExists->execute()||!$serviceExists->get_result()->fetch_assoc()) throw new RuntimeException('Selected service was not found.');
			$uploadedFile=home_services_save_upload('service_pdf');
			if($uploadedFile!==null) $uploadedFilePath=$uploadedFile['file_path'];
			if($fileId>0){
				if($uploadedFile!==null){
					$fileUpdate=$conn->prepare('UPDATE home_service_files SET title_en=?,title_si=?,title_ta=?,file_name=?,file_path=?,sort_order=?,active=? WHERE id=? AND home_document_id=?');
					if(!$fileUpdate) throw new RuntimeException('Could not prepare PDF update.');
					$fileUpdate->bind_param('sssssiiii',$titles['en'],$titles['si'],$titles['ta'],$uploadedFile['file_name'],$uploadedFile['file_path'],$sortOrder,$active,$fileId,$serviceId);
				}else{
					$fileUpdate=$conn->prepare('UPDATE home_service_files SET title_en=?,title_si=?,title_ta=?,sort_order=?,active=? WHERE id=? AND home_document_id=?');
					if(!$fileUpdate) throw new RuntimeException('Could not prepare PDF update.');
					$fileUpdate->bind_param('sssiiii',$titles['en'],$titles['si'],$titles['ta'],$sortOrder,$active,$fileId,$serviceId);
				}
				if(!$fileUpdate->execute()) throw new RuntimeException('Could not update PDF details.');
			}
			if($translationFallbackUsed) $_SESSION['home_services_translation_fallback']=true;
			header('Location: home_services.php?edit='.$serviceId.'&saved=file');
			exit;
		}

		if($entity==='service_remove'){
			$id=(int)($_POST['id']??0);
			$removeService=$conn->prepare('UPDATE home_documents SET active=0 WHERE id=?');
			if(!$removeService) throw new RuntimeException('Could not prepare service removal.');
			$removeService->bind_param('i',$id);
			if(!$removeService->execute()||$removeService->affected_rows<1) throw new RuntimeException('Could not remove service.');
			header('Location: home_services.php?saved=removed');
			exit;
		}

		if($entity==='file_remove'){
			$serviceId=(int)($_POST['service_id']??0);
			$fileId=(int)($_POST['file_id']??0);
			$removeFile=$conn->prepare('UPDATE home_service_files SET active=0 WHERE id=? AND home_document_id=? AND active=1');
			if(!$removeFile) throw new RuntimeException('Could not prepare PDF removal.');
			$removeFile->bind_param('ii',$fileId,$serviceId);
			if(!$removeFile->execute()||$removeFile->affected_rows<1) throw new RuntimeException('Could not remove PDF.');
			header('Location: home_services.php?edit='.$serviceId.'&saved=file_removed');
			exit;
		}

		throw new RuntimeException('Unknown home service operation.');
	}catch(Throwable $exception){
		if($transactionOpen) $conn->rollback();
		if($uploadedFilePath!==null&&is_file(__DIR__.'/../'.$uploadedFilePath)) unlink(__DIR__.'/../'.$uploadedFilePath);
		error_log('Home service management failed: '.$exception->getMessage());
		$error=$exception instanceof HomeServiceTranslationException?$exception->getMessage():'The change could not be saved. Check the information and try again.';
	}
}

$editId=max(0,(int)($_GET['edit']??0));
$editService=null;$editFiles=[];
if($editId>0){
	$editQuery=$conn->prepare('SELECT d.*,s.heading_en,s.heading_si,s.heading_ta,s.content_en,s.content_si,s.content_ta,s.note_en,s.note_si,s.note_ta FROM home_documents d LEFT JOIN home_service_details s ON s.home_document_id=d.id WHERE d.id=? LIMIT 1');
	if(!$editQuery){
		error_log('Could not prepare home service edit lookup: '.$conn->error);
		http_response_code(503);
		die('Home service editor is temporarily unavailable.');
	}
	$editQuery->bind_param('i',$editId);
	if(!$editQuery->execute()){
		error_log('Could not load home service for editing: '.$editQuery->error);
		http_response_code(503);
		die('Home service editor is temporarily unavailable.');
	}
	$editService=$editQuery->get_result()->fetch_assoc();
	if($editService){
		$fileQuery=$conn->prepare('SELECT * FROM home_service_files WHERE home_document_id=? ORDER BY sort_order,id');
		if(!$fileQuery){
			error_log('Could not prepare home service file list: '.$conn->error);
			http_response_code(503);
			die('Home service files are temporarily unavailable.');
		}
		$fileQuery->bind_param('i',$editId);
		if(!$fileQuery->execute()){
			error_log('Could not load home service files: '.$fileQuery->error);
			http_response_code(503);
			die('Home service files are temporarily unavailable.');
		}
		$editFiles=$fileQuery->get_result()->fetch_all(MYSQLI_ASSOC);
	}
}
$serviceForm=$editService??[
	'label_en'=>'','label_si'=>'','label_ta'=>'',
	'heading_en'=>'','heading_si'=>'','heading_ta'=>'',
	'content_en'=>'','content_si'=>'','content_ta'=>'',
	'note_en'=>'','note_si'=>'','note_ta'=>'',
	'sort_order'=>0,'active'=>1,'allow_pdf_add'=>1
];
$nextPdfOrder=1;
foreach($editFiles as $serviceFile) $nextPdfOrder=max($nextPdfOrder,(int)$serviceFile['sort_order']+1);
$currentLanguage=lang();
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['entity']??'')==='service_save'){
	foreach(['label','heading','content','note'] as $field){
		$value=$_POST[$field.'_'.$currentLanguage]??null;
		if(is_string($value)) $serviceForm[$field.'_'.$currentLanguage]=$value;
	}
	$serviceForm['allow_pdf_add']=isset($_POST['allow_pdf_add'])?1:0;
}
$initialPdfTitleValue='';
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['entity']??'')==='service_save'){
	$value=$_POST['pdf_title_'.$currentLanguage]??null;
	if(is_string($value)) $initialPdfTitleValue=$value;
}
$postedFileId=0;
$postedFileTitleValue=null;
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['entity']??'')==='file_save'){
	$postedFileId=max(0,(int)($_POST['file_id']??0));
	$value=$_POST['title_'.$currentLanguage]??null;
	if(is_string($value)) $postedFileTitleValue=$value;
}
$nextOrderResult=$conn->query('SELECT COALESCE(MAX(sort_order),0)+1 AS next_order FROM home_documents');
$nextOrder=$nextOrderResult?(int)($nextOrderResult->fetch_assoc()['next_order']??1):1;
if(!$editService&&$editId===0)$serviceForm['sort_order']=$nextOrder;
$savedMessages=[
	'service'=>'Service saved and published.',
	'service_with_pdf'=>'Service and PDF saved and published.',
	'file'=>'PDF saved and published.',
	'file_removed'=>'PDF removed from the service.',
	'removed'=>'Service removed from the home page and client dashboard.'
];
$savedMessage=$savedMessages[$_GET['saved']??'']??'';
$translationFallbackMessage='';
if(!empty($_SESSION['home_services_translation_fallback'])){
	unset($_SESSION['home_services_translation_fallback']);
	$translationFallbackMessage='Saved successfully, but automatic translation was unavailable. The entered text is currently shown in every language.';
}
$serviceList=$conn->query('SELECT d.id,d.label_en,d.label_si,d.label_ta,d.active,d.sort_order,(SELECT COUNT(*) FROM home_service_files f WHERE f.home_document_id=d.id AND f.active=1) AS file_count FROM home_documents d ORDER BY d.sort_order,d.id');
if(!$serviceList){
	error_log('Could not load home services for management: '.$conn->error);
	http_response_code(503);
	die('Home services are temporarily unavailable.');
}

$pageStyles=['assets/data-entry.css'];
$pageBodyClass='data-entry-documents';
$title='Home and Client Services';
include __DIR__.'/../includes/header.php';
?>
<div class="page">
	<div class="section-title">
		<div><span class="badge">HOME &amp; CLIENT SERVICES</span><h2>Manage Home Page and Client Dashboard Services</h2><p class="muted">Enter content in the selected interface language. Local AI translates it when available; otherwise the entered text is kept in every language.</p></div>
		<a class="secondary-btn" href="../dashboard.php">← Dashboard</a>
	</div>
	<?php if($savedMessage!==''):?><div class="notice success" role="status"><?=h($savedMessage)?></div><?php endif;?>
	<?php if($translationFallbackMessage!==''):?><div class="notice info" role="status"><?=h($translationFallbackMessage)?></div><?php endif;?>
	<?php if($error!==''):?><div class="notice danger" role="alert"><?=h($error)?></div><?php endif;?>
	<div class="crud-grid">
		<section class="form-card">
			<h3><?=$editService?'Edit service':'Add service'?></h3>
			<form method="post" enctype="multipart/form-data">
				<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
				<input type="hidden" name="entity" value="service_save">
				<input type="hidden" name="id" value="<?=(int)($editService['id']??0)?>">
				<label for="label_<?=$currentLanguage?>">Button label</label>
				<input id="label_<?=$currentLanguage?>" name="label_<?=$currentLanguage?>" value="<?=h($serviceForm['label_'.$currentLanguage]??'')?>" maxlength="200" required>
				<hr>
				<label for="heading_<?=$currentLanguage?>">Card heading</label>
				<input id="heading_<?=$currentLanguage?>" name="heading_<?=$currentLanguage?>" value="<?=h($serviceForm['heading_'.$currentLanguage]??'')?>" maxlength="255" required>
				<label for="content_<?=$currentLanguage?>">Card content <span class="muted">(line breaks are shown on the page)</span></label>
				<textarea id="content_<?=$currentLanguage?>" name="content_<?=$currentLanguage?>" rows="5"><?=h($serviceForm['content_'.$currentLanguage]??'')?></textarea>
				<label for="note_<?=$currentLanguage?>">Optional note</label>
				<textarea id="note_<?=$currentLanguage?>" name="note_<?=$currentLanguage?>" rows="2"><?=h($serviceForm['note_'.$currentLanguage]??'')?></textarea>
				<?php if((int)($serviceForm['allow_pdf_add']??1)===1):?>
					<details class="home-service-initial-pdf" open>
						<summary>Add a PDF document (optional)</summary>
						<p class="muted">Attach a new PDF here when saving this service. Existing PDFs can be edited below.</p>
						<label for="pdf_title_<?=$currentLanguage?>">PDF title</label>
						<input id="pdf_title_<?=$currentLanguage?>" name="pdf_title_<?=$currentLanguage?>" value="<?=h($initialPdfTitleValue)?>" maxlength="200" data-initial-pdf-title>
						<label for="service-pdf-upload">PDF document</label>
						<div class="home-service-pdf-picker">
							<input class="home-service-pdf-input" id="service-pdf-upload" type="file" name="service_pdf" accept="application/pdf,.pdf">
							<label class="primary-btn home-service-pdf-button" for="service-pdf-upload">Choose PDF</label>
							<span class="muted" data-pdf-name>No PDF selected</span>
						</div>
						<label for="initial-pdf-sort-order">PDF display order</label>
						<input id="initial-pdf-sort-order" type="number" name="pdf_sort_order" min="0" value="<?=$nextPdfOrder?>">
					</details>
				<?php endif;?>
				<label for="sort_order">Display order</label>
				<input id="sort_order" type="number" name="sort_order" min="0" value="<?=(int)($serviceForm['sort_order']??$nextOrder)?>" required>
				<label class="choice-options"><input type="checkbox" name="active" value="1" <?=!isset($serviceForm['active'])||(int)$serviceForm['active']===1?'checked':''?>> Show on the home page and client dashboard</label>
				<label class="choice-options"><input type="checkbox" name="allow_pdf_add" value="1" <?=(int)($serviceForm['allow_pdf_add']??1)===1?'checked':''?>> Allow adding PDF documents for this service</label>
				<button class="primary-btn" type="submit">Save service</button>
			</form>
		</section>
		<section class="table-wrap">
			<table class="table">
				<thead><tr><th>Service</th><th>PDFs</th><th>Visibility</th><th>Actions</th></tr></thead>
				<tbody>
					<?php while($serviceRow=$serviceList->fetch_assoc()):?>
						<tr>
							<td><?=h($serviceRow['label_'.$currentLanguage])?></td>
							<td><?=(int)$serviceRow['file_count']?></td>
							<td><?=(int)$serviceRow['active']===1?'Visible':'Hidden'?></td>
							<td>
								<a class="table-link" href="?edit=<?=(int)$serviceRow['id']?>">Edit</a>
								<?php if((int)$serviceRow['active']===1):?>
									<form method="post" class="inline-form" onsubmit="return confirm('Remove this service from the home page and client dashboard?')">
										<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
										<input type="hidden" name="entity" value="service_remove">
										<input type="hidden" name="id" value="<?=(int)$serviceRow['id']?>">
										<button class="link-danger" type="submit">Remove</button>
									</form>
								<?php endif;?>
							</td>
						</tr>
					<?php endwhile;?>
				</tbody>
			</table>
		</section>
	</div>
	<?php if($editService):?>
		<section class="card" style="margin-top:24px;padding:24px">
			<h3>PDFs for <?=h($editService['label_'.$currentLanguage])?></h3>
			<p class="muted">Edit, reorder, hide, or replace existing PDFs here. Add new PDFs using the service form beside the table.</p>
			<?php foreach($editFiles as $serviceFile):?>
				<article class="form-card" style="margin:16px 0">
					<h4><?=h($serviceFile['title_'.$currentLanguage])?> <?=((int)$serviceFile['active']===1)?'':'(Hidden)'?></h4>
					<p><a class="table-link" href="../<?=h($serviceFile['file_path'])?>" target="_blank" rel="noopener noreferrer">Open current PDF</a></p>
					<form method="post" enctype="multipart/form-data">
						<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
						<input type="hidden" name="entity" value="file_save">
						<input type="hidden" name="service_id" value="<?=(int)$editService['id']?>">
						<input type="hidden" name="file_id" value="<?=(int)$serviceFile['id']?>">
						<label for="title-<?=(int)$serviceFile['id']?>">PDF title</label>
						<input id="title-<?=(int)$serviceFile['id']?>" name="title_<?=$currentLanguage?>" value="<?=h($postedFileId===(int)$serviceFile['id']&&$postedFileTitleValue!==null?$postedFileTitleValue:$serviceFile['title_'.$currentLanguage])?>" maxlength="200" required>
						<label>Replace PDF (leave empty to keep current file)</label>
						<div class="home-service-pdf-picker">
							<input class="home-service-pdf-input" id="replace-service-pdf-<?=(int)$serviceFile['id']?>" type="file" name="service_pdf" accept="application/pdf,.pdf">
							<label class="primary-btn home-service-pdf-button" for="replace-service-pdf-<?=(int)$serviceFile['id']?>">Choose PDF</label>
							<span class="muted" data-pdf-name>No PDF selected</span>
						</div>
						<label>Display order</label>
						<input type="number" name="sort_order" min="0" value="<?=(int)$serviceFile['sort_order']?>" required>
						<label class="choice-options"><input type="checkbox" name="active" value="1" <?=(int)$serviceFile['active']===1?'checked':''?>> Show this PDF</label>
						<button class="primary-btn" type="submit">Save PDF</button>
					</form>
					<?php if((int)$serviceFile['active']===1):?>
						<form method="post" onsubmit="return confirm('Remove this PDF from the service page?')">
							<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
							<input type="hidden" name="entity" value="file_remove">
							<input type="hidden" name="service_id" value="<?=(int)$editService['id']?>">
							<input type="hidden" name="file_id" value="<?=(int)$serviceFile['id']?>">
							<button class="link-danger" type="submit">Remove PDF</button>
						</form>
					<?php endif;?>
				</article>
			<?php endforeach;?>
		</section>
	<?php endif;?>
</div>
	<script>
	document.querySelectorAll('.home-service-pdf-input').forEach(function(input){
		input.addEventListener('change',function(){
			var nameElement=input.parentElement.querySelector('[data-pdf-name]');
			var hasFile=input.files.length>0;
			if(nameElement) nameElement.textContent=hasFile?input.files[0].name:'No PDF selected';
			if(input.id==='service-pdf-upload'){
				document.querySelectorAll('[data-initial-pdf-title]').forEach(function(titleInput){
					titleInput.required=hasFile;
				});
			}
		});
	});
	</script>
<?php include __DIR__.'/../includes/footer.php'; ?>
