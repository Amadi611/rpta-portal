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
	'license-extension'=>[
		'title'=>[
			'en'=>'License Extension',
			'si'=>'බලපත්‍ර දීර්ඝ කිරීම',
			'ta'=>'உரிம நீட்டிப்பு'
		],
		'checklist_title'=>[
			'en'=>'Other documents required for a license extension:',
			'si'=>'බලපත්‍රයක් දීර්ඝ කිරීම සඳහා අවශ්‍ය අනෙකුත් ලේඛන:',
			'ta'=>'உரிமத்தை நீட்டிக்கத் தேவையான பிற ஆவணங்கள்:'
		],
		'required_documents'=>$transferRequirements,
		'application'=>[
			'en'=>[
				'title'=>'License Extension Application',
				'description'=>'Download the application to extend a passenger service permit.',
				'button'=>'Application for License Extension'
			],
			'si'=>[
				'title'=>'අවසර පත්‍රය දීර්ඝ කිරීමේ අයදුම්පත',
				'description'=>'මගී සේවා අවසර පත්‍රය දීර්ඝ කිරීම සඳහා මෙම අයදුම්පත භාවිතා කරන්න.',
				'button'=>'බලපත්‍ර දීර්ඝ කිරීමේ අයදුම්පත'
			],
			'ta'=>[
				'title'=>'உரிம நீட்டிப்பு விண்ணப்பம்',
				'description'=>'பயணிகள் சேவை அனுமதிப்பத்திரத்தை நீட்டிக்க இந்த விண்ணப்பத்தைப் பயன்படுத்தவும்.',
				'button'=>'உரிம நீட்டிப்பு விண்ணப்பம்'
			]
		],
		'pdf_path'=>'documents/Route_Permit_Extend_Application.pdf',
		'pdf_download_name'=>'Route_Permit_Extend_Application.pdf'
	],
	'conductor-licenses'=>[
		'title'=>[
			'en'=>'Conductor Licenses',
			'si'=>'කොන්දොස්තර බලපත්‍ර',
			'ta'=>'நடத்துநர் உரிமங்கள்'
		],
		'checklist_sections'=>[
			[
				'title'=>[
					'en'=>'Obtaining a New Conductor License',
					'si'=>'නව කොන්දොස්තර බලපත්‍රයක් ලබා ගැනීම',
					'ta'=>'புதிய நடத்துநர் உரிமம் பெறுதல்'
				],
				'items'=>[
					'en'=>[
						'Medical Report',
						'Conductor License Application',
						'New Trainee Application',
						'National Identity Card (original and a photocopy)',
						'Birth Certificate (original and a photocopy)',
						'Grama Niladhari Certificate (issued within the last 6 months)'
					],
					'si'=>[
						'වෛද්‍ය වාර්තාව',
						'කොන්දොස්තර බලපත්‍ර අයදුම්පත',
						'නවක පුහුණු අයදුම්පත',
						'ජාතික හැඳුනුම්පත (මුල් පිටපත සහ ඡායා පිටපතක්)',
						'උප්පැන්න සහතිකය (මුල් පිටපත සහ ඡායා පිටපතක්)',
						'ග්‍රාම නිලධාරී සහතිකය (පසුගිය මාස 6 තුළ නිකුත් කළ)'
					],
					'ta'=>[
						'மருத்துவ அறிக்கை',
						'நடத்துநர் உரிம விண்ணப்பம்',
						'புதிய பயிற்சியாளர் விண்ணப்பம்',
						'தேசிய அடையாள அட்டை (அசல் மற்றும் நகல்)',
						'பிறப்புச் சான்றிதழ் (அசல் மற்றும் நகல்)',
						'கிராம அலுவலர் சான்றிதழ் (கடந்த 6 மாதங்களுக்குள் வழங்கப்பட்டது)'
					]
				]
			],
			[
				'title'=>[
					'en'=>'Renewing/Extending a Conductor License',
					'si'=>'කොන්දොස්තර බලපත්‍රය අලුත් කිරීම සහ දීර්ඝ කිරීම',
					'ta'=>'நடத்துநர் உரிமத்தைப் புதுப்பித்தல் மற்றும் நீட்டித்தல்'
				],
				'items'=>[
					'en'=>[
						'Medical Report',
						'Current Conductor License'
					],
					'si'=>[
						'වෛද්‍ය වාර්තාව',
						'වර්තමාන කොන්දොස්තර බලපත්‍රය'
					],
					'ta'=>[
						'மருத்துவ அறிக்கை',
						'தற்போதைய நடத்துநர் உரிமம்'
					]
				],
			]
		],
		'download_documents'=>[
			[
				'title'=>[
					'en'=>'Conductor License Application (2024)',
					'si'=>'කොන්දොස්තර බලපත්‍ර අයදුම්පත (2024)',
					'ta'=>'நடத்துநர் உரிம விண்ணப்பம் (2024)'
				],
				'file_path'=>'documents/SPRPTA-OPR-FO-08-Conductor-License-Application-2024.pdf',
				'download_name'=>'SPRPTA-OPR-FO-08-Conductor-License-Application-2024.pdf'
			],
			[
				'title'=>[
					'en'=>'Conductor Medical Examination Report',
					'si'=>'කොන්දොස්තර වෛද්‍ය පරීක්ෂණ වාර්තාව',
					'ta'=>'நடத்துநர் மருத்துவப் பரிசோதனை அறிக்கை'
				],
				'file_path'=>'documents/SPRPTA-OPR-FO-08A-Conductor-Medical-Examination-Report.pdf',
				'download_name'=>'SPRPTA-OPR-FO-08A-Conductor-Medical-Examination-Report.pdf'
			],
			[
				'title'=>[
					'en'=>'New Conductor Trainee Application',
					'si'=>'නවක කොන්දොස්තර පුහුණු අයදුම්පත',
					'ta'=>'புதிய நடத்துநர் பயிற்சியாளர் விண்ணப்பம்'
				],
				'file_path'=>'documents/SPRPTA-ADM-FO-17-Conductor-Trainee-Application.pdf',
				'download_name'=>'SPRPTA-ADM-FO-17-Conductor-Trainee-Application.pdf'
			]
		]
	],
	'omni-letters'=>[
		'title'=>[
			'en'=>"Obtaining 'Omni' Letters",
			'si'=>'ඔම්නි ලිපි ලබාගැනීම',
			'ta'=>'ஒம்னி கடிதங்களைப் பெறுதல்'
		],
		'checklist_title'=>[
			'en'=>'Steps to obtain an Omni letter:',
			'si'=>'ඔම්නි ලිපිය ලබාගැනීමේ පියවර:',
			'ta'=>'ஒம்னி கடிதத்தைப் பெறுவதற்கான படிகள்:'
		],
		'required_documents'=>[
			'en'=>[
				'Visit the District Office with the bus registered in your name—along with its registration certificate—to obtain the relevant report.',
				'Subsequently, bring the documents (reflecting the transfer to your name) to the Head Office.'
			],
			'si'=>[
				'අදාළ වාර්තාව ලබා ගැනීම සඳහා, ඔබගේ නමට ලියාපදිංචි කර ඇති බස් රථය සහ එහි ලියාපදිංචි සහතිකය සමඟ දිස්ත්‍රික් කාර්යාලයට පැමිණෙන්න.',
				'ඉන්පසු, ඔබගේ නමට පැවරූ බව සනාථ කරන ලේඛන ප්‍රධාන කාර්යාලයට රැගෙන එන්න.'
			],
			'ta'=>[
				'தொடர்புடைய அறிக்கையைப் பெற, உங்கள் பெயரில் பதிவு செய்யப்பட்ட பேருந்தையும் அதன் பதிவுச் சான்றிதழையும் கொண்டு மாவட்ட அலுவலகத்திற்கு வருகை தரவும்.',
				'பின்னர், உங்கள் பெயருக்கு மாற்றப்பட்டதைக் காட்டும் ஆவணங்களைத் தலைமை அலுவலகத்திற்கு கொண்டு வரவும்.'
			]
		],
		'no_downloads'=>true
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
