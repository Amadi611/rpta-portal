<?php
require_once __DIR__.'/config.php';
require_login();
$name=$_SESSION['user']['full_name'];
$r=role();
$documentSectionData=require __DIR__.'/includes/application_documents.php';
$clientDocumentSection=$documentSectionData[lang()];
if($r==='officer_registrar'){
	unset($_SESSION['user']);
	session_regenerate_id(true);
	redirect('login.php');
}
$clientRegistrationNotice='';
if($r==='passenger' && isset($_SESSION['client_registration_success'])){
	$clientRegistrationNotice=(string)$_SESSION['client_registration_success'];
	unset($_SESSION['client_registration_success']);
}
$showStaffNavigation=is_staff();
$department=staff_department();
$canUpdateStatus=in_array($r,['control_admin','driving_admin','accounts_admin'],true);
$departmentName=$department!==null?department_label($department):null;
if(empty($_SESSION['token_status_csrf'])) $_SESSION['token_status_csrf']=bin2hex(random_bytes(32));
$taskStatusCsrfToken=$_SESSION['token_status_csrf'];
$uid=(int)$_SESSION['user']['id'];
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='mark_complaint_responses_seen'){
	header('Content-Type: application/json; charset=utf-8');
	if($r!=='passenger'){
		http_response_code(403);
		echo json_encode(['error'=>'You are not allowed to mark complaint responses as seen.']);
		exit;
	}
	$submittedCsrf=$_POST['csrf_token']??'';
	$sessionCsrf=$_SESSION['complaint_response_popup_csrf']??'';
	$responseIds=$_POST['response_ids']??null;
	if(!is_string($submittedCsrf)||!is_string($sessionCsrf)||!hash_equals($sessionCsrf,$submittedCsrf)){
		http_response_code(403);
		echo json_encode(['error'=>'Your session expired. Refresh the dashboard and try again.']);
		exit;
	}
	if(!is_array($responseIds)||!$responseIds||count($responseIds)>10){
		http_response_code(400);
		echo json_encode(['error'=>'Invalid complaint response selection.']);
		exit;
	}
	$validResponseIds=[];
	foreach($responseIds as $responseId){
		if(!is_string($responseId)||!ctype_digit($responseId)||(int)$responseId<1){
			http_response_code(400);
			echo json_encode(['error'=>'Invalid complaint response selection.']);
			exit;
		}
		$validResponseIds[(int)$responseId]=(int)$responseId;
	}
	$markResponseSeenStmt=$conn->prepare("UPDATE complaints SET response_seen_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=? AND response IS NOT NULL AND response<>'' AND response_seen_at IS NULL");
	if(!$markResponseSeenStmt){
		error_log('Could not prepare complaint response seen update: '.$conn->error);
		http_response_code(500);
		echo json_encode(['error'=>'Complaint responses could not be marked as seen.']);
		exit;
	}
	foreach($validResponseIds as $responseId){
		if(!$markResponseSeenStmt->bind_param('ii',$responseId,$uid)||!$markResponseSeenStmt->execute()){
			error_log('Could not mark complaint response as seen: '.$markResponseSeenStmt->error);
			http_response_code(500);
			echo json_encode(['error'=>'Complaint responses could not be marked as seen.']);
			exit;
		}
	}
	echo json_encode(['ok'=>true]);
	exit;
}
$tokenSql=$r==='passenger'?'SELECT COUNT(*) c FROM tokens WHERE user_id=?':($department!==null?'SELECT COUNT(*) c FROM tokens WHERE department=?':'SELECT COUNT(*) c FROM tokens');
$tokenStmt=$conn->prepare($tokenSql);
if($r==='passenger') $tokenStmt->bind_param('i',$uid); elseif($department!==null) $tokenStmt->bind_param('s',$department);
$tokenStmt->execute(); $tokenCount=(int)($tokenStmt->get_result()->fetch_assoc()['c']??0);
$feedbackSql=$department!==null?'SELECT COUNT(*) c FROM feedback f JOIN tokens t ON t.id=f.token_id WHERE t.department=?':'SELECT COUNT(*) c FROM feedback';
$feedbackStmt=$conn->prepare($feedbackSql);
if($department!==null) $feedbackStmt->bind_param('s',$department);
$feedbackStmt->execute(); $feedbackCount=(int)($feedbackStmt->get_result()->fetch_assoc()['c']??0);
$complaintCount=(int)($conn->query('SELECT COUNT(*) c FROM complaints')->fetch_assoc()['c']??0);
$docCount=(int)($conn->query('SELECT COUNT(*) c FROM documents WHERE active=1')->fetch_assoc()['c']??0);
$passSql=$department!==null?'SELECT COUNT(*) c FROM passenger_profiles WHERE department=?':'SELECT COUNT(*) c FROM passenger_profiles';
$passStmt=$conn->prepare($passSql);
if($department!==null) $passStmt->bind_param('s',$department);
$passStmt->execute(); $passCount=(int)($passStmt->get_result()->fetch_assoc()['c']??0);
$vehicleCount=(int)($conn->query('SELECT COUNT(*) c FROM vehicles')->fetch_assoc()['c']??0);
$standCount=(int)($conn->query('SELECT COUNT(*) c FROM bus_stands')->fetch_assoc()['c']??0);
$completedCount=0; $pendingCount=0;
if($department!==null){
	$statusCountStmt=$conn->prepare("SELECT SUM(status='completed') completed_count,SUM(status<>'completed') pending_count FROM tokens WHERE department=?");
	$statusCountStmt->bind_param('s',$department); $statusCountStmt->execute();
	$statusCounts=$statusCountStmt->get_result()->fetch_assoc();
	$completedCount=(int)($statusCounts['completed_count']??0); $pendingCount=(int)($statusCounts['pending_count']??0);
}
$canViewOperationalData=in_array($r,['data_entry','super_admin'],true);
$canViewAdminReports=in_array($r,['admin','super_admin'],true);
$canViewDashboardCharts=in_array($r,['admin','super_admin','data_entry'],true);
$monthlyTokenLabels=[];
$monthlyTokenCounts=[];
$chartMonthNames=[
	'en'=>['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
	'si'=>['ජන','පෙබ','මාර්','අප්‍රේ','මැයි','ජූනි','ජූලි','අගෝ','සැප්','ඔක්','නොවැ','දෙසැ'],
	'ta'=>['ஜன','பிப்','மார்','ஏப்','மே','ஜூன்','ஜூலை','ஆக','செப்','அக்','நவ','டிச']
];
$chartMonthNames=$chartMonthNames[lang()]??$chartMonthNames['si'];
$feedbackStatusCounts=['Resolved'=>0,'Pending'=>0,'In Progress'=>0];
$chartDataError=false;
if($canViewDashboardCharts){
	$currentMonth=new DateTimeImmutable('first day of this month 00:00:00');
	$chartStart=$currentMonth->modify('-5 months');
	$chartEnd=$currentMonth->modify('+1 month');
	$monthlyCountsByKey=[];
	for($monthOffset=5;$monthOffset>=0;$monthOffset--){
		$month=$currentMonth->modify('-'.$monthOffset.' months');
		$monthKey=$month->format('Y-m');
		$monthlyTokenLabels[]=$chartMonthNames[(int)$month->format('n')-1].' '.$month->format('Y');
		$monthlyCountsByKey[$monthKey]=0;
	}

	$monthlyTokenStmt=$conn->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') AS month_key,COUNT(*) AS token_count FROM tokens WHERE created_at>=? AND created_at<? GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month_key");
	if(!$monthlyTokenStmt){
		error_log('Could not prepare monthly token chart query: '.$conn->error);
		$chartDataError=true;
	}else{
		$chartStartValue=$chartStart->format('Y-m-d H:i:s');
		$chartEndValue=$chartEnd->format('Y-m-d H:i:s');
		$monthlyTokenStmt->bind_param('ss',$chartStartValue,$chartEndValue);
		if(!$monthlyTokenStmt->execute()){
			error_log('Could not execute monthly token chart query: '.$monthlyTokenStmt->error);
			$chartDataError=true;
		}else{
			$monthlyTokenRows=$monthlyTokenStmt->get_result();
			while($monthlyTokenRow=$monthlyTokenRows->fetch_assoc()){
				if(array_key_exists($monthlyTokenRow['month_key'],$monthlyCountsByKey)){
					$monthlyCountsByKey[$monthlyTokenRow['month_key']]=(int)$monthlyTokenRow['token_count'];
				}
			}
		}
		$monthlyTokenStmt->close();
	}
	$monthlyTokenCounts=array_values($monthlyCountsByKey);

	// feedback has no status column, so derive these buckets from token status and linked feedback.
	$feedbackStatusStmt=$conn->prepare("SELECT feedback_status,COUNT(*) AS status_count FROM (SELECT CASE WHEN t.status='completed' AND f.token_id IS NOT NULL THEN 'Resolved' WHEN t.status='completed' THEN 'Pending' WHEN t.status IN('pending','issued') THEN 'In Progress' ELSE NULL END AS feedback_status FROM tokens t LEFT JOIN (SELECT token_id FROM feedback WHERE token_id IS NOT NULL GROUP BY token_id) AS f ON f.token_id=t.id) AS feedback_statuses WHERE feedback_status IS NOT NULL GROUP BY feedback_status");
	if(!$feedbackStatusStmt){
		error_log('Could not prepare feedback status chart query: '.$conn->error);
		$chartDataError=true;
	}else{
		if(!$feedbackStatusStmt->execute()){
			error_log('Could not execute feedback status chart query: '.$feedbackStatusStmt->error);
			$chartDataError=true;
		}else{
			$feedbackStatusRows=$feedbackStatusStmt->get_result();
			while($feedbackStatusRow=$feedbackStatusRows->fetch_assoc()){
				$feedbackStatusCounts[$feedbackStatusRow['feedback_status']]=(int)$feedbackStatusRow['status_count'];
			}
		}
		$feedbackStatusStmt->close();
	}
}
$completionNotifications=[];
$formatComplaintResponseTimestamp=static function($timestamp){
	if(!is_string($timestamp)||$timestamp==='') return 'Date/time unavailable / දිනය සහ වේලාව නොමැත';
	return (new DateTimeImmutable($timestamp,new DateTimeZone('Asia/Colombo')))->format('d M Y, h:i A');
};
$complaintResponses=[];
$newComplaintResponses=[];
$complaintResponseCategoryLabels=[
	'passenger_complaint'=>'Passenger Complaints / මගී පැමිණිලි',
	'driver_complaint'=>'Driver Complaints / රියදුරු පැමිණිලි',
	'staff_complaint'=>'Staff Complaints / කාර්ය මණ්ඩල පැමිණිලි',
	'other'=>'Others / වෙනත්',
	'bus_service'=>'Passenger Complaints / මගී පැමිණිලි',
	'driver_conductor'=>'Driver Complaints / රියදුරු පැමිණිලි',
	'overcharging'=>'Passenger Complaints / මගී පැමිණිලි',
	'delay'=>'Passenger Complaints / මගී පැමිණිලි',
	'route'=>'Passenger Complaints / මගී පැමිණිලි',
	'safety'=>'Passenger Complaints / මගී පැමිණිලි'
];
$notificationError='';
$complaintResponseError=false;
$clientTasks=[];
$clientPendingCount=0;
$clientCompletedCount=0;
if($r==='passenger'){
	$notificationStmt=$conn->prepare("SELECT n.token_id,n.created_at,t.token_no,t.service_type FROM client_notifications n JOIN tokens t ON t.id=n.token_id WHERE n.user_id=? AND n.notification_type='task_completed' AND t.status='completed' AND NOT EXISTS(SELECT 1 FROM feedback f WHERE f.token_id=t.id AND f.user_id=n.user_id) ORDER BY n.created_at DESC LIMIT 5");
	if(!$notificationStmt){
		error_log('Could not prepare dashboard completion notification query: '.$conn->error);
		$notificationError='Could not load task completion notifications. Please contact support. / කාර්යය සම්පූර්ණ කිරීමේ දැනුම්දීම් ලබාගත නොහැක. සහාය අමතන්න.';
	}else{
		$notificationStmt->bind_param('i',$uid);
		$notificationStmt->execute();
		$completionNotifications=$notificationStmt->get_result()->fetch_all(MYSQLI_ASSOC);
	}
	$complaintResponseStmt=$conn->prepare("SELECT id,category,response,responded_at FROM complaints WHERE user_id=? AND response IS NOT NULL AND response<>'' ORDER BY responded_at DESC,id DESC LIMIT 10");
	if(!$complaintResponseStmt){
		error_log('Could not prepare client complaint response notifications: '.$conn->error);
		$complaintResponseError=true;
	}else{
		if(!$complaintResponseStmt->bind_param('i',$uid)||!$complaintResponseStmt->execute()){
			error_log('Could not load client complaint response notifications: '.$complaintResponseStmt->error);
			$complaintResponseError=true;
		}else{
			$complaintResponses=$complaintResponseStmt->get_result()->fetch_all(MYSQLI_ASSOC);
		}
	}
	$newComplaintResponseStmt=$conn->prepare("SELECT id,category,response,responded_at FROM complaints WHERE user_id=? AND response IS NOT NULL AND response<>'' AND response_seen_at IS NULL ORDER BY responded_at DESC,id DESC LIMIT 10");
	if(!$newComplaintResponseStmt){
		error_log('Could not prepare unseen complaint response query: '.$conn->error);
		$complaintResponseError=true;
	}elseif(!$newComplaintResponseStmt->bind_param('i',$uid)||!$newComplaintResponseStmt->execute()){
		error_log('Could not load unseen complaint responses: '.$newComplaintResponseStmt->error);
		$complaintResponseError=true;
	}else{
		$newComplaintResponses=$newComplaintResponseStmt->get_result()->fetch_all(MYSQLI_ASSOC);
	}
	if($newComplaintResponses&&empty($_SESSION['complaint_response_popup_csrf'])){
		$_SESSION['complaint_response_popup_csrf']=bin2hex(random_bytes(32));
	}
	$clientTasksStmt=$conn->prepare('SELECT t.id,t.token_no,t.service_type,t.department,t.preferred_date,t.preferred_time,t.status,EXISTS(SELECT 1 FROM feedback f WHERE f.token_id=t.id AND f.user_id=t.user_id) AS feedback_submitted FROM tokens t WHERE t.user_id=? ORDER BY t.id DESC');
	$clientTasksStmt->bind_param('i',$uid);
	$clientTasksStmt->execute();
	$clientTasks=$clientTasksStmt->get_result()->fetch_all(MYSQLI_ASSOC);
	foreach($clientTasks as $clientTask){
		if(in_array($clientTask['status'],['pending','issued'],true)) $clientPendingCount++;
		if($clientTask['status']==='completed') $clientCompletedCount++;
	}
}
$title=$department!==null?'Officer Registration - '.$departmentName.' Dashboard':'Dashboard / පුවරුව';
$pageStyles=['assets/completion.css','assets/client-status.css','assets/access-card.css','assets/dashboard.css'];
if($r==='passenger') $pageStyles[]='assets/client-theme.css';
if($showStaffNavigation) $pageStyles[]='assets/admin-dashboard.css';
include 'includes/header.php';
?>
<?php if($r==='passenger' && $completionNotifications):$popupNotification=$completionNotifications[0];?>
<dialog class="completion-popup" id="completionPopup" aria-labelledby="completionPopupTitle" aria-describedby="completionPopupDescription">
	<div class="completion-popup-header"><span class="badge">TASK COMPLETED / කාර්යය සම්පූර්ණයි</span><button class="completion-popup-close" type="button" data-close-completion aria-label="Close completion message / සම්පූර්ණ කිරීමේ පණිවිඩය වසන්න">×</button></div>
	<h2 id="completionPopupTitle">Your task is complete / ඔබගේ කාර්යය සම්පූර්ණයි</h2>
	<p id="completionPopupDescription"><strong><?=h($popupNotification['service_type'])?></strong> (<?=h($popupNotification['token_no'])?>) has been completed. / සම්පූර්ණ කර ඇත.</p>
	<p class="muted">Please share your feedback about this service. / මෙම සේවාව පිළිබඳ ඔබගේ අදහස් ලබා දෙන්න.</p>
	<div class="completion-popup-actions"><a class="primary-btn" href="feedback.php?token=<?=(int)$popupNotification['token_id']?>">Give feedback now / දැන් ප්‍රතිචාර ලබා දෙන්න</a><button class="secondary-btn" type="button" data-close-completion>Later / පසුව</button></div>
</dialog>
<script>
const completionPopup=document.getElementById('completionPopup');
completionPopup?.querySelectorAll('[data-close-completion]').forEach(button=>button.addEventListener('click',()=>completionPopup.close()));
completionPopup?.addEventListener('click',event=>{if(event.target===completionPopup)completionPopup.close()});
if(completionPopup?.showModal)completionPopup.showModal();
</script>
<?php endif;?>
<?php if($r==='passenger' && $newComplaintResponses):?>
<dialog class="completion-popup complaint-response-popup" id="complaintResponsePopup" aria-labelledby="complaintResponsePopupTitle">
	<div class="completion-popup-header"><span class="badge">COMPLAINT RESPONSE / පැමිණිල්ලට පිළිතුර</span><button class="completion-popup-close" type="button" data-close-complaint-response aria-label="Close complaint response notification">×</button></div>
	<h2 id="complaintResponsePopupTitle">A response to your complaint has arrived</h2>
	<div class="complaint-response-popup-list">
		<?php foreach($newComplaintResponses as $newComplaintResponse):?>
			<article class="complaint-response-popup-item">
				<p class="muted"><?=h($complaintResponseCategoryLabels[$newComplaintResponse['category']]??'Complaint')?> · Replied on / පිළිතුරු දිනය: <?=h($formatComplaintResponseTimestamp($newComplaintResponse['responded_at']??null))?></p>
				<p><?=nl2br(h($newComplaintResponse['response']))?></p>
			</article>
		<?php endforeach;?>
	</div>
	<div class="completion-popup-actions"><button class="primary-btn" type="button" data-close-complaint-response>Close</button></div>
</dialog>
<script>
const complaintResponsePopup=document.getElementById('complaintResponsePopup');
complaintResponsePopup?.querySelectorAll('[data-close-complaint-response]').forEach(button=>button.addEventListener('click',()=>complaintResponsePopup.close()));
complaintResponsePopup?.addEventListener('click',event=>{if(event.target===complaintResponsePopup)complaintResponsePopup.close()});
function showComplaintResponsePopup(){if(complaintResponsePopup?.showModal)complaintResponsePopup.showModal()}
const activeCompletionPopup=document.getElementById('completionPopup');
if(activeCompletionPopup?.open)activeCompletionPopup.addEventListener('close',showComplaintResponsePopup,{once:true});
else showComplaintResponsePopup();
complaintResponsePopup?.addEventListener('close',()=>{
	const markSeenData=new FormData();
	markSeenData.append('action','mark_complaint_responses_seen');
	markSeenData.append('csrf_token',<?=json_encode($_SESSION['complaint_response_popup_csrf'],JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>);
	<?=json_encode(array_map('intval',array_column($newComplaintResponses,'id')),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>.forEach(id=>markSeenData.append('response_ids[]',String(id)));
	fetch('dashboard.php',{method:'POST',body:markSeenData,credentials:'same-origin',keepalive:true}).then(response=>{
		if(!response.ok)throw new Error('HTTP '+response.status);
	}).catch(error=>console.error('Could not mark complaint responses as seen:',error));
},{once:true});
</script>
<?php endif;?>
<div class="page dashboard-page<?=$r==='passenger'?' dashboard-page--client':($department!==null?' dashboard-page--'.h($department):'')?>"><div class="section-title"><div><span class="badge"><?=$r==='passenger'?'CLIENT / සේවාලාභියා':($department!==null?h($departmentName):h(strtoupper(str_replace('_',' ',$r))))?></span><h2><?=h($title)?></h2><p class="muted">Welcome, <?=h($name)?>. / සාදරයෙන් පිළිගනිමු, <?=h($name)?>.</p></div><div class="dashboard-title-actions"><?php if(can_register_officers()):?><a class="primary-btn" href="officer_register.php">Officer Registration</a><?php endif;?><a class="danger-btn logout-btn" href="logout.php">Logout / පිටවීම</a></div></div>
<?php if(isset($_GET['officer_created'])):?><div class="notice success" role="status">Officer account created successfully.</div><?php endif;?>
<?php if($canUpdateStatus && isset($_GET['task_updated']) && $_GET['task_updated']==='1'):?><div class="notice success" role="status">Task status saved.</div><?php endif;?>
<?php if($notificationError!==''):?><div class="notice danger" role="alert"><?=h($notificationError)?></div><?php endif;?>
<?php foreach($completionNotifications as $notification):?><div class="notice success" role="status"><strong>Task completed / කාර්යය සම්පූර්ණයි:</strong> <?=h($notification['service_type'])?> (<?=h($notification['token_no'])?>). <a class="table-link" href="feedback.php?token=<?=(int)$notification['token_id']?>">Give feedback now / දැන් ප්‍රතිචාර ලබා දෙන්න</a></div><?php endforeach;?>
<section class="dashboard-welcome" aria-label="Dashboard overview">
	<div class="dashboard-welcome-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 11.5 12 4l9 7.5v8a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 19.5z"/><path d="M9 21v-7h6v7"/></svg></div>
	<div><span class="dashboard-welcome-label"><?=$r==='passenger'?'YOUR SPRPTA WORKSPACE / ඔබගේ SPRPTA සේවා පුවරුව':'YOUR SPRPTA WORKSPACE'?></span><h3><?= $r==='passenger'?'Your transport services, all in one place / ඔබගේ සියලු ප්‍රවාහන සේවා එකම ස්ථානයක':($department!==null?$departmentName.' section overview':'Authority management overview')?></h3><p><?php if($r==='passenger'):?>Track service requests, view updates, and share feedback from your dashboard. / ඔබගේ සේවා ඉල්ලීම් සහ යාවත්කාලීන තොරතුරු බලමින් ප්‍රතිචාර ලබා දෙන්න.	<?php elseif($department!==null):?>Review section requests, keep client records up to date, and follow task progress.<?php elseif($r==='data_entry'):?>Manage authority records and keep transport service information current.<?php else:?>Use your dashboard shortcuts to oversee service requests, accounts, and authority operations.<?php endif;?></p></div>
</section>
<?php if($clientRegistrationNotice!==''):?><div class="notice success" role="status"><?=h($clientRegistrationNotice)?></div><?php endif;?>
<?php if($showStaffNavigation):?>
<div class="admin-dashboard-layout">
	<aside class="admin-dashboard-sidebar" aria-label="Staff dashboard navigation">
		<div class="admin-sidebar-header">
			<a class="admin-sidebar-brand" href="index.php"><span aria-hidden="true">SPRPTA</span></a>
			<span class="admin-sidebar-menu-label">Menu <span aria-hidden="true">⌄</span></span>
		</div>
		<nav>
			<a href="admin/tokens.php"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H20v14H6.5A2.5 2.5 0 0 1 4 16.5z"/><path d="M4 8h16M8 5v3m0 11v-3m4-6h4"/></svg><span>Client's Tokens</span></a>
			<?php if(in_array($r,['admin','super_admin'],true)):?>
				<a href="admin/feedback.php"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-4 2 1.5-4A7.5 7.5 0 1 1 20 11.5Z"/><path d="m12.5 7 .9 2.1 2.3.2-1.8 1.4.6 2.2-2-1.2-2 1.2.6-2.2-1.8-1.4 2.3-.2z"/></svg><span>Feedback</span></a>
				<a href="admin/complaints.php"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg><span>Complaint</span></a>
			<?php endif;?>
			<a href="admin/passengers.php"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1zm13-9a3 3 0 1 0 0-6m1 9a5 5 0 0 1 4 5"/></svg><span>Client</span></a>
			<a href="admin/officers.php"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3"/><path d="M5 20v-1a7 7 0 0 1 14 0v1zm4-12V5l3-2 3 2v3"/></svg><span>Officer Records</span></a>
			<?php if(in_array($r,['admin','data_entry','super_admin'],true)):?>
				<?php if(in_array($r,['data_entry','super_admin'],true)):?><a href="admin/data_entry.php"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19.5V21h1.5L19 7.5 16.5 5 4 17.5z"/><path d="m14.5 7 2.5 2.5"/></svg><span>Data Entry</span></a><?php endif;?>
				<a href="admin/data_entry.php?tab=documents"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8"/><path d="M13 3v5h5m-5-5 5 5m-2 8 3-3 2 2-3 3-3 1z"/></svg><span>Edit Document</span></a>
			<?php endif;?>
			<a href="documents.php"><svg class="admin-sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l5 5v13H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h5M8 13h8m-8 4h8"/></svg><span>Document</span></a>
		</nav>
	</aside>
	<div class="admin-dashboard-main">
<?php endif;?>
<?php if($r==='passenger'):?>
<section class="client-dashboard-tools" aria-label="Client services / සේවාලාභී සේවා">
	<div class="client-dashboard-primary">
		<nav class="client-dashboard-actions" aria-label="Client shortcuts / සේවාලාභී කෙටිමං">
			<a class="client-dashboard-action client-dashboard-action-token" href="token.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8m-8 4h8m-8 4h4"/></svg><span>Get Token / ටෝකනයක් ලබාගන්න</span></a>
			<a class="client-dashboard-action client-dashboard-action-documents" href="documents.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l5 5v13H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h5M8 13h8m-8 4h8"/></svg><span>Documents</span></a>
			<a class="client-dashboard-action client-dashboard-action-officers" href="officers.php"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1m1-9a3 3 0 1 0 0-6m1 9a5 5 0 0 1 4 5"/></svg><span>Officer Directory / නිලධාරී නාමාවලිය</span></a>
			<a class="client-dashboard-action client-dashboard-action-complaint" href="complaint.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg><span>Make a Complaint / පැමිණිල්ලක් ඉදිරිපත් කරන්න</span></a>
			<a class="client-dashboard-action client-dashboard-action-feedback" href="feedback.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H7l-4 2 1.5-4A7.5 7.5 0 1 1 20 11.5Z"/><path d="m12.5 7 .9 2.1 2.3.2-1.8 1.4.6 2.2-2-1.2-2 1.2.6-2.2-1.8-1.4 2.3-.2z"/></svg><span>Feedback / ප්‍රතිචාර</span></a>
		</nav>
		<div class="client-document-guide">
			<strong><?=h($clientDocumentSection['title'])?></strong>
			<div class="client-document-link-grid" lang="<?=h(lang())?>">
				<?php foreach($clientDocumentSection['documents'] as $document):?>
					<a href="<?=h(BASE_URL.'/documents/'.$document['file'])?>" download><span class="document-pdf-icon" aria-hidden="true">PDF</span><span><?=h($document['label'])?></span></a>
				<?php endforeach;?>
			</div>
		</div>
	</div>
</section>
<?php endif;?>
<?php if($r==='passenger'&&($complaintResponses||$complaintResponseError)):?>
<section class="card client-complaint-responses" aria-labelledby="client-complaint-responses-title">
	<h3 id="client-complaint-responses-title">Complaint responses / පැමිණිලි සඳහා පිළිතුරු</h3>
	<?php if($complaintResponseError):?><div class="notice danger" role="alert">Complaint responses could not be loaded. Please try again later.</div><?php endif;?>
	<?php foreach($complaintResponses as $complaintResponse):?>
		<article class="client-complaint-response">
			<p class="muted"><?=h($complaintResponseCategoryLabels[$complaintResponse['category']]??'Complaint')?></p>
			<p class="muted">Replied on / පිළිතුරු දිනය: <time><?=h($formatComplaintResponseTimestamp($complaintResponse['responded_at']??null))?></time></p>
			<p><?=nl2br(h($complaintResponse['response']))?></p>
		</article>
	<?php endforeach;?>
</section>
<?php endif;?>
<?php if($r==='passenger'):?>
<section class="card client-status-card" aria-labelledby="client-status-title">
	<h3 id="client-status-title">My Tasks / මගේ කාර්යයන්</h3>
	<div class="client-status-counts" aria-label="Filter tasks by status / තත්ත්වය අනුව කාර්යයන් වෙන් කරන්න">
		<button class="client-status-filter client-status-filter-pending" type="button" data-status-filter="pending" aria-pressed="false" <?=$clientPendingCount===0?'disabled':''?>>
			<span>Pending / In progress / පොරොත්තුවෙන් / ක්‍රියාත්මකයි</span><strong><?=$clientPendingCount?></strong>
		</button>
		<button class="client-status-filter client-status-filter-completed" type="button" data-status-filter="completed" aria-pressed="false" <?=$clientCompletedCount===0?'disabled':''?>>
			<span>Completed / සම්පූර්ණයි</span><strong><?=$clientCompletedCount?></strong>
		</button>
	</div>
	<?php if(!$clientTasks):?><div class="notice info" role="status">You have no tasks yet. Create a token to request a service. / ඔබට තවම කාර්යයන් නොමැත. සේවාවක් ඉල්ලා සිටීමට ටෝකනයක් සාදන්න.</div><?php else:?>
	<div class="table-wrap"><table class="table" id="clientTasksTable">
		<thead><tr><th>Token / ටෝකනය</th><th>Task / කාර්යය</th><th>Section / අංශය</th><th>Preferred date / කැමති දිනය</th><th>Preferred time / කැමති වේලාව</th><th>Status / තත්ත්වය</th><th>Feedback / ප්‍රතිචාර</th></tr></thead>
		<tbody><?php foreach($clientTasks as $clientTask):$taskStatusLabel=$clientTask['status']==='completed'?'Completed / සම්පූර්ණයි':($clientTask['status']==='cancelled'?'Cancelled / අවලංගුයි':($clientTask['status']==='issued'?'In progress / ක්‍රියාත්මකයි':'Pending / පොරොත්තුවෙන්'));?><tr data-client-task-status="<?=h($clientTask['status'])?>">
			<td><strong><?=h($clientTask['token_no'])?></strong></td>
			<td><?=h($clientTask['service_type'])?></td>
			<td><?=h(department_label($clientTask['department']??''))?></td>
			<td><?=h($clientTask['preferred_date'])?></td>
			<td><?=h($clientTask['preferred_time'])?></td>
			<td><span class="badge"><?=h($taskStatusLabel)?></span></td>
			<td><?php if($clientTask['status']==='completed' && !$clientTask['feedback_submitted']):?><a class="table-link" href="feedback.php?token=<?=(int)$clientTask['id']?>">Give feedback / ප්‍රතිචාර ලබා දෙන්න</a><?php elseif($clientTask['feedback_submitted']):?><span class="muted">Submitted / ඉදිරිපත් කර ඇත</span><?php else:?><span class="muted">Available after completion / සම්පූර්ණ වූ පසු ලබාගත හැක</span><?php endif;?></td>
		</tr><?php endforeach;?></tbody>
	</table></div>
	<?php endif;?>
	<script>
	const statusFilters=document.querySelectorAll('[data-status-filter]');
	const clientTaskRows=document.querySelectorAll('[data-client-task-status]');
	statusFilters.forEach(button=>button.addEventListener('click',()=>{
		const clearFilter=button.getAttribute('aria-pressed')==='true';
		const selectedStatus=clearFilter?'':button.dataset.statusFilter;
		statusFilters.forEach(filter=>filter.setAttribute('aria-pressed',String(filter===button&&!clearFilter)));
		clientTaskRows.forEach(row=>{
			const rowStatus=row.dataset.clientTaskStatus;
			const matches=selectedStatus===''||(selectedStatus==='pending'&&['pending','issued'].includes(rowStatus))||(selectedStatus==='completed'&&rowStatus==='completed');
			row.hidden=!matches;
		});
	}));
	</script>
</section>
<?php endif;?>
<?php if($r!=='passenger'):?><div class="dashboard-grid">
	<a class="dash-card dashboard-card-link dash-card-tokens" href="admin/tokens.php" aria-label="Open token records"><div class="muted">Token</div><strong><?=$tokenCount?></strong></a>
	<?php if($department!==null):?><a class="dash-card dashboard-card-link dash-card-completed" href="admin/tokens.php?status=completed" aria-label="Open completed list"><div class="muted">Completed List</div><strong><?=$completedCount?></strong></a><a class="dash-card dashboard-card-link dash-card-pending" href="admin/tokens.php?status=pending" aria-label="Open pending list"><div class="muted">Pending List</div><strong><?=$pendingCount?></strong></a><?php endif;?>
	<a class="dash-card dashboard-card-link dash-card-documents" href="documents.php" aria-label="Open documents"><div class="muted">Documents</div><strong><?=$docCount?></strong></a>
	<?php if(is_staff()):?><a class="dash-card dashboard-card-link dash-card-clients" href="admin/passengers.php" aria-label="Open client records"><div class="muted">Clients</div><strong><?=$passCount?></strong></a><?php if($canViewOperationalData):?><a class="dash-card dashboard-card-link dash-card-vehicles" href="admin/data_entry.php?tab=vehicles" aria-label="Open vehicle records"><div class="muted">Vehicles</div><strong><?=$vehicleCount?></strong></a><a class="dash-card dashboard-card-link dash-card-stands" href="admin/data_entry.php?tab=stands" aria-label="Open bus stand records"><div class="muted">Bus Stands</div><strong><?=$standCount?></strong></a><?php endif;?><?php if($canViewAdminReports):?><a class="dash-card dashboard-card-link dash-card-feedback" href="admin/feedback.php" aria-label="Open feedback records"><div class="muted">Feedback</div><strong><?=$feedbackCount?></strong></a><a class="dash-card dashboard-card-link dash-card-complaints" href="admin/complaints.php" aria-label="Open complaint records"><div class="muted">Complaints</div><strong><?=$complaintCount?></strong></a><?php endif;?><?php endif;?>
</div><?php endif;?>
<?php if($canViewDashboardCharts):?>
<section class="dashboard-visualizations" aria-labelledby="dashboard-visualizations-title">
	<div class="dashboard-visualizations-heading">
		<div><span class="dashboard-visualizations-eyebrow">Authority insights</span><h3 id="dashboard-visualizations-title">Data Visualization</h3></div>
		<p>Recent client requests and feedback progress</p>
	</div>
	<?php if($chartDataError):?><div class="notice danger" role="alert">Some chart data could not be loaded. Please try again later.</div><?php endif;?>
	<div class="row dashboard-visualizations-row">
		<div class="col-lg-7 dashboard-visualizations-column">
			<article class="dashboard-chart-card" aria-labelledby="monthly-tokens-title">
				<div class="dashboard-chart-heading"><div><h4 id="monthly-tokens-title">Monthly Client Tokens Issued</h4><p>Last six months, including this month</p></div><span class="dashboard-chart-icon" aria-hidden="true">↗</span></div>
				<div class="dashboard-chart-canvas"><canvas id="monthlyTokensChart" role="img" aria-label="Monthly client tokens issued for the last six months"></canvas></div>
				<p class="dashboard-chart-empty" id="monthlyTokensEmpty" role="status" hidden>No token records for this period yet.</p>
			</article>
		</div>
		<div class="col-lg-5 dashboard-visualizations-column">
			<article class="dashboard-chart-card" aria-labelledby="feedback-status-title">
				<div class="dashboard-chart-heading"><div><h4 id="feedback-status-title">Feedback Status Overview</h4><p>Resolved requests have feedback; pending requests are awaiting feedback</p></div><span class="dashboard-chart-icon" aria-hidden="true">◌</span></div>
				<div class="dashboard-chart-canvas dashboard-chart-canvas-doughnut"><canvas id="feedbackStatusChart" role="img" aria-label="Feedback status overview for resolved, pending, and in-progress requests"></canvas></div>
				<p class="dashboard-chart-empty" id="feedbackStatusEmpty" role="status" hidden>No feedback-related requests yet.</p>
			</article>
		</div>
	</div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
	const monthlyLabels = <?=json_encode($monthlyTokenLabels,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
	const monthlyCounts = <?=json_encode($monthlyTokenCounts,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
	const feedbackLabels = <?=json_encode(array_keys($feedbackStatusCounts),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
	const feedbackCounts = <?=json_encode(array_values($feedbackStatusCounts),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>;
	const chartCopyByLanguage = {
		en: { clientTokens: 'Client tokens', resolved: 'Resolved', pending: 'Pending', inProgress: 'In progress' },
		si: { clientTokens: 'සේවාලාභී ටෝකන', resolved: 'විසඳා ඇත', pending: 'පොරොත්තුවෙන්', inProgress: 'ක්‍රියාත්මකයි' },
		ta: { clientTokens: 'வாடிக்கையாளர் டோக்கன்கள்', resolved: 'தீர்க்கப்பட்டது', pending: 'நிலுவையில்', inProgress: 'செயல்பாட்டில்' }
	};
	const chartCopy = chartCopyByLanguage[document.documentElement.lang] || chartCopyByLanguage.si;
	const localizedFeedbackLabels = {
		Resolved: chartCopy.resolved,
		Pending: chartCopy.pending,
		'In Progress': chartCopy.inProgress
	};
	const chartFeedbackLabels = feedbackLabels.map(label => localizedFeedbackLabels[label] || label);
	const emptyStates = [
		['monthlyTokensEmpty', monthlyCounts],
		['feedbackStatusEmpty', feedbackCounts]
	];
	emptyStates.forEach(([elementId, values]) => {
		const element = document.getElementById(elementId);
		if (element) element.hidden = !values.some(value => value > 0);
	});

	if (typeof window.Chart === 'undefined') {
		emptyStates.forEach(([elementId]) => {
			const element = document.getElementById(elementId);
			if (element) {
				element.hidden = false;
				element.textContent = 'Charts could not be loaded. Please check your connection and refresh.';
			}
		});
		return;
	}

	const monthlyCanvas = document.getElementById('monthlyTokensChart');
	if (monthlyCanvas) {
		new Chart(monthlyCanvas, {
			type: 'line',
			data: {
				labels: monthlyLabels,
				datasets: [{
					label: chartCopy.clientTokens,
					data: monthlyCounts,
					borderColor: '#16834a',
					backgroundColor: 'rgba(22, 131, 74, 0.12)',
					pointBackgroundColor: '#16834a',
					pointBorderColor: '#ffffff',
					pointBorderWidth: 2,
					pointRadius: 4,
					fill: true,
					tension: 0.35
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				plugins: { legend: { display: false } },
				scales: {
					y: { beginAtZero: true, ticks: { precision: 0 } },
					x: { grid: { display: false } }
				}
			}
		});
	}

	const feedbackCanvas = document.getElementById('feedbackStatusChart');
	if (feedbackCanvas) {
		new Chart(feedbackCanvas, {
			type: 'doughnut',
			data: {
				labels: chartFeedbackLabels,
				datasets: [{
					data: feedbackCounts,
					backgroundColor: ['#16834a', '#e3a72f', '#3d8b72'],
					borderColor: '#ffffff',
					borderWidth: 3,
					hoverOffset: 6
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,
				cutout: '66%',
				plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } } }
			}
		});
	}
})();
</script>
<?php endif;?>
<?php if($department!==null):
	$taskQuery=$conn->prepare('SELECT id,token_no,full_name,service_type,created_at,preferred_date,preferred_time,status,status_comment,completion_comment FROM tokens WHERE department=? ORDER BY id DESC LIMIT 8');
	$taskQuery->bind_param('s',$department);
	$taskQuery->execute();
	$departmentTasksRows=$taskQuery->get_result();
?>
<div class="card department-dashboard department-task-card">
	<h3><?=h($departmentName)?> Section Tasks</h3>
	<div class="table-wrap"><table class="table">
		<thead><tr><th>Token</th><th>Client</th><th>Task</th><th>Token issued at</th><th>Appointment date</th><th>Appointment time</th><th>Status</th><?php if($canUpdateStatus):?><th>Update</th><?php endif;?><th>Officer comment</th></tr></thead>
		<tbody><?php while($task=$departmentTasksRows->fetch_assoc()):$taskIssuedAt=$task['created_at']?date('Y-m-d H:i',strtotime($task['created_at'])):'—';$taskStatusFormId='dashboard-task-status-'.(int)$task['id'];?>
			<tr>
				<td><?=h($task['token_no'])?></td><td><?=h($task['full_name'])?></td><td><?=h($task['service_type'])?></td>
				<td><?=h($taskIssuedAt)?></td><td><?=h($task['preferred_date'])?></td><td><?=h($task['preferred_time'])?></td>
				<td><?=h($task['status']==='completed'?'Completed':'Pending')?></td>
				<?php if($canUpdateStatus):?><td><form id="<?=h($taskStatusFormId)?>" class="department-task-status-form" method="post" action="admin/tokens.php">
					<input type="hidden" name="token_id" value="<?=(int)$task['id']?>">
					<input type="hidden" name="csrf_token" value="<?=h($taskStatusCsrfToken)?>">
					<input type="hidden" name="return_to" value="dashboard">
					<select name="status" aria-label="Task status">
						<option value="pending" <?=$task['status']!=='completed'?'selected':''?>>Pending</option>
						<option value="completed" <?=$task['status']==='completed'?'selected':''?>>Completed</option>
					</select>
					<button class="soft-btn" type="submit">Save</button>
				</form></td><?php endif;?>
				<td data-user-content><?php $taskComment=trim((string)($task['completion_comment']??''));if($taskComment==='') $taskComment=trim((string)($task['status_comment']??''));?><?=$taskComment!==''?nl2br(h($taskComment)):'—'?></td>
			</tr>
		<?php endwhile;?></tbody>
	</table></div>
	<a class="table-link" href="admin/tokens.php">Open section task manager</a>
</div>
<?php
	$customerQuery=$conn->prepare('SELECT u.full_name,p.customer_type,p.nic,p.phone FROM users u JOIN passenger_profiles p ON p.user_id=u.id WHERE p.department=? ORDER BY u.id DESC LIMIT 8');
	$customerQuery->bind_param('s',$department);
	$customerQuery->execute();
	$sectionClients=$customerQuery->get_result();
?>
<div class="card department-dashboard department-client-card">
	<h3><?=h($departmentName)?> Section Clients</h3>
	<div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Client type</th><th>NIC</th><th>Phone</th></tr></thead><tbody>
		<?php while($customer=$sectionClients->fetch_assoc()):?><tr><td><?=h($customer['full_name'])?></td><td><?=h($customer['customer_type'])?></td><td><?=h($customer['nic'])?></td><td><?=h($customer['phone'])?></td></tr><?php endwhile;?>
	</tbody></table></div>
	<a class="table-link" href="admin/passengers.php">Open section customer records</a>
</div>
<?php endif;?>
<?php if($showStaffNavigation):?></div></div><?php endif;?>
<section class="access-card" aria-labelledby="access-card-title">
	<div class="access-card-icon" aria-hidden="true">
		<svg viewBox="0 0 24 24"><path d="M12 3 4.5 6v5.2c0 4.6 3.2 7.8 7.5 9.8 4.3-2 7.5-5.2 7.5-9.8V6L12 3Z"/><path d="m9 12 2 2 4-4"/></svg>
	</div>
	<div class="access-card-content">
		<div class="access-card-heading">
				<div><span class="access-card-eyebrow"><?=$r==='passenger'?'YOUR WORKSPACE / ඔබගේ සේවා පුවරුව':'YOUR WORKSPACE'?></span><h3 id="access-card-title">Access</h3></div>
				<span class="access-card-role"><?=$r==='passenger'?'CLIENT / සේවාලාභියා':h(strtoupper(str_replace('_',' ',$r)))?></span>
		</div>
		<p><?php if($r==='super_admin'):?>Full system access: token records, feedback, passengers, officer accounts, data entry, FAQ/AI knowledge and documents.<?php elseif($r==='admin'):?>Administrative access: token records, passenger and officer accounts, feedback and documents.<?php elseif($r==='data_entry'):?>Data Entry access: enter, edit and delete operational data, passenger and officer records, vehicles, bus stands, services and FAQ knowledge.<?php elseif($department!==null):?><?=h($departmentName)?> section access: review assigned token requests, manage client and officer records, and view documents.<?php else:?>Client access: registration, token requests, documents, officer directory and SPRPTA support. / සේවාලාභී ප්‍රවේශය: ලියාපදිංචිය, ටෝකන් ඉල්ලීම්, ලිපි ලේඛන, නිලධාරී නාමාවලිය සහ SPRPTA සහාය.<?php endif;?></p>
	</div>
</section></div><?php include 'includes/footer.php'; ?>