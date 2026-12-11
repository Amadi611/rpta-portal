<?php
$transferRequirements=[
	'en'=>[
		'Annual Revenue License',
		'Insurance / Unlimited Insurance Certificate',
		"Driver's License and Certificate",
		"Conductor's License.",
		'Bus Certificate of Fitness'
	],
	'si'=>[
		'වාර්ෂික ආදායම් බලපත්‍රය',
		'රක්ෂණ සහතිකය / අසීමිත රක්ෂණ සහතිකය',
		'රියදුරු බලපත්‍රය සහ වෛද්‍ය සහතිකය',
		'කොන්දොස්තර බලපත්‍රය.',
		'බස් රථයේ යෝග්‍යතා සහතිකය'
	],
	'ta'=>[
		'Annual Revenue License',
		'Insurance / Unlimited Insurance Certificate',
		"Driver's License and Certificate",
		"Conductor's License.",
		'Bus Certificate of Fitness'
	]
];
$transferChecklistTitles=[
	'en'=>'Other documents required for a bus transfer:',
	'si'=>'බස් රථයක් මාරු කිරීම සඳහා අවශ්‍ය අනෙකුත් ලේඛන:',
	'ta'=>'பேருந்து பரிமாற்றத்திற்குத் தேவையான பிற ஆவணங்கள்:'
];
return [
	'bus-transfer'=>[
		'title'=>[
			'en'=>'Bus Transfer',
			'si'=>'බස් රථ මාරුව',
			'ta'=>'பேருந்துகளைப் பரிமாற்றுதல்'
		],
		'checklist_title'=>$transferChecklistTitles,
		'required_documents'=>$transferRequirements,
		'application'=>[
			'en'=>[
				'title'=>'Official application form',
				'description'=>'Download the SPRPTA bus transfer application to complete and submit.',
				'button'=>'Download application PDF'
			],
			'si'=>[
				'title'=>'නිල අයදුම්පත්‍රය',
				'description'=>'පුරවා ඉදිරිපත් කිරීම සඳහා SPRPTA බස් රථ මාරු කිරීමේ අයදුම්පත බාගන්න.',
				'button'=>'අයදුම්පත් PDF බාගන්න'
			],
			'ta'=>[
				'title'=>'அதிகாரப்பூர்வ விண்ணப்பப் படிவம்',
				'description'=>'பூர்த்தி செய்து சமர்ப்பிக்க SPRPTA பேருந்து பரிமாற்ற விண்ணப்பத்தைப் பதிவிறக்கவும்.',
				'button'=>'விண்ணப்ப PDF பதிவிறக்கவும்'
			]
		],
		'pdf_path'=>'documents/SPRPTA-OPR-FO-01-Bus-Transfer-Application.pdf',
		'pdf_download_name'=>'SPRPTA-OPR-FO-01-Bus-Transfer-Application.pdf'
	],
	'issue-new-permits'=>[
		'title'=>[
			'en'=>'Issue New Permits',
			'si'=>'නව බලපත්‍ර නිකුත් කිරීම',
			'ta'=>'புதிய உரிமங்களை வழங்குதல்'
		],
		'checklist_title'=>[
			'en'=>'Other required documents:',
			'si'=>'අවශ්‍ය අනෙකුත් ලේඛන:',
			'ta'=>'தேவையான பிற ஆவணங்கள்:'
		],
		'required_documents'=>$transferRequirements,
		'application'=>[
			'en'=>[
				'title'=>'Issuance of New Permits',
				'description'=>'Use this form to apply for, extend, or amend a regular passenger service permit.',
				'button'=>'Application for Issuance of New Licenses'
			],
			'si'=>[
				'title'=>'නව බලපත්‍ර නිකුත් කිරීම',
				'description'=>'නිත්‍ය මගී සේවා අවසර පත්‍රයක් ඉල්ලුම් කිරීමට, දීර්ඝ කිරීමට හෝ සංශෝධනය කිරීමට මෙම පෝරමය භාවිතා කරන්න.',
				'button'=>'නව බලපත්‍ර නිකුත් කිරීම සඳහා අයදුම්පත'
			],
			'ta'=>[
				'title'=>'புதிய உரிமங்களை வழங்குதல்',
				'description'=>'நிரந்தர பயணிகள் சேவை அனுமதிப்பத்திரத்தைப் பெற, நீட்டிக்க அல்லது திருத்த இந்தப் படிவத்தைப் பயன்படுத்தவும்.',
				'button'=>'புதிய உரிமங்களை வழங்குவதற்கான விண்ணப்பம்'
			]
		],
		'pdf_path'=>'documents/SPRPTA-OPR-FO-01-Bus-Transfer-Application.pdf',
		'pdf_download_name'=>'SPRPTA-OPR-FO-01-Passenger-Service-Permit-Application.pdf'
	]
];
