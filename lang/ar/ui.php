<?php

// Every text the patient sees. Each language has its own copy of this file.
// The parts between "|" are plurals: trans_choice() picks the right one for the count.
return [

    'direction' => 'rtl',
    'hospital' => 'مستشفى تجريبي',

    // Clinics page
    'choose_clinic' => 'اختر العيادة وخذ رقمك',
    'waiting' => '{0} لا يوجد انتظار|{1} شخص واحد ينتظر|{2} شخصان ينتظران|[3,10] :count أشخاص ينتظرون|[11,*] :count شخصًا ينتظرون',
    'take' => 'خذ رقمًا',
    'your_number' => 'رقمك',
    'closed' => 'مغلقة',
    'closed_notice' => 'عيادة :clinic مغلقة الآن.',
    'cancelled_notice' => 'أُلغي الرقم :number.',

    // Ticket page
    'all_clinics' => 'كل العيادات',
    'ticket_title' => 'رقمك :number',
    'ahead' => '{0} أنت التالي|{1} قبلك شخص واحد|{2} قبلك شخصان|[3,10] قبلك :count أشخاص|[11,*] قبلك :count شخصًا',
    'expected' => 'الانتظار المتوقع: :time',
    'wait' => '{0} أقل من 5 دقائق|[5,10] حوالي :count دقائق|[11,59] حوالي :count دقيقة|[60,119] أكثر من ساعة|[120,*] أكثر من ساعتين',
    'you' => 'أنت',
    'taken_at' => 'أخذت الرقم الساعة :time',
    'alert' => 'نبّهني عندما يحين دوري',
    'alert_on' => 'سننبهك هنا. اترك الصفحة مفتوحة.',
    'cancel_question' => 'لم تعد تحتاج الرقم؟',
    'cancel_warning' => 'إذا ألغيته تفقد دورك.',
    'cancel' => 'إلغاء الرقم',
    'your_turn' => 'حان دورك، تفضل',
    'room' => 'غرفة',
    'done_title' => 'انتهت زيارتك',
    'done_text' => 'نتمنى لك الصحة والسلامة.',
    'no_show_title' => 'نادينا رقمك ولم تحضر',
    'no_show_text' => 'راجع موظف العيادة، أو خذ رقمًا جديدًا.',
    'over_title' => 'انتهى هذا الرقم',
    'over_text' => 'إذا كنت تحتاج العيادة، خذ رقمًا جديدًا.',

    // Waiting room screen
    'announce' => 'الرقم :letter :number، تفضل إلى غرفة :room',
    'sound' => 'تشغيل الصوت',
    'no_voice' => 'هذا المتصفح ليس فيه صوت عربي. افتح الصفحة في Microsoft Edge.',

    // Poster
    'poster_title' => 'خذ رقمك من جوالك',
    'poster_text' => 'امسح الرمز واختر العيادة',
    'print' => 'طباعة',
    'same_wifi' => 'للتجربة: وصّل الجوال بنفس شبكة الواي فاي، ثم امسح الرمز.',

];
