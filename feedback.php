<?php
require_once __DIR__.'/config.php';
$isPassengerFeedback=logged_in() && role()==='passenger';
if(logged_in() && !$isPassengerFeedback) redirect('dashboard.php');

$title='Client Feedback / සේවාලාභී ප්‍රතිචාර';
$userId=$isPassengerFeedback?(int)$_SESSION['user']['id']:null;
$requestedTokenId=(int)($_GET['token']??0);
if($isPassengerFeedback && $requestedTokenId>0){
    $tokenStmt=$conn->prepare('SELECT id,token_no,service_type,preferred_date FROM tokens WHERE user_id=? AND id=? LIMIT 1');
    $tokenStmt->bind_param('ii',$userId,$requestedTokenId);
}elseif($isPassengerFeedback){
    $tokenStmt=$conn->prepare('SELECT id,token_no,service_type,preferred_date FROM tokens WHERE user_id=? ORDER BY id DESC LIMIT 1');
    $tokenStmt->bind_param('i',$userId);
}else{
    $token=null;
}
if($isPassengerFeedback){
    $tokenStmt->execute();
    $token=$tokenStmt->get_result()->fetch_assoc();
    if(!$token) redirect('token.php');
    $tokenId=(int)$token['id'];
    $existingFeedbackStmt=$conn->prepare('SELECT id FROM feedback WHERE user_id=? AND token_id=? LIMIT 1');
    $existingFeedbackStmt->bind_param('ii',$userId,$tokenId);
    $existingFeedbackStmt->execute();
    $alreadySubmitted=(bool)$existingFeedbackStmt->get_result()->fetch_assoc();
}else{
    $tokenId=0;
    $alreadySubmitted=false;
    if(empty($_SESSION['public_feedback_csrf'])) $_SESSION['public_feedback_csrf']=bin2hex(random_bytes(32));
}
$posted=static function($key,$default=''){
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
};
$rating=$posted('rating');
$satisfied=$posted('satisfied');
$opinion=$posted('opinion');
$suggestions=$posted('suggestions');
$error='';

if($_SERVER['REQUEST_METHOD']==='POST' && !$alreadySubmitted){
    if(!$isPassengerFeedback && !hash_equals($_SESSION['public_feedback_csrf'],$posted('csrf_token'))){
        $error='Your session expired. Please refresh the page and try again.';
    }elseif(!in_array($rating,['1','2','3','4'],true)) $error='Please choose a service rating.';
    elseif(!in_array($satisfied,['yes','no'],true)) $error='Please tell us whether you were satisfied.';
    elseif(strlen($opinion)>210 || strlen($suggestions)>210) $error='Please keep each response under 210 characters.';
    else{
        $ratingValue=(int)$rating;
        $noteValue=trim('Institution opinion: '.$opinion.' | Suggestions: '.$suggestions);
        if($isPassengerFeedback){
            $service=$token['service_type'];
            $serviceDate=$token['preferred_date'];
            $stmt=$conn->prepare('INSERT INTO feedback(user_id,token_id,rating,note,service_area,recommend,service_date) VALUES(?,?,?,?,?,?,?)');
            if($stmt){
                $stmt->bind_param('iiissss',$userId,$tokenId,$ratingValue,$noteValue,$service,$satisfied,$serviceDate);
                if($stmt->execute()) redirect('feedback.php?token='.$tokenId.'&submitted=1');
            }
        }else{
            $serviceArea='public_feedback';
            $stmt=$conn->prepare('INSERT INTO feedback(user_id,token_id,rating,note,service_area,recommend,service_date) VALUES(NULL,NULL,?,?,?,?,NULL)');
            if(!$stmt){
                error_log('Could not prepare public feedback insert: '.$conn->error);
            }else{
                $stmt->bind_param('isss',$ratingValue,$noteValue,$serviceArea,$satisfied);
                if($stmt->execute()){
                    $_SESSION['public_feedback_csrf']=bin2hex(random_bytes(32));
                    redirect('feedback.php?submitted=1');
                }
                error_log('Could not save public feedback: '.$stmt->error);
            }
        }
        $error='Your feedback could not be saved. Please try again.';
    }
}

