<?php
function date_filter_values($input){
	$fromValue=$input['from_date']??'';
	$toValue=$input['to_date']??'';
	$fromDate=is_string($fromValue)?trim($fromValue):'';
	$toDate=is_string($toValue)?trim($toValue):'';
	$isValidDate=static function($value){
		if(!is_string($value)||$value==='') return false;
		$date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
		return $date!==false&&$date->format('Y-m-d')===$value;
	};
	$error='';
	if((array_key_exists('from_date',$input)&&!is_string($fromValue))
		||(array_key_exists('to_date',$input)&&!is_string($toValue))
		||($fromDate!==''&&!$isValidDate($fromDate))
		||($toDate!==''&&!$isValidDate($toDate))){
		$error='Enter valid dates for the filter.';
	}elseif($fromDate!==''&&$toDate!==''&&$fromDate>$toDate){
		$error='The start date must be on or before the end date.';
	}
	if($error!==''){
		$fromDate='';
		$toDate='';
	}
	$toDateExclusive='';
	if($toDate!==''){
		$parsedToDate=DateTimeImmutable::createFromFormat('!Y-m-d',$toDate);
		$toDateExclusive=$parsedToDate->modify('+1 day')->format('Y-m-d');
	}
	return [
		'from_date'=>$fromDate,
		'to_date'=>$toDate,
		'to_date_exclusive'=>$toDateExclusive,
		'error'=>$error
	];
}

function bind_query_parameters($statement,$types,&$values){
	if($types==='') return true;
	$parameters=[$types];
	foreach($values as $index=>$value) $parameters[]=&$values[$index];
	return call_user_func_array([$statement,'bind_param'],$parameters);
}
