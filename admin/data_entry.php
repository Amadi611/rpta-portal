<?php
require_once __DIR__.'/../config.php'; require_login();
$tab=$_GET['tab']??'services';
$canManageOperationalData=in_array(role(),['data_entry','super_admin'],true);
$canManageDocuments=in_array(role(),['admin','data_entry','super_admin'],true);
$canManageHomeDocuments=in_array(role(),['data_entry','super_admin'],true);
$homeDocumentLabelCopy=[
 'en'=>['en'=>'English label','si'=>'Sinhala label','ta'=>'Tamil label'],
 'si'=>['en'=>'ඉංග්‍රීසි ලේබලය','si'=>'සිංහල ලේබලය','ta'=>'දෙමළ ලේබලය'],
 'ta'=>['en'=>'ஆங்கில லேபிள்','si'=>'சிங்கள லேபிள்','ta'=>'தமிழ் லேபிள்']
][lang()];
if(!in_array($tab,['services','vehicles','stands','faqs','home_documents','documents'],true)) $tab='services';
if(!$canManageOperationalData && !(($canManageDocuments && $tab==='documents') || ($canManageHomeDocuments && $tab==='home_documents'))) redirect('dashboard.php');
$msg='';$err='';
function go_tab($t){header('Location: data_entry.php?tab='.urlencode($t));exit;}
function data_entry_save_uploaded_pdf($fieldName){
 $upload=$_FILES[$fieldName]??null;
 if(!$upload || $upload['error']===UPLOAD_ERR_NO_FILE) return null;
 if($upload['error']!==UPLOAD_ERR_OK || $upload['size']>10485760 || strtolower(pathinfo($upload['name'],PATHINFO_EXTENSION))!=='pdf') throw new RuntimeException('document upload');
 $fileInfo=new finfo(FILEINFO_MIME_TYPE);
 if($fileInfo->file($upload['tmp_name'])!=='application/pdf') throw new RuntimeException('document type');
 $directory=realpath(__DIR__.'/../documents');
 if($directory===false) throw new RuntimeException('document directory');
 $fileName='document_'.bin2hex(random_bytes(8)).'.pdf';
 if(!move_uploaded_file($upload['tmp_name'],$directory.DIRECTORY_SEPARATOR.$fileName)) throw new RuntimeException('document move');
 return ['file_name'=>$fileName,'file_path'=>'documents/'.$fileName];
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 $entity=$_POST['entity']??'';$op=$_POST['op']??'save';$id=(int)($_POST['id']??0);
 try{
  if($entity==='documents'){
    if(!$canManageDocuments || $tab!=='documents') throw new RuntimeException('document access');
    $titleEn=trim($_POST['title_en']??'');$titleSi=trim($_POST['title_si']??'');$active=isset($_POST['active'])?1:0;
    if($titleEn==='' || $titleSi==='') throw new RuntimeException('document title');
    $uploadedFile=data_entry_save_uploaded_pdf('document_file');
    $newFileName=$uploadedFile['file_name']??null;$newFilePath=$uploadedFile['file_path']??null;
    if($id){
      if($newFileName!==null){$s=$conn->prepare('UPDATE documents SET title_en=?,title_si=?,file_name=?,file_path=?,active=? WHERE id=?');$s->bind_param('ssssii',$titleEn,$titleSi,$newFileName,$newFilePath,$active,$id);}
      else{$s=$conn->prepare('UPDATE documents SET title_en=?,title_si=?,active=? WHERE id=?');$s->bind_param('ssii',$titleEn,$titleSi,$active,$id);}
    }else{
      if($newFileName===null) throw new RuntimeException('document file required');
      $s=$conn->prepare('INSERT INTO documents(title_en,title_si,file_name,file_path,active) VALUES(?,?,?,?,?)');
      $s->bind_param('ssssi',$titleEn,$titleSi,$newFileName,$newFilePath,$active);
    }
    if(!$s || !$s->execute()) throw new RuntimeException('document save');$msg='Document saved.';$tab='documents';
  }
  elseif($entity==='home_documents'){
    if(!$canManageHomeDocuments || $tab!=='home_documents') throw new RuntimeException('home document access');
    $labelEn=trim($_POST['label_en']??'');$labelSi=trim($_POST['label_si']??'');$labelTa=trim($_POST['label_ta']??'');
    $active=isset($_POST['active'])?1:0;$sortOrder=max(0,(int)($_POST['sort_order']??0));
    if($labelEn==='' || $labelSi==='' || $labelTa==='') throw new RuntimeException('home document labels');
    $uploadedFile=data_entry_save_uploaded_pdf('document_file');
    $newFileName=$uploadedFile['file_name']??null;$newFilePath=$uploadedFile['file_path']??null;
    if($id){
      if($newFileName!==null){$s=$conn->prepare('UPDATE home_documents SET label_en=?,label_si=?,label_ta=?,file_name=?,file_path=?,active=?,sort_order=? WHERE id=?');$s->bind_param('sssssiii',$labelEn,$labelSi,$labelTa,$newFileName,$newFilePath,$active,$sortOrder,$id);}
      else{$s=$conn->prepare('UPDATE home_documents SET label_en=?,label_si=?,label_ta=?,active=?,sort_order=? WHERE id=?');$s->bind_param('sssiii',$labelEn,$labelSi,$labelTa,$active,$sortOrder,$id);}
    }else{
      $s=$conn->prepare('INSERT INTO home_documents(label_en,label_si,label_ta,file_name,file_path,active,sort_order) VALUES(?,?,?,?,?,?,?)');
      $s->bind_param('sssssii',$labelEn,$labelSi,$labelTa,$newFileName,$newFilePath,$active,$sortOrder);
    }
    if(!$s || !$s->execute()) throw new RuntimeException('home document save');$msg='Home page document saved.';$tab='home_documents';
  }
  elseif($entity==='services'){ $en=trim($_POST['name_en']??'');$si=trim($_POST['name_si']??'');$cat=trim($_POST['category']??'');if($id){$s=$conn->prepare('UPDATE services SET name_en=?,name_si=?,category=? WHERE id=?');$s->bind_param('sssi',$en,$si,$cat,$id);}else{$s=$conn->prepare('INSERT INTO services(name_en,name_si,category) VALUES(?,?,?)');$s->bind_param('sss',$en,$si,$cat);}if(!$s || !$s->execute()) throw new RuntimeException('service');$msg='Service saved.';$tab='services';}
  elseif($entity==='vehicles'){ $type=trim($_POST['vehicle_type']??'');$reg=trim($_POST['registration_no']??'');$opn=trim($_POST['operator_name']??'');$route=trim($_POST['route']??'');if($id){$s=$conn->prepare('UPDATE vehicles SET vehicle_type=?,registration_no=?,operator_name=?,route=? WHERE id=?');$s->bind_param('ssssi',$type,$reg,$opn,$route,$id);}else{$s=$conn->prepare('INSERT INTO vehicles(vehicle_type,registration_no,operator_name,route) VALUES(?,?,?,?)');$s->bind_param('ssss',$type,$reg,$opn,$route);}if(!$s || !$s->execute()) throw new RuntimeException('vehicle');$msg='Vehicle saved.';$tab='vehicles';}
  elseif($entity==='stands'){ $name=trim($_POST['name']??'');$district=trim($_POST['district']??'');$address=trim($_POST['address']??'');if($id){$s=$conn->prepare('UPDATE bus_stands SET name=?,district=?,address=? WHERE id=?');$s->bind_param('sssi',$name,$district,$address,$id);}else{$s=$conn->prepare('INSERT INTO bus_stands(name,district,address) VALUES(?,?,?)');$s->bind_param('sss',$name,$district,$address);}if(!$s || !$s->execute()) throw new RuntimeException('stand');$msg='Bus stand saved.';$tab='stands';}
  elseif($entity==='faqs'){ $intent=trim($_POST['intent']??'');$q=trim($_POST['question']??'');$a=trim($_POST['answer']??'');$language=$_POST['language']??'en';if($id){$s=$conn->prepare('UPDATE faqs SET intent=?,question=?,answer=?,language=? WHERE id=?');$s->bind_param('ssssi',$intent,$q,$a,$language,$id);}else{$s=$conn->prepare('INSERT INTO faqs(intent,question,answer,language) VALUES(?,?,?,?)');$s->bind_param('ssss',$intent,$q,$a,$language);}if(!$s || !$s->execute()) throw new RuntimeException('faq');$msg='FAQ saved.';$tab='faqs';}
  elseif($entity==='delete'){
    $type=$_POST['type']??'';
    if($type==='documents' && $canManageDocuments && $tab==='documents'){$s=$conn->prepare('UPDATE documents SET active=0 WHERE id=?');$s->bind_param('i',$id);if(!$s || !$s->execute()) throw new RuntimeException('document disable');$msg='Document removed from the client list.';$tab='documents';}
    elseif($type==='home_documents' && $canManageHomeDocuments && $tab==='home_documents'){$s=$conn->prepare('UPDATE home_documents SET active=0 WHERE id=?');$s->bind_param('i',$id);if(!$s || !$s->execute()) throw new RuntimeException('home document disable');$msg='Home page document removed.';$tab='home_documents';}
    else{$map=['services'=>'services','vehicles'=>'vehicles','stands'=>'bus_stands','faqs'=>'faqs'];if(isset($map[$type])){$s=$conn->prepare('DELETE FROM '.$map[$type].' WHERE id=?');$s->bind_param('i',$id);if(!$s || !$s->execute()) throw new RuntimeException('delete');$msg='Record deleted.';$tab=$type;}}
  }
 }catch(Throwable $e){error_log('Data entry operation failed: '.$e->getMessage());$err='Could not save this record. Please check the fields and try again.';}
}
$editId=(int)($_GET['edit']??0);$editRow=null;if($editId){$table=$tab==='services'?'services':($tab==='vehicles'?'vehicles':($tab==='stands'?'bus_stands':($tab==='documents'?'documents':($tab==='home_documents'?'home_documents':'faqs'))));$q=$conn->prepare('SELECT * FROM '.$table.' WHERE id=?'); if($q){$q->bind_param('i',$editId);$q->execute();$editRow=$q->get_result()->fetch_assoc();}}
$pageStyles=['assets/data-entry.css'];$pageBodyClass=in_array($tab,['documents','home_documents'],true)?'data-entry-documents':($tab==='faqs'?'data-entry-faqs':($tab==='services'?'data-entry-services':($tab==='stands'?'data-entry-stands':'')));$title='Data Entry Management';include '../includes/header.php';
?>
<div class="page"><div class="section-title"><div><span class="badge">DATA ENTRY</span><h2>Data Entry Management / දත්ත කළමනාකරණය</h2><p class="muted">Enter, edit and delete operational data.</p></div><a class="secondary-btn" href="../dashboard.php">← Dashboard</a></div>
<?php if($msg):?><div class="notice success"><?=h($msg)?></div><?php endif;?><?php if($err):?><div class="notice danger"><?=h($err)?></div><?php endif;?>
<div class="tabs"><?php if($canManageOperationalData):?><a class="<?= $tab==='services'?'active':''?>" href="?tab=services">Services</a><a class="<?= $tab==='vehicles'?'active':''?>" href="?tab=vehicles">Vehicles</a><a class="<?= $tab==='stands'?'active':''?>" href="?tab=stands">Bus Stands</a><a class="<?= $tab==='faqs'?'active':''?>" href="?tab=faqs">FAQ / AI</a><?php endif;?><?php if($canManageHomeDocuments):?><a class="<?= $tab==='home_documents'?'active':''?>" href="?tab=home_documents">Home Page Documents</a><?php endif;?><a class="<?= $tab==='documents'?'active':''?>" href="?tab=documents">Documents Section</a></div>
<script>
document.addEventListener('submit', (event) => {
	const form = event.target;
	if (!(form instanceof HTMLFormElement) || !form.matches('.crud-grid .table td:last-child form.inline-form')) return;
	const type = form.querySelector('input[name="type"]')?.value;
	const message = type === 'documents' || type === 'home_documents'
		? 'Remove this document from the client list?'
		: 'Delete this record? This action cannot be undone.';
	if (!window.confirm(message)) event.preventDefault();
});
</script>
<?php if($tab==='services'):?><div class="crud-grid"><div class="form-card"><h3><?= $editRow?"Edit Service":"Add Service" ?></h3><form method="post"><input type="hidden" name="entity" value="services"><input type="hidden" name="id" value="<?= (int)($editRow["id"]??0) ?>"><label>English name</label><input name="name_en" value="<?=h($editRow["name_en"]??"")?>" required><label>Sinhala name</label><input name="name_si" value="<?=h($editRow["name_si"]??"")?>" required><label>Category</label><input name="category" value="<?=h($editRow["category"]??"")?>" required><button class="primary-btn">Save Service</button></form></div><div class="table-wrap"><table class="table"><tr><th>ID</th><th>English</th><th>Sinhala</th><th>Category</th><th>Action</th></tr><?php $rs=$conn->query('SELECT * FROM services ORDER BY id DESC');while($x=$rs->fetch_assoc()):?><tr><td><?=$x['id']?></td><td><?=h($x['name_en'])?></td><td><?=h($x['name_si'])?></td><td><?=h($x['category'])?></td><td><a class="table-link" href="?tab=services&edit=<?=$x['id']?>">Edit</a> <form class="inline-form" method="post"><input type="hidden" name="entity" value="delete"><input type="hidden" name="type" value="services"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="link-danger">Delete</button></form></td></tr><?php endwhile;?></table></div></div>
<?php elseif($tab==='vehicles'):?>
<div class="crud-grid vehicle-management">
	<div class="form-card">
		<h3><?= $editRow?"Edit Vehicle":"Add Vehicle" ?></h3>
		<form class="vehicle-form" method="post">
			<input type="hidden" name="entity" value="vehicles">
			<input type="hidden" name="id" value="<?= (int)($editRow["id"]??0) ?>">
			<label>Vehicle type</label><input name="vehicle_type" value="<?=h($editRow["vehicle_type"]??"")?>" required>
			<label>Registration number</label><input name="registration_no" value="<?=h($editRow["registration_no"]??"")?>" required>
			<label>Operator</label><input name="operator_name" value="<?=h($editRow["operator_name"]??"")?>">
			<label>Route</label><input name="route" value="<?=h($editRow["route"]??"")?>">
			<button class="primary-btn vehicle-save-btn" type="submit">Save Vehicle</button>
		</form>
	</div>
	<div class="table-wrap vehicle-table-wrap">
		<table class="table">
			<thead><tr><th>Type</th><th>Reg. No.</th><th>Operator</th><th>Route</th><th>Action</th></tr></thead>
			<tbody><?php $rs=$conn->query('SELECT * FROM vehicles ORDER BY id DESC');while($x=$rs->fetch_assoc()):?>
			<tr>
				<td><?=h($x['vehicle_type'])?></td><td><?=h($x['registration_no'])?></td><td><?=h($x['operator_name'])?></td><td><?=h($x['route'])?></td>
				<td class="vehicle-table-actions">
					<a class="table-link" href="?tab=vehicles&amp;edit=<?=(int)$x['id']?>">Edit</a>
					<form class="inline-form vehicle-delete-form" method="post">
						<input type="hidden" name="entity" value="delete">
						<input type="hidden" name="type" value="vehicles">
						<input type="hidden" name="id" value="<?=(int)$x['id']?>">
						<button class="link-danger vehicle-action vehicle-action-delete" type="submit">Delete</button>
					</form>
				</td>
			</tr>
			<?php endwhile;?></tbody>
		</table>
	</div>
