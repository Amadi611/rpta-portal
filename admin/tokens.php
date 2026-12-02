<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../includes/date_filter.php';
require_login();
if(!in_array(role(),['admin','control_admin','driving_admin','accounts_admin','super_admin','data_entry'],true)) redirect('dashboard.php');
$department=staff_department();
$requestedStatus=$_GET['status']??'';
$statusFilter=in_array($requestedStatus,['pending','completed'],true)?$requestedStatus:'';
$statusLabel=$statusFilter==='completed'?'Completed List':($statusFilter==='pending'?'Pending List':'');
$canUpdateStatus=in_array(role(),['control_admin','driving_admin','accounts_admin','admin','super_admin'],true);
$error='';
$filterInput=$_SERVER['REQUEST_METHOD']==='POST'?$_POST:$_GET;
$dateFilter=date_filter_values($filterInput);
$fromDate=$dateFilter['from_date'];
$toDate=$dateFilter['to_date'];
$dateFilterError=$dateFilter['error'];
$queryError='';
$success=isset($_GET['updated'])&&$_GET['updated']==='1'?'Task status saved.':'';
if(empty($_SESSION['token_status_csrf'])) $_SESSION['token_status_csrf']=bin2hex(random_bytes(32));
$csrfToken=$_SESSION['token_status_csrf'];
if($_SERVER['REQUEST_METHOD']==='POST'){
	if(!$canUpdateStatus){http_response_code(403);exit('You are not allowed to update token status.');}
	$postedId=$_POST['token_id']??'';
	$id=is_string($postedId)&&ctype_digit($postedId)?(int)$postedId:0;
	$status=isset($_POST['status'])&&is_string($_POST['status'])?$_POST['status']:'';
	$submittedCsrf=$_POST['csrf_token']??'';
	$submittedComment=$_POST['completion_comment']??($_POST['status_comment']??'');
	$commentIsValid=is_string($submittedComment);
	$statusComment=$commentIsValid?trim($submittedComment):'';
	$statusCommentLength=preg_match_all('/./us',$statusComment);
	if(!is_string($submittedCsrf) || !hash_equals($csrfToken,$submittedCsrf)){
		$error='Your session expired. Refresh the page and try again.';
	}elseif(!$commentIsValid||$statusCommentLength===false||$statusCommentLength>2000){
		$error='Comment must be 2000 characters or fewer.';
	}elseif($id>0 && in_array($status,['pending','completed'],true)){
		if(!$conn->begin_transaction()){
			error_log('Could not start token status update transaction: '.$conn->error);
			$error='Could not save the task status. Please try again.';
		}else{
		try{
			$sql='SELECT user_id,status,status_comment,completion_comment FROM tokens WHERE id=?';
			if($department!==null) $sql.=' AND department=?';
			$sql.=' FOR UPDATE';
			$taskStmt=$conn->prepare($sql);
			if(!$taskStmt) throw new RuntimeException('Could not prepare token status lookup: '.$conn->error);
			if($department!==null){
				if(!$taskStmt->bind_param('is',$id,$department)) throw new RuntimeException('Could not bind token status lookup: '.$taskStmt->error);
			}elseif(!$taskStmt->bind_param('i',$id)){
				throw new RuntimeException('Could not bind token status lookup: '.$taskStmt->error);
			}
			if(!$taskStmt->execute()) throw new RuntimeException('Could not execute token status lookup: '.$taskStmt->error);
			$task=$taskStmt->get_result()->fetch_assoc();
			if(!$task){
				if(!$conn->rollback()) error_log('Could not roll back missing token status update: '.$conn->error);
				$error='Task not found in your section.';
			}else{
				$existingComment=trim((string)($task['completion_comment']??''));
				if($existingComment==='') $existingComment=trim((string)($task['status_comment']??''));
				$commentToSave=$statusComment!==''?$statusComment:$existingComment;
				$updateSql='UPDATE tokens SET status=?,status_comment=?,completion_comment=? WHERE id=?';
				if($department!==null) $updateSql.=' AND department=?';
				$updateStmt=$conn->prepare($updateSql);
				if(!$updateStmt) throw new RuntimeException('Could not prepare token status update: '.$conn->error);
				if($department!==null){
					if(!$updateStmt->bind_param('sssis',$status,$commentToSave,$commentToSave,$id,$department)) throw new RuntimeException('Could not bind token status update: '.$updateStmt->error);
				}elseif(!$updateStmt->bind_param('sssi',$status,$commentToSave,$commentToSave,$id)){
					throw new RuntimeException('Could not bind token status update: '.$updateStmt->error);
				}
				if(!$updateStmt->execute()) throw new RuntimeException('Could not execute token status update: '.$updateStmt->error);
				if($status==='completed' && $task['status']!=='completed' && (int)$task['user_id']>0){
					$clientId=(int)$task['user_id'];
					$notificationMessage='Your requested service task has been completed.';
					$notificationStmt=$conn->prepare("INSERT INTO client_notifications(user_id,token_id,notification_type,message) VALUES(?,?,'task_completed',?) ON DUPLICATE KEY UPDATE created_at=CURRENT_TIMESTAMP,is_read=0,message=VALUES(message)");
					if(!$notificationStmt) throw new RuntimeException('Could not prepare task completion notification: '.$conn->error);
					if(!$notificationStmt->bind_param('iis',$clientId,$id,$notificationMessage)) throw new RuntimeException('Could not bind task completion notification: '.$notificationStmt->error);
					if(!$notificationStmt->execute()) throw new RuntimeException('Could not save task completion notification: '.$notificationStmt->error);
				}
				if(!$conn->commit()) throw new RuntimeException('Could not commit token status update: '.$conn->error);
				if(isset($_POST['return_to']) && $_POST['return_to']==='dashboard'){
					header('Location: '.BASE_URL.'/dashboard.php?task_updated=1');
				}else{
					$redirectParams=['status'=>$status,'updated'=>'1'];
					if($fromDate!=='') $redirectParams['from_date']=$fromDate;
					if($toDate!=='') $redirectParams['to_date']=$toDate;
					header('Location: '.BASE_URL.'/admin/tokens.php?'.http_build_query($redirectParams));
				}
				exit;
			}
		}catch(Throwable $exception){
			if(!$conn->rollback()) error_log('Could not roll back token status update: '.$conn->error);
			error_log('Token status update failed: '.$exception->getMessage());
			$error='Could not save the task status. Please try again.';
		}
		}
	}else $error='Choose a valid task status.';
}
$conditions=[];
$queryTypes='';
$queryValues=[];
if($department!==null){
	$conditions[]='department=?';
	$queryTypes.='s';
	$queryValues[]=$department;
}
if($statusFilter==='completed') $conditions[]="status='completed'";
elseif($statusFilter==='pending') $conditions[]="status<>'completed'";
if($fromDate!==''){
	$conditions[]='created_at>=?';
	$queryTypes.='s';
	$queryValues[]=$fromDate.' 00:00:00';
}
if($toDate!==''){
	$conditions[]='created_at<?';
	$queryTypes.='s';
	$queryValues[]=$dateFilter['to_date_exclusive'].' 00:00:00';
}
$where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
$stmt=$conn->prepare('SELECT * FROM tokens'.$where.' ORDER BY id DESC');
$rows=[];
if(!$stmt){
	error_log('Could not prepare token listing query: '.$conn->error);
	$queryError='Token issuance details could not be loaded. Please try again later.';
}elseif(!bind_query_parameters($stmt,$queryTypes,$queryValues)){
	error_log('Could not bind token listing date filter: '.$stmt->error);
	$queryError='Token issuance details could not be loaded. Please try again later.';
}elseif(!$stmt->execute()){
	error_log('Could not execute token listing query: '.$stmt->error);
	$queryError='Token issuance details could not be loaded. Please try again later.';
}else{
	$result=$stmt->get_result();
	while($row=$result->fetch_assoc()) $rows[]=$row;
}
$totalTasks=count($rows);
$completedTasks=0;
foreach($rows as $row){
	if(($row['status']??'')==='completed') $completedTasks++;
}
$pendingTasks=$totalTasks-$completedTasks;
$title='Department Tasks';
$pageBodyClass='tokens-page';
$pageStyles=['assets/tokens.css'];
include '../includes/header.php';
?>
<div class="page">
	<div class="tasks-page-header"><div><div class="tasks-breadcrumb"><span>Dashboard</span><span class="tasks-breadcrumb-separator">›</span><span><?=h($department?ucfirst($department).' Section':"Client Tokens")?></span></div><h2><?=h($department?ucfirst($department).' Section Tasks':"Client's Tokens")?><?= $statusLabel?' / '.h($statusLabel):'' ?></h2><p>Review client requests assigned to this section and update their progress.</p></div><a class="tasks-dashboard-btn" href="../dashboard.php"><span aria-hidden="true">←</span> Dashboard</a></div>
	<?php if($error):?><div class="notice danger"><?=h($error)?></div><?php endif;?>
	<?php if($success):?><div class="notice success" role="status"><?=h($success)?></div><?php endif;?>
	<?php if($queryError!==''):?><div class="notice danger" role="alert"><?=h($queryError)?></div><?php endif;?>
	<?php if($dateFilterError!==''):?><div class="notice danger" role="alert"><?=h($dateFilterError)?></div><?php endif;?>
	<?php $clearDateParams=[];if($statusFilter!=='')$clearDateParams['status']=$statusFilter;?>
	<form class="date-range-filter" method="get" aria-label="Filter token issuance by date">
		<strong class="date-range-filter-title">Filter by date</strong>
		<?php if($statusFilter!==''):?><input type="hidden" name="status" value="<?=h($statusFilter)?>"><?php endif;?>
		<label>From date<input type="date" name="from_date" value="<?=h($fromDate)?>"></label>
		<label>To date<input type="date" name="to_date" value="<?=h($toDate)?>"></label>
		<div class="date-range-filter-actions"><button class="primary-btn" type="submit">Apply</button><a class="date-range-filter-clear" href="tokens.php<?=!$clearDateParams?'':'?'.h(http_build_query($clearDateParams))?>">Clear date filter</a></div>
	</form>
	<div class="tasks-kpis">
		<div class="tasks-kpi"><div><span>Total Assigned</span><strong><?=$totalTasks?></strong></div><span class="tasks-kpi-icon" aria-hidden="true">▦</span></div>
		<div class="tasks-kpi tasks-kpi-completed"><div><span>Completed</span><strong><?=$completedTasks?></strong></div><span class="tasks-kpi-icon" aria-hidden="true">✓</span></div>
		<div class="tasks-kpi tasks-kpi-pending"><div><span>Pending</span><strong><?=$pendingTasks?></strong></div><span class="tasks-kpi-icon" aria-hidden="true">◷</span></div>
	</div>
	<div class="tasks-toolbar">
		<label class="tasks-search"><span aria-hidden="true">⌕</span><input id="task-search" type="search" placeholder="Search by Token, client name, NIC or phone..." aria-label="Search tasks"></label>
		<label class="tasks-status-filter"><span>Status:</span><select id="task-status-filter"><option value="all">All Statuses</option><option value="completed">Completed</option><option value="pending">Pending</option></select></label>
	</div>
	<div class="table-wrap tasks-table-wrap"><table class="table tasks-table"><thead><tr><th>Token ID</th><th>Client &amp; Contact</th><th>Section &amp; Task</th><th>Schedule &amp; Obtained</th><th>Status</th><th>Latest Comment</th><?php if($canUpdateStatus):?><th>Update Progress</th><?php endif;?><th>PDF</th></tr></thead><tbody id="tasks-table-body">
	<?php foreach($rows as $x):
		$submittedAt=$x['created_at']?date('Y-m-d H:i',strtotime($x['created_at'])):'—';
		$isCompleted=$x['status']==='completed';
		$comment=trim((string)($x['completion_comment']??''));
		if($comment==='') $comment=trim((string)($x['status_comment']??''));
		$searchText=strtolower(($x['token_no']??'').' '.($x['full_name']??'').' '.($x['nic']??'').' '.($x['phone']??'').' '.($x['service_type']??''));
	?><tr data-task-status="<?=$isCompleted?'completed':'pending'?>" data-search="<?=h($searchText)?>">
		<td><span class="task-token"><?=h($x['token_no'])?></span></td>
		<td><strong class="task-client"><?=h($x['full_name'])?></strong><div class="task-contact"><span>◉ <?=h($x['nic'])?></span><span>☎ <?=h($x['phone'])?></span></div></td>
		<td><span class="task-section"><?=h(ucfirst($x['department']??''))?></span><strong class="task-name"><?=h($x['service_type'])?></strong></td>
		<td><div class="task-schedule"><span class="task-schedule-label">Appointment</span><strong>◆ <?=h($x['preferred_date'])?><?=($x['preferred_time']?' • '.h($x['preferred_time']):'')?></strong><span>Obtained: <?=h($submittedAt)?></span></div></td>
		<td><span class="task-status <?=$isCompleted?'completed':'pending'?>"><i></i><?=h($isCompleted?'Completed':'Pending')?></span></td>
		<td><?= $comment!==''?'<span class="task-comment">'.nl2br(h($comment)).'</span>':'<span class="task-no-comment">No comment yet</span>' ?></td>
		<?php if($canUpdateStatus):?><td><form method="post" class="token-status-form"><input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>"><input type="hidden" name="token_id" value="<?=(int)$x['id']?>"><input type="hidden" name="from_date" value="<?=h($fromDate)?>"><input type="hidden" name="to_date" value="<?=h($toDate)?>"><select name="status" aria-label="Task status" data-completion-status><option value="pending" <?=$x['status']!=='completed'?'selected':''?>>Pending</option><option value="completed" <?=$x['status']==='completed'?'selected':''?>>Completed</option></select><div class="completion-comment-field" data-completion-comment-field <?=$isCompleted?'':'hidden'?>><?php if($isCompleted):?><label for="completion-comment-<?=(int)$x['id']?>">Completion comment (optional)</label><?php endif;?><textarea id="completion-comment-<?=(int)$x['id']?>" name="completion_comment" maxlength="2000" rows="2" placeholder="Completion comment (optional)"><?=h($comment)?></textarea></div><button class="tasks-save-btn" type="submit">Save Update</button></form></td><?php endif;?>
		<td><a class="task-pdf" href="../token_pdf.php?token=<?=urlencode($x['token_no'])?>" title="View PDF"><span aria-hidden="true">▧</span><strong>PDF</strong></a></td>
	</tr><?php endforeach;?>
	</tbody></table><div id="task-empty-state" class="task-empty-state" hidden>No matching tasks found</div></div>
	<div class="tasks-table-footer"><span id="task-showing-count">Showing <?=$totalTasks?> of <?=$totalTasks?> tasks</span><span><?=h($department?ucfirst($department).' Division Portal':'Accounts Division Portal')?></span></div>
