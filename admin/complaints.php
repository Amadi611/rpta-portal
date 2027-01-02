<?php
require_once __DIR__.'/../config.php';
require_login();
if(!in_array(role(),['admin','super_admin'],true)) redirect('dashboard.php');

$title='Complaints';
$pageStyles=['assets/complaints.css'];
$categoryLabels=[
	'passenger_complaint'=>'Passenger Complaints',
	'driver_complaint'=>'Driver Complaints',
	'staff_complaint'=>'Staff Complaints',
	'other'=>'Others',
	'bus_service'=>'Passenger Complaints',
	'driver_conductor'=>'Driver Complaints',
	'overcharging'=>'Passenger Complaints',
	'delay'=>'Passenger Complaints',
	'route'=>'Passenger Complaints',
	'safety'=>'Passenger Complaints'
];
$error='';

if(empty($_SESSION['complaint_response_csrf'])){
	$_SESSION['complaint_response_csrf']=bin2hex(random_bytes(32));
}
$csrfToken=$_SESSION['complaint_response_csrf'];
$success=isset($_GET['responded'])&&$_GET['responded']==='1';
if($_SERVER['REQUEST_METHOD']==='POST'){
	$submittedCsrf=$_POST['csrf_token']??'';
	$postedId=$_POST['complaint_id']??'';
	$postedResponse=$_POST['response']??'';
	$complaintId=is_string($postedId)&&ctype_digit($postedId)?(int)$postedId:0;
	$response=is_string($postedResponse)?trim($postedResponse):'';
	$responseLength=preg_match_all('/./us',$response);
	if(!is_string($submittedCsrf)||!hash_equals($csrfToken,$submittedCsrf)){
		$error='Your session expired. Refresh the page and try again.';
	}elseif($complaintId<1){
		$error='Select a valid complaint.';
	}elseif($response===''||$responseLength===false||$responseLength>4000){
		$error='Enter a response of 1 to 4000 characters.';
	}else{
		$transactionStarted=false;
		try{
			if(!$conn->begin_transaction()) throw new RuntimeException('Could not start complaint response transaction: '.$conn->error);
			$transactionStarted=true;
			$lookupStmt=$conn->prepare('SELECT user_id FROM complaints WHERE id=? FOR UPDATE');
			if(!$lookupStmt) throw new RuntimeException('Could not prepare complaint lookup: '.$conn->error);
			if(!$lookupStmt->bind_param('i',$complaintId)) throw new RuntimeException('Could not bind complaint lookup: '.$lookupStmt->error);
			if(!$lookupStmt->execute()) throw new RuntimeException('Could not execute complaint lookup: '.$lookupStmt->error);
			$complaint=$lookupStmt->get_result()->fetch_assoc();
			if(!$complaint||(int)($complaint['user_id']??0)<1){
				throw new DomainException('This complaint is not linked to a client account and cannot be notified.');
			}
			$responseTimestamp=(new DateTimeImmutable('now',new DateTimeZone('Asia/Colombo')))->format('Y-m-d H:i:s');
			$updateStmt=$conn->prepare('UPDATE complaints SET response=?,responded_at=?,response_seen_at=NULL WHERE id=?');
			if(!$updateStmt) throw new RuntimeException('Could not prepare complaint response update: '.$conn->error);
			if(!$updateStmt->bind_param('ssi',$response,$responseTimestamp,$complaintId)) throw new RuntimeException('Could not bind complaint response update: '.$updateStmt->error);
			if(!$updateStmt->execute()) throw new RuntimeException('Could not save complaint response: '.$updateStmt->error);
			if(!$conn->commit()) throw new RuntimeException('Could not commit complaint response: '.$conn->error);
			$transactionStarted=false;
			header('Location: '.BASE_URL.'/admin/complaints.php?responded=1');
			exit;
		}catch(Throwable $exception){
			if($transactionStarted&&!$conn->rollback()) error_log('Could not roll back complaint response transaction: '.$conn->error);
			if($exception instanceof DomainException) $error=$exception->getMessage();
			else{
				error_log('Complaint response save failed: '.$exception->getMessage());
				$error='The response could not be saved. Please try again.';
			}
		}
	}
}