</div>
<?php elseif($tab==='stands'):?><div class="crud-grid"><div class="form-card"><h3><?= $editRow?"Edit Bus Stand":"Add Bus Stand" ?></h3><form method="post"><input type="hidden" name="entity" value="stands"><input type="hidden" name="id" value="<?= (int)($editRow["id"]??0) ?>"><label>Bus stand name</label><input name="name" value="<?=h($editRow["name"]??"")?>" required><label>District</label><select name="district" required><option <?=($editRow["district"]??"")==="Galle"?"selected":""?>>Galle</option><option <?=($editRow["district"]??"")==="Matara"?"selected":""?>>Matara</option><option <?=($editRow["district"]??"")==="Hambantota"?"selected":""?>>Hambantota</option></select><label>Address / details</label><input name="address" value="<?=h($editRow["address"]??"")?>"><button class="primary-btn">Save Bus Stand</button></form></div><div class="table-wrap"><table class="table"><tr><th>Name</th><th>District</th><th>Details</th><th>Action</th></tr><?php $rs=$conn->query('SELECT * FROM bus_stands ORDER BY id DESC');while($x=$rs->fetch_assoc()):?><tr><td><?=h($x['name'])?></td><td><?=h($x['district'])?></td><td><?=h($x['address'])?></td><td><a class="table-link" href="?tab=stands&edit=<?=$x['id']?>">Edit</a> <form class="inline-form" method="post"><input type="hidden" name="entity" value="delete"><input type="hidden" name="type" value="stands"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="link-danger">Delete</button></form></td></tr><?php endwhile;?></table></div></div>
<?php elseif($tab==='home_documents'):?>
<div class="crud-grid">
	<div class="form-card">
		<h3><?= $editRow?'Edit Home Page Document':'Add Home Page Document' ?></h3>
		<p class="muted">These entries appear in the home-page guide and the client dashboard guide, not in the Documents section.</p>
		<form method="post" enctype="multipart/form-data">
			<input type="hidden" name="entity" value="home_documents">
			<input type="hidden" name="id" value="<?=(int)($editRow['id']??0)?>">
			<label><?=h($homeDocumentLabelCopy['en'])?></label><input name="label_en" value="<?=h($editRow['label_en']??'')?>" required>
			<label><?=h($homeDocumentLabelCopy['si'])?></label><input name="label_si" value="<?=h($editRow['label_si']??'')?>" required>
			<label><?=h($homeDocumentLabelCopy['ta'])?></label><input name="label_ta" value="<?=h($editRow['label_ta']??'')?>" required>
			<label>PDF file <?= $editRow?'(optional to keep current file)':'(optional)' ?></label>
			<input type="file" name="document_file" accept="application/pdf,.pdf">
			<?php if(!empty($editRow['file_path'])):?><p><a class="table-link" href="../<?=h($editRow['file_path'])?>" target="_blank" rel="noopener noreferrer">Open current PDF</a></p><?php endif;?>
			<label>Display order</label><input type="number" name="sort_order" min="0" value="<?=(int)($editRow['sort_order']??0)?>" required>
			<label class="choice-options"><input type="checkbox" name="active" value="1" <?=!isset($editRow['active']) || (int)$editRow['active']===1?'checked':''?>> Show in home-page guide</label>
			<button class="primary-btn" type="submit">Save Home Page Document</button>
		</form>
	</div>
	<div class="table-wrap">
		<table class="table">
			<thead><tr><th><?=h($homeDocumentLabelCopy['en'])?></th><th><?=h($homeDocumentLabelCopy['si'])?></th><th><?=h($homeDocumentLabelCopy['ta'])?></th><th>File</th><th>Visibility</th><th>Action</th></tr></thead>
			<tbody><?php $rs=$conn->query('SELECT * FROM home_documents ORDER BY sort_order,id');while($x=$rs->fetch_assoc()):?>
				<tr>
					<td><?=h($x['label_en'])?></td><td><?=h($x['label_si'])?></td><td><?=h($x['label_ta'])?></td>
					<td><?php if(!empty($x['file_path'])):?><a class="table-link" href="../<?=h($x['file_path'])?>" target="_blank" rel="noopener noreferrer">Open PDF</a><?php else:?>Information only<?php endif;?></td>
					<td><?=((int)$x['active']===1)?'Visible':'Hidden'?></td>
					<td><a class="table-link" href="?tab=home_documents&amp;edit=<?=(int)$x['id']?>">Edit</a><?php if((int)$x['active']===1):?> <form class="inline-form" method="post"><input type="hidden" name="entity" value="delete"><input type="hidden" name="type" value="home_documents"><input type="hidden" name="id" value="<?=(int)$x['id']?>"><button class="link-danger" type="submit">Remove</button></form><?php endif;?></td>
				</tr>
			<?php endwhile;?></tbody>
		</table>
	</div>