</div>
<script>
document.querySelectorAll('[data-completion-status]').forEach(function(statusSelect){
	const form=statusSelect.closest('form');
	const commentField=form.querySelector('[data-completion-comment-field]');
	const updateCommentVisibility=function(){commentField.hidden=statusSelect.value!=='completed';};
	statusSelect.addEventListener('change',updateCommentVisibility);
	updateCommentVisibility();
});

const taskSearch=document.getElementById('task-search');
const taskStatus=document.getElementById('task-status-filter');
const taskRows=Array.from(document.querySelectorAll('#tasks-table-body tr'));
const emptyState=document.getElementById('task-empty-state');
function filterTasks(){
	const query=(taskSearch.value||'').toLowerCase().trim();
	const status=taskStatus.value;
	let shown=0;
	taskRows.forEach(function(row){
		const matchesQuery=!query||row.dataset.search.includes(query);
		const matchesStatus=status==='all'||row.dataset.taskStatus===status;
		row.hidden=!(matchesQuery&&matchesStatus);
		if(matchesQuery&&matchesStatus) shown++;
	});
	emptyState.hidden=shown!==0;
	document.getElementById('task-showing-count').textContent='Showing '+shown+' of '+taskRows.length+' tasks';
}
taskSearch.addEventListener('input',filterTasks);
taskStatus.addEventListener('change',filterTasks);
</script>
<?php include '../includes/footer.php'; ?>