$publicFeedbackSubmitted=!$isPassengerFeedback && isset($_GET['submitted']);
include 'includes/header.php';
?>
<div class="page narrow">
    <div class="section-title">
        <div><span class="badge"><?=$isPassengerFeedback?'CLIENT':'PUBLIC FEEDBACK'?></span><h2>Feedback / ප්‍රතිචාර</h2><p class="muted"><?=$isPassengerFeedback?'Tell us about your experience with the service.':'Share your feedback about our services and website.'?></p></div>
        <a class="secondary-btn" href="<?=$isPassengerFeedback?'dashboard.php':'index.php'?>"><?=$isPassengerFeedback?'← Dashboard':'← Home'?></a>
    </div>
    <?php if(isset($_GET['submitted'])):?><div class="feedback-success" role="status">Thank you. Your feedback has been recorded. / ස්තුතියි. ඔබගේ ප්‍රතිචාරය සටහන් කර ඇත.</div><?php elseif($alreadySubmitted):?><div class="feedback-success" role="status">You have already submitted feedback for this task. / මෙම කාර්යය සඳහා ඔබ ප්‍රතිචාර ලබා දී ඇත.</div><?php endif;?>
    <?php if($error!==''):?><div class="feedback-error" role="alert"><?=h($error)?></div><?php endif;?>
    <?php if(!$alreadySubmitted && !$publicFeedbackSubmitted):?>
    <form class="form-card feedback-form" method="post" action="<?=h(BASE_URL.'/feedback.php')?>">
        <h3>Service experience / සේවා අත්දැකීම</h3>
        <?php if($isPassengerFeedback):?><div class="notice info"><strong>Service:</strong> <?=h($token['service_type'])?> <span class="muted">| <?=h($token['preferred_date'])?> | <?=h($token['token_no'])?></span></div><?php else:?><div class="notice info">General feedback about the Authority's services and website.</div><input type="hidden" name="csrf_token" value="<?=h($_SESSION['public_feedback_csrf'])?>"><?php endif;?>

        <fieldset class="survey-group">
            <legend>How was the service? / සේවාව පිළිබඳ ඔබගේ අදහස</legend>
            <div class="rating-options">
                <?php foreach([4=>'Very good / ඉතා හොඳයි',3=>'Good / හොඳයි',2=>'Average / සාමාන්‍යයි',1=>'Poor / දුර්වලයි'] as $value=>$label):?>
                    <label class="rating-option"><input type="radio" name="rating" value="<?=$value?>" <?=$rating===(string)$value?'checked':''?> required><span class="rating-face" aria-hidden="true"><?=['','😞','😊','🙂','🤩'][$value]?></span><span><?=h($label)?></span></label>
                <?php endforeach;?>
            </div>
        </fieldset>

        <fieldset class="survey-group">
            <legend>Are you satisfied with our service? / අපගේ සේවාව පිළිබඳ ඔබ සෑහීමකට පත්වෙනවාද?</legend>
            <div class="choice-options">
                <label><input type="radio" name="satisfied" value="yes" <?=$satisfied==='yes'?'checked':''?> required> Yes / ඔව්</label>
                <label><input type="radio" name="satisfied" value="no" <?=$satisfied==='no'?'checked':''?> required> No / නැත</label>
            </div>
        </fieldset>

        <label for="opinion">Your opinion about this institution and its services / ආයතනය සහ සේවා පිළිබඳ ඔබගේ අදහස</label>
        <textarea id="opinion" name="opinion" rows="4" maxlength="210" placeholder="Share your opinion."><?=h($opinion)?></textarea>
        <label for="suggestions">New suggestions / නව යෝජනා</label>
        <textarea id="suggestions" name="suggestions" rows="4" maxlength="210" placeholder="Share a suggestion for improvement."><?=h($suggestions)?></textarea>
        <div class="form-actions"><button class="primary-btn" type="submit">Submit Feedback / ප්‍රතිචාරය යවන්න</button></div>
    </form>
    <?php endif;?>
</div>
<?php include 'includes/footer.php'; ?>