</div>
<?php elseif($tab==='documents'):?><div class="crud-grid"><div class="form-card"><h3><?= $editRow?'Edit Document':'Add Document' ?></h3><form method="post" enctype="multipart/form-data"><input type="hidden" name="entity" value="documents"><input type="hidden" name="id" value="<?= (int)($editRow['id']??0) ?>"><label>English title</label><input name="title_en" value="<?=h($editRow['title_en']??'')?>" required><label>Sinhala title</label><input name="title_si" value="<?=h($editRow['title_si']??'')?>" required><label>PDF file <?= $editRow?'(optional to keep current file)':'*' ?></label><input type="file" name="document_file" accept="application/pdf,.pdf" <?= $editRow?'':'required' ?>><?php if($editRow):?><p><a class="table-link" href="../<?=h($editRow['file_path'])?>" target="_blank">Open current PDF</a></p><?php endif;?><label class="choice-options"><input type="checkbox" name="active" value="1" <?=!isset($editRow['active']) || (int)$editRow['active']===1?'checked':''?>> Show in Documents section</label><button class="primary-btn" type="submit">Save Document</button></form></div><div class="table-wrap"><table class="table"><thead><tr><th>English title</th><th>Sinhala title</th><th>File</th><th>Visibility</th><th>Action</th></tr></thead><tbody><?php $rs=$conn->query('SELECT * FROM documents ORDER BY id DESC');while($x=$rs->fetch_assoc()):?><tr><td><?=h($x['title_en'])?></td><td><?=h($x['title_si'])?></td><td><a class="table-link" href="../<?=h($x['file_path'])?>" target="_blank">Open PDF</a></td><td><?=((int)$x['active']===1)?'Visible':'Hidden'?></td><td><a class="table-link" href="?tab=documents&edit=<?=(int)$x['id']?>">Edit</a><?php if((int)$x['active']===1):?> <form class="inline-form" method="post"><input type="hidden" name="entity" value="delete"><input type="hidden" name="type" value="documents"><input type="hidden" name="id" value="<?=(int)$x['id']?>"><button class="link-danger" type="submit">Remove</button></form><?php endif;?></td></tr><?php endwhile;?></tbody></table></div></div>
<?php else: ?><div class="crud-grid"><div class="form-card"><h3><?= $editRow?"Edit FAQ":"Add FAQ / AI Knowledge" ?></h3><form method="post"><input type="hidden" name="entity" value="faqs"><input type="hidden" name="id" value="<?= (int)($editRow["id"]??0) ?>"><label>Intent</label><input name="intent" value="<?=h($editRow["intent"]??"")?>" required><label>Question</label><textarea name="question" required><?=h($editRow["question"]??"")?></textarea><label>Answer</label><textarea name="answer" required><?=h($editRow["answer"]??"")?></textarea><label>Language</label><select name="language"><option value="si" <?=($editRow["language"]??"")==="si"?"selected":""?>>Sinhala</option><option value="en" <?=($editRow["language"]??"")==="en"?"selected":""?>>English</option></select><button class="primary-btn">Save FAQ</button></form></div><div class="table-wrap"><table class="table"><tr><th>ID</th><th>Language</th><th>Question</th><th>Answer</th><th>Action</th></tr><?php $rs=$conn->query('SELECT * FROM faqs ORDER BY id DESC LIMIT 150');while($x=$rs->fetch_assoc()):?><tr><td><?=$x['id']?></td><td><?=h($x['language'])?></td><td><?=h($x['question'])?></td><td><?=h(mb_strimwidth($x['answer'],0,120,'...'))?></td><td><a class="table-link" href="?tab=faqs&edit=<?=$x['id']?>">Edit</a> <form class="inline-form" method="post"><input type="hidden" name="entity" value="delete"><input type="hidden" name="type" value="faqs"><input type="hidden" name="id" value="<?=$x['id']?>"><button class="link-danger">Delete</button></form></td></tr><?php endwhile;?></table></div></div><?php endif;?></div><?php include '../includes/footer.php'; ?>