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
$kinshipEntitlementDocuments=[
	'en'=>[
		'Marriage certificate',
		'Birth certificates of children',
		'A certificate from the Grama Niladhari confirming the number of family members',
		'Documents related to the land or any legal cases',
		'Affidavits',
		'A formal request to regularize the permit entitlement',
		'Power of Attorney (if applicable)',
		'Death certificate (in cases of transfer from a deceased person)'
	],
	'si'=>[
		'විවාහ සහතිකය',
		'දරුවන්ගේ උප්පැන්න සහතික',
		'පවුලේ සාමාජිකයන් සංඛ්‍යාව තහවුරු කරන ග්‍රාම නිලධාරී සහතිකය',
		'ඉඩමට හෝ නීතිමය නඩු කටයුතුවලට අදාළ ලේඛන',
		'දිවුරුම් ප්‍රකාශ',
		'බලපත්‍ර හිමිකම විධිමත් කරන ලෙස ඉදිරිපත් කරන විධිමත් ඉල්ලීම',
		'ඇටෝර්නි බලපත්‍රය (අදාළ නම්)',
		'මියගිය පුද්ගලයෙකුගෙන් පැවරීමකදී මරණ සහතිකය'
	],
	'ta'=>[
		'திருமணச் சான்றிதழ்',
		'பிள்ளைகளின் பிறப்புச் சான்றிதழ்கள்',
		'குடும்ப உறுப்பினர்களின் எண்ணிக்கையை உறுதிப்படுத்தும் கிராம அலுவலரின் சான்றிதழ்',
		'நிலம் அல்லது சட்ட வழக்குகள் தொடர்பான ஆவணங்கள்',
		'சத்தியப்பிரமாணப் பத்திரங்கள்',
		'அனுமதிப்பத்திர உரிமையை முறைப்படுத்தக் கோரும் முறையான கோரிக்கை',
		'பவர் ஆஃப் அட்டர்னி (பொருந்துமாயின்)',
		'இறந்த நபரிடமிருந்து மாற்றப்படும் சந்தர்ப்பங்களில் இறப்புச் சான்றிதழ்'
	]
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
	'exercising-entitlements'=>[
		'title'=>[
			'en'=>'Exercising Entitlements (based on kinship)',
			'si'=>'හිමිකම් ක්‍රියාත්මක කිරීම (ඥාතිත්වය මත)',
			'ta'=>'உரிமைகளைப் பயன்படுத்துதல் (உறவின் அடிப்படையில்)'
		],
		'checklist_title'=>[
			'en'=>'Documents to be submitted for the amendment of a permit following the death of the permit holder:',
			'si'=>'බලපත්‍ර හිමියාගේ මරණයෙන් පසු බලපත්‍රය සංශෝධනය කිරීම සඳහා ඉදිරිපත් කළ යුතු ලේඛන:',
			'ta'=>'அனுமதிப்பத்திர உரிமையாளர் இறந்த பின் அனுமதிப்பத்திரத்தைத் திருத்த சமர்ப்பிக்க வேண்டிய ஆவணங்கள்:'
		],
		'required_documents'=>$kinshipEntitlementDocuments,
		'checklist_note'=>[
			'en'=>'It is mandatory to bring the original copies of all these documents.',
			'si'=>'මෙම සියලු ලේඛනවල මුල් පිටපත් රැගෙන ඒම අනිවාර්ය වේ.',
			'ta'=>'இந்த அனைத்து ஆவணங்களின் அசல் பிரதிகளையும் கொண்டு வருவது கட்டாயமாகும்.'
		],
		'application'=>[
			'en'=>[
				'title'=>'Kinship-Based Permit Entitlement Application',
				'description'=>'Download the form to request formalization of permit entitlement based on kinship.',
				'button'=>'Download application PDF'
			],
			'si'=>[
				'title'=>'ඥාතිත්වය මත පදනම්ව බලපත්‍ර හිමිකම විධිමත් කිරීමේ අයදුම්පත',
				'description'=>'ඥාතිත්වය මත පදනම්ව බලපත්‍ර හිමිකම විධිමත් කිරීම සඳහා අයදුම්පත බාගන්න.',
				'button'=>'අයදුම්පත් PDF බාගන්න'
			],
			'ta'=>[
				'title'=>'உறவின் அடிப்படையில் அனுமதிப்பத்திர உரிமையை முறைப்படுத்துவதற்கான விண்ணப்பம்',
				'description'=>'உறவின் அடிப்படையில் அனுமதிப்பத்திர உரிமையை முறைப்படுத்த விண்ணப்பத்தைப் பதிவிறக்கவும்.',
				'button'=>'விண்ணப்ப PDF பதிவிறக்கவும்'
			]
		],
		'pdf_path'=>'documents/SPRPTA-OPR-FO-02A-i-Kinship-Entitlement-Application.pdf',
		'pdf_download_name'=>'SPRPTA-OPR-FO-02A-i-Kinship-Entitlement-Application.pdf'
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
	'conductor-training'=>[
		'title'=>[
			'en'=>'Conductor Training',
			'si'=>'කොන්දොස්තර පුහුණුව',
			'ta'=>'நடத்துநர் பயிற்சி'
		],
		'checklist_title'=>[
			'en'=>'What to bring to the training venue:',
			'si'=>'පුහුණු ස්ථානයට රැගෙන ආ යුතු දෑ:',
			'ta'=>'பயிற்சி நடைபெறும் இடத்திற்கு கொண்டு வர வேண்டியவை:'
		],
		'required_documents'=>[
			'en'=>[
				'You must arrive at the training venue bringing both the temporary conductor license (issued upon registration) and the conductor training application form. (Our organization will notify you regarding this via a formal letter.)'
			],
			'si'=>[
				'පුහුණු ස්ථානයට පැමිණෙන විට, ලියාපදිංචියේදී නිකුත් කරන තාවකාලික කොන්දොස්තර බලපත්‍රය සහ කොන්දොස්තර පුහුණු අයදුම්පත්‍රය රැගෙන පැමිණිය යුතුය. (මේ පිළිබඳව අප ආයතනය විසින් නිල ලිපියක් මඟින් ඔබට දැනුම් දෙනු ඇත.)'
			],
			'ta'=>[
				'பயிற்சி நடைபெறும் இடத்திற்கு வரும்போது, பதிவின்போது வழங்கப்பட்ட தற்காலிக நடத்துநர் உரிமத்தையும் நடத்துநர் பயிற்சி விண்ணப்பப் படிவத்தையும் கொண்டு வர வேண்டும். (இது குறித்து எங்கள் நிறுவனம் உங்களுக்கு அதிகாரப்பூர்வ கடிதம் மூலம் அறிவிக்கும்.)'
			]
		],
		'application'=>[
			'en'=>[
				'title'=>'Conductor Training Application',
				'description'=>'Download the conductor training application form.',
				'button'=>'Download application PDF'
			],
			'si'=>[
				'title'=>'කොන්දොස්තර පුහුණු අයදුම්පත්‍රය',
				'description'=>'කොන්දොස්තර පුහුණු අයදුම්පත්‍රය බාගන්න.',
				'button'=>'අයදුම්පත් PDF බාගන්න'
			],
			'ta'=>[
				'title'=>'நடத்துநர் பயிற்சி விண்ணப்பம்',
				'description'=>'நடத்துநர் பயிற்சி விண்ணப்பப் படிவத்தைப் பதிவிறக்கவும்.',
				'button'=>'விண்ணப்ப PDF பதிவிறக்கவும்'
			]
		],
		'pdf_path'=>'documents/SPRPTA-ADM-FO-17-Conductor-Training-Application.pdf',
		'pdf_download_name'=>'SPRPTA-ADM-FO-17-Conductor-Training-Application.pdf'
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
	'bus-stop-facilities'=>[
		'title'=>[
			'en'=>'Obtaining Bus Stop Facilities',
			'si'=>'බස් නැවතුම්පොළ පහසුකම් ලබාගැනීම',
			'ta'=>'பேருந்து நிலைய வசதிகளைப் பெறுதல்'
		],
		'checklist_title'=>[
			'en'=>'Bus stop authorization letter',
			'si'=>'බස් නැවතුම්පොළ අවසර ලිපිය',
			'ta'=>'பேருந்து நிலைய அனுமதிக் கடிதம்'
		],
		'required_documents'=>[
			'en'=>[
				'You must visit our office—bringing along the letter issued by the National Transport Commission (NTC)—and pay a fee of Rs. 2,500 to obtain the bus stop authorization letter from us.'
			],
			'si'=>[
				'ජාතික ප්‍රවාහන කොමිෂන් සභාව (NTC) විසින් නිකුත් කරන ලද ලිපිය රැගෙන අපගේ කාර්යාලයට පැමිණ, අප වෙතින් බස් නැවතුම්පොළ අවසර ලිපිය ලබාගැනීම සඳහා රු. 2,500ක ගාස්තුවක් ගෙවිය යුතුය.'
			],
			'ta'=>[
				'தேசிய போக்குவரத்து ஆணைக்குழு (NTC) வழங்கிய கடிதத்துடன் எங்கள் அலுவலகத்திற்கு வந்து, எங்களிடமிருந்து பேருந்து நிலைய அனுமதிக் கடிதத்தைப் பெற ரூ. 2,500 கட்டணம் செலுத்த வேண்டும்.'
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
	],
	'permit-transfer'=>[
		'title'=>[
			'en'=>'Transfer of Permit / Formalization of Ownership',
			'si'=>'බලපත්‍ර පැවරීම/අයිතිය විදිමත් කිරීම',
			'ta'=>'அனுமதிப்பத்திரப் பரிமாற்றம் / உரிமையை முறைப்படுத்துதல்'
		],
		'checklist_title'=>[
			'en'=>'Important information:',
			'si'=>'වැදගත් තොරතුරු:',
			'ta'=>'முக்கிய தகவல்:'
		],
		'required_documents'=>[
			'en'=>[
				'For the formalization of ownership, the transferor and the transferee must correctly complete the relevant application forms and submit them to the institution.'
			],
			'si'=>[
				'අයිතිය විධිමත් කිරීම සඳහා පැවරුම්කරු සහ පැවරුම්ලාභියා අදාළ අයදුම්පත් නිවැරදිව සම්පූර්ණ කර ආයතනයට ඉදිරිපත් කළ යුතුය.'
			],
			'ta'=>[
				'உரிமையை முறைப்படுத்த, உரிமையை மாற்றும் நபரும் உரிமையைப் பெறும் நபரும் தொடர்புடைய விண்ணப்பப் படிவங்களைச் சரியாகப் பூர்த்தி செய்து நிறுவனத்திடம் சமர்ப்பிக்க வேண்டும்.'
			]
		],
		'downloads_title'=>[
			'en'=>'Transfer application forms',
			'si'=>'පැවරුම් අයදුම්පත්‍ර',
			'ta'=>'உரிமை மாற்ற விண்ணப்பங்கள்'
		],
		'downloads_aria'=>[
			'en'=>'Permit transfer application PDFs',
			'si'=>'බලපත්‍ර පැවරුම් අයදුම්පත් PDF ගොනු',
			'ta'=>'அனுமதிப்பத்திர உரிமை மாற்ற விண்ணப்ப PDFகள்'
		],
		'downloads_description'=>[
			'en'=>'Download and complete the appropriate application forms for the transferor and transferee.',
			'si'=>'පැවරුම්කරු සහ පැවරුම්ලාභියා සඳහා අදාළ අයදුම්පත්‍ර බාගත කර නිවැරදිව සම්පූර්ණ කරන්න.',
			'ta'=>'உரிமையை மாற்றுபவர் மற்றும் பெறுபவருக்கான தொடர்புடைய விண்ணப்பங்களைப் பதிவிறக்கி சரியாகப் பூர்த்தி செய்யவும்.'
		],
		'download_documents'=>[
			[
				'title'=>[
					'en'=>"Transferor's Request for Formalization of Ownership (FO 2)",
					'si'=>'අයිතිය විධිමත් කිරීම සඳහා පැවරුම්කරුගේ ඉල්ලීම (FO 2)',
					'ta'=>'உரிமையை முறைப்படுத்துவதற்கான உரிமையை மாற்றுபவரின் கோரிக்கை (FO 2)'
				],
				'file_path'=>'documents/SPRPTA-OPR-FO-02-Transferor-Request.pdf',
				'download_name'=>'SPRPTA-OPR-FO-02-Transferor-Request.pdf'
			],
			[
				'title'=>[
					'en'=>"Transferee's Request for Formalization of Ownership (Kinship, FO 2A(i))",
					'si'=>'අයිතිය විධිමත් කිරීම සඳහා පැවරුම්ලාභියාගේ ඉල්ලීම (ඥාතිත්වය මත, FO 2A(i))',
					'ta'=>'உறவின் அடிப்படையில் உரிமையைப் பெறுபவரின் கோரிக்கை (FO 2A(i))'
				],
				'file_path'=>'documents/Route_permit_Transfer_Request_Application.pdf',
				'download_name'=>'Route_permit_Transfer_Request_Application.pdf'
			]
		]
	]
];
