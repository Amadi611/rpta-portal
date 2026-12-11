<?php
require_once __DIR__.'/../config.php';
require_login();
if(!can_manage_home_services()) redirect('../dashboard.php');

if(empty($_SESSION['home_services_csrf'])) $_SESSION['home_services_csrf']=bin2hex(random_bytes(32));
$csrfToken=$_SESSION['home_services_csrf'];
$error='';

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
	try{
		$postedToken=$_POST['csrf_token']??'';
		if(!is_string($postedToken)||!hash_equals($csrfToken,$postedToken)) throw new RuntimeException('Invalid form token.');
		$entity=$_POST['entity']??'';

		if($entity==='service_save'){
			$id=max(0,(int)($_POST['id']??0));
			$labels=[];$headings=[];$contents=[];$notes=[];
			foreach(['en','si','ta'] as $language){
				$labels[$language]=trim((string)($_POST['label_'.$language]??''));
				$headings[$language]=trim((string)($_POST['heading_'.$language]??''));
				$contents[$language]=trim((string)($_POST['content_'.$language]??''));
				$notes[$language]=trim((string)($_POST['note_'.$language]??''));
				if($labels[$language]===''||$headings[$language]==='') throw new RuntimeException('Service titles and card headings are required in all languages.');
			}
			$sortOrder=max(0,(int)($_POST['sort_order']??0));
			$active=isset($_POST['active'])?1:0;
			if(!$conn->begin_transaction()) throw new RuntimeException('Could not begin service update.');
			$transactionOpen=true;
			if($id>0){
				$serviceUpdate=$conn->prepare('UPDATE home_documents SET label_en=?,label_si=?,label_ta=?,active=?,sort_order=? WHERE id=?');
				if(!$serviceUpdate) throw new RuntimeException('Could not prepare service update.');
				$serviceUpdate->bind_param('sssiii',$labels['en'],$labels['si'],$labels['ta'],$active,$sortOrder,$id);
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
				$serviceInsert=$conn->prepare('INSERT INTO home_documents(label_en,label_si,label_ta,active,sort_order) VALUES(?,?,?,?,?)');
				if(!$serviceInsert) throw new RuntimeException('Could not prepare service insert.');
				$serviceInsert->bind_param('sssii',$labels['en'],$labels['si'],$labels['ta'],$active,$sortOrder);
				if(!$serviceInsert->execute()) throw new RuntimeException('Could not add service.');
				$id=(int)$conn->insert_id;
				$detailInsert=$conn->prepare('INSERT INTO home_service_details(home_document_id,heading_en,heading_si,heading_ta,content_en,content_si,content_ta,note_en,note_si,note_ta) VALUES(?,?,?,?,?,?,?,?,?,?)');
				if(!$detailInsert) throw new RuntimeException('Could not prepare service details insert.');
				$detailInsert->bind_param('isssssssss',$id,$headings['en'],$headings['si'],$headings['ta'],$contents['en'],$contents['si'],$contents['ta'],$notes['en'],$notes['si'],$notes['ta']);
				if(!$detailInsert->execute()) throw new RuntimeException('Could not add service details.');
			}
			if(!$conn->commit()) throw new RuntimeException('Could not commit service update.');
			$transactionOpen=false;
			header('Location: home_services.php?edit='.$id.'&saved=service');
			exit;
		}

		if($entity==='file_save'){
			$serviceId=(int)($_POST['service_id']??0);
			$fileId=max(0,(int)($_POST['file_id']??0));
			$titles=[];foreach(['en','si','ta'] as $language){$titles[$language]=trim((string)($_POST['title_'.$language]??''));if($titles[$language]==='')throw new RuntimeException('PDF titles are required in all languages.');}
			$sortOrder=max(0,(int)($_POST['sort_order']??0));
			$active=isset($_POST['active'])?1:0;
			$serviceExists=$conn->prepare('SELECT id FROM home_documents WHERE id=? LIMIT 1');
			if(!$serviceExists) throw new RuntimeException('Could not verify the selected service.');
			$serviceExists->bind_param('i',$serviceId);
			if(!$serviceExists->execute()||!$serviceExists->get_result()->fetch_assoc()) throw new RuntimeException('Selected service was not found.');
			$uploadedFile=home_services_save_upload('service_pdf');
			if($uploadedFile!==null) $uploadedFilePath=$uploadedFile['file_path'];
			if($fileId>0){
				$fileExists=$conn->prepare('SELECT id FROM home_service_files WHERE id=? AND home_document_id=? LIMIT 1');
				if(!$fileExists) throw new RuntimeException('Could not verify the selected PDF.');
				$fileExists->bind_param('ii',$fileId,$serviceId);
				if(!$fileExists->execute()||!$fileExists->get_result()->fetch_assoc()) throw new RuntimeException('Selected PDF was not found.');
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
			}else{
				if($uploadedFile===null) throw new RuntimeException('Choose a PDF file to add.');
				$fileInsert=$conn->prepare('INSERT INTO home_service_files(home_document_id,title_en,title_si,title_ta,file_name,file_path,sort_order,active) VALUES(?,?,?,?,?,?,?,?)');
				if(!$fileInsert) throw new RuntimeException('Could not prepare PDF insert.');
				$fileInsert->bind_param('isssssii',$serviceId,$titles['en'],$titles['si'],$titles['ta'],$uploadedFile['file_name'],$uploadedFile['file_path'],$sortOrder,$active);
				if(!$fileInsert->execute()) throw new RuntimeException('Could not add PDF.');
			}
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
		$error='The change could not be saved. Check the information and try again.';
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
	'sort_order'=>0,'active'=>1
];
$nextOrderResult=$conn->query('SELECT COALESCE(MAX(sort_order),0)+1 AS next_order FROM home_documents');
$nextOrder=$nextOrderResult?(int)($nextOrderResult->fetch_assoc()['next_order']??1):1;
if(!$editService&&$editId===0)$serviceForm['sort_order']=$nextOrder;
$languageLabels=['en'=>'English','si'=>'Sinhala','ta'=>'Tamil'];
$savedMessages=[
	'service'=>'Service saved and published.',
	'file'=>'PDF saved and published.',
	'file_removed'=>'PDF removed from the service.',
	'removed'=>'Service removed from the home page and client dashboard.'
];
$savedMessage=$savedMessages[$_GET['saved']??'']??'';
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
		<div><span class="badge">HOME &amp; CLIENT SERVICES</span><h2>Manage Home Page and Client Dashboard Services</h2><p class="muted">Changes to service titles, cards, visibility, order, and PDFs are published immediately in all three languages.</p></div>
		<a class="secondary-btn" href="../dashboard.php">← Dashboard</a>
	</div>
	<?php if($savedMessage!==''):?><div class="notice success" role="status"><?=h($savedMessage)?></div><?php endif;?>
	<?php if($error!==''):?><div class="notice danger" role="alert"><?=h($error)?></div><?php endif;?>
	<div class="crud-grid">
		<section class="form-card">
			<h3><?=$editService?'Edit service':'Add service'?></h3>
			<form method="post">
				<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
				<input type="hidden" name="entity" value="service_save">
				<input type="hidden" name="id" value="<?=(int)($editService['id']??0)?>">
				<?php foreach(['en','si','ta'] as $language):?>
					<label for="label_<?=$language?>"><?=$languageLabels[$language]?> button label</label>
					<input id="label_<?=$language?>" name="label_<?=$language?>" value="<?=h($serviceForm['label_'.$language]??'')?>" maxlength="200" required>
				<?php endforeach;?>
				<hr>
				<?php foreach(['en','si','ta'] as $language):?>
					<label for="heading_<?=$language?>"><?=$languageLabels[$language]?> card heading</label>
					<input id="heading_<?=$language?>" name="heading_<?=$language?>" value="<?=h($serviceForm['heading_'.$language]??'')?>" maxlength="255" required>
					<label for="content_<?=$language?>"><?=$languageLabels[$language]?> card content <span class="muted">(line breaks are shown on the page)</span></label>
					<textarea id="content_<?=$language?>" name="content_<?=$language?>" rows="5"><?=h($serviceForm['content_'.$language]??'')?></textarea>
					<label for="note_<?=$language?>"><?=$languageLabels[$language]?> optional note</label>
					<textarea id="note_<?=$language?>" name="note_<?=$language?>" rows="2"><?=h($serviceForm['note_'.$language]??'')?></textarea>
				<?php endforeach;?>
				<label for="sort_order">Display order</label>
				<input id="sort_order" type="number" name="sort_order" min="0" value="<?=(int)($serviceForm['sort_order']??$nextOrder)?>" required>
				<label class="choice-options"><input type="checkbox" name="active" value="1" <?=!isset($serviceForm['active'])||(int)$serviceForm['active']===1?'checked':''?>> Show on the home page and client dashboard</label>
				<button class="primary-btn" type="submit">Save service</button>
			</form>
		</section>
		<section class="table-wrap">
			<table class="table">
				<thead><tr><th>English service</th><th>Sinhala</th><th>Tamil</th><th>PDFs</th><th>Visibility</th><th>Actions</th></tr></thead>
				<tbody>
					<?php while($serviceRow=$serviceList->fetch_assoc()):?>
						<tr>
							<td><?=h($serviceRow['label_en'])?></td>
							<td><?=h($serviceRow['label_si'])?></td>
							<td><?=h($serviceRow['label_ta'])?></td>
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
			<h3>PDFs for <?=h($editService['label_en'])?></h3>
			<p class="muted">Add, edit, reorder, hide, or replace the PDFs shown on this service page.</p>
			<?php foreach($editFiles as $serviceFile):?>
				<article class="form-card" style="margin:16px 0">
					<h4><?=h($serviceFile['title_en'])?> <?=((int)$serviceFile['active']===1)?'':'(Hidden)'?></h4>
					<p><a class="table-link" href="../<?=h($serviceFile['file_path'])?>" target="_blank" rel="noopener noreferrer">Open current PDF</a></p>
					<form method="post" enctype="multipart/form-data">
						<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
						<input type="hidden" name="entity" value="file_save">
						<input type="hidden" name="service_id" value="<?=(int)$editService['id']?>">
						<input type="hidden" name="file_id" value="<?=(int)$serviceFile['id']?>">
						<?php foreach(['en','si','ta'] as $language):?>
							<label><?=$languageLabels[$language]?> PDF title</label>
							<input name="title_<?=$language?>" value="<?=h($serviceFile['title_'.$language])?>" maxlength="200" required>
						<?php endforeach;?>
						<label>Replace PDF (leave empty to keep current file)</label>
						<input type="file" name="service_pdf" accept="application/pdf,.pdf">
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
			<article class="form-card">
				<h4>Add a PDF</h4>
				<form method="post" enctype="multipart/form-data">
					<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
					<input type="hidden" name="entity" value="file_save">
					<input type="hidden" name="service_id" value="<?=(int)$editService['id']?>">
					<input type="hidden" name="file_id" value="0">
					<?php foreach(['en','si','ta'] as $language):?>
						<label><?=$languageLabels[$language]?> PDF title</label>
						<input name="title_<?=$language?>" maxlength="200" required>
					<?php endforeach;?>
					<label>PDF file</label>
					<input type="file" name="service_pdf" accept="application/pdf,.pdf" required>
					<label>Display order</label>
					<input type="number" name="sort_order" min="0" value="<?=count($editFiles)+1?>" required>
					<label class="choice-options"><input type="checkbox" name="active" value="1" checked> Show this PDF</label>
					<button class="primary-btn" type="submit">Add PDF</button>
				</form>
			</article>
		</section>
	<?php endif;?>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