$sql='SELECT c.*,u.full_name,u.username FROM complaints c LEFT JOIN users u ON u.id=c.user_id';
$sql.=' ORDER BY c.created_at DESC,c.id DESC';
$rows=[];
$queryError='';
$stmt=$conn->prepare($sql);
if(!$stmt){
	error_log('Could not prepare complaints query: '.$conn->error);
	$queryError='Complaints could not be loaded. Please try again later.';
}elseif(!$stmt->execute()){
	error_log('Could not execute complaints query: '.$stmt->error);
	$queryError='Complaints could not be loaded. Please try again later.';
}else{
	$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
if($queryError!=='') http_response_code(503);

include '../includes/header.php';
?>
<div class="page">
	<div class="section-title">
		<div><h2>Complaints / පැමිණිලි</h2><p class="muted">Review client complaints and send a response to each client.</p></div>
		<a class="secondary-btn" href="../dashboard.php">← Dashboard</a>
	</div>
	<?php if($error!==''):?><div class="notice danger" role="alert"><?=h($error)?></div><?php endif;?>
	<?php if($success):?><div class="notice success" role="status">Your response was saved. The client will see it on their dashboard.</div><?php endif;?>
	<?php if($queryError!==''):?><div class="notice danger" role="alert"><?=h($queryError)?></div><?php endif;?>
	<label class="complaints-search" for="complaints-search">
		<span>Search complaints</span>
		<input id="complaints-search" type="search" placeholder="Search category, details, client, contact, status or date..." aria-label="Search complaints">
	</label>
	<div class="table-wrap">
		<table class="table">
			<thead><tr><th>Category</th><th>Incident</th><th>Details</th><th>Contact</th><th>Client</th><th>Status</th><th>Submitted</th></tr></thead>
			<tbody id="complaints-table-body">
			<?php foreach($rows as $item):$complaintId=(int)$item['id'];$existingResponse=(string)($item['response']??'');?>
				<tr class="complaint-data-row" data-search-date="<?=h(substr((string)($item['created_at']??''),0,10))?>">
					<td data-i18n-static><?=h($categoryLabels[$item['category']]??$item['category'])?></td>
					<td><?=h($item['service_date']??'-')?><?=!empty($item['service_time'])?' '.h(substr($item['service_time'],0,5)):''?><br><?=h($item['location']??'')?></td>
					<td class="complaint-description"><?=nl2br(h($item['description']))?></td>
					<td><?=h($item['contact_phone'])?><br><?=h($item['contact_email']??'')?></td>
					<td><?=h($item['full_name']??$item['username']??'Client')?></td>
					<td><span class="badge"><?=h($item['status'])?></span></td>
					<td><?=h($item['created_at'])?></td>
				</tr>
				<tr class="complaint-response-row"><td colspan="7">
					<?php if($existingResponse!==''):?><div class="complaint-response-saved"><strong>Saved response</strong><small><?=h($item['responded_at']??'')?></small><p><?=nl2br(h($existingResponse))?></p></div><?php endif;?>
					<form class="complaint-response-form" method="post">
						<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
						<input type="hidden" name="complaint_id" value="<?=$complaintId?>">
						<label for="complaint-response-<?=$complaintId?>">Reply to client</label>
						<textarea id="complaint-response-<?=$complaintId?>" name="response" maxlength="4000" rows="2" required placeholder="Write a response for this client / සේවාලාභියාට පිළිතුරක් ලියන්න"><?=h($existingResponse)?></textarea>
						<button class="primary-btn" type="submit">Save Reply</button>
					</form>
				</td></tr>
			<?php endforeach;?>
			<?php if(!$rows&&$queryError===''):?><tr><td colspan="7">No complaints have been submitted yet.</td></tr><?php endif;?>
			<tr id="complaints-search-empty" hidden><td colspan="7">No matching complaints found.</td></tr>
			</tbody>
		</table>
	</div>
</div>
<script>
const complaintSearch=document.getElementById('complaints-search');
const complaintRows=Array.from(document.querySelectorAll('#complaints-table-body .complaint-data-row'));
const complaintSearchEmpty=document.getElementById('complaints-search-empty');

function filterComplaints(){
	const query=complaintSearch.value.trim().toLocaleLowerCase();
	let visibleCount=0;
	complaintRows.forEach(function(row){
		const searchableText=(row.textContent+' '+row.dataset.searchDate).toLocaleLowerCase();
		const matches=searchableText.includes(query);
		row.hidden=!matches;
		const responseRow=row.nextElementSibling;
		if(responseRow&&responseRow.classList.contains('complaint-response-row')) responseRow.hidden=!matches;
		if(matches) visibleCount++;
	});
	complaintSearchEmpty.hidden=visibleCount>0||complaintRows.length===0;
}

complaintSearch.addEventListener('input',filterComplaints);
</script>
<?php include '../includes/footer.php'; ?>
