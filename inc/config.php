<?php
// إعدادات الموقع: عدّل النطاق ومفتاح الإعداد الأولي فقط
return [
  'site_url'  => rtrim(getenv('SITE_URL') ?: 'https://diraalwatan.iq','/'),
  'db'        => dirname(__DIR__) . '/data/news.sqlite',
  'admin_user'=> 'admin',
  'setup_key' => getenv('SETUP_KEY') ?: bin2hex(random_bytes(16)),   // يُستخدم مرة واحدة لتعيين كلمة المرور عند أول دخول
  'per_page'  => 12,
  'cats'      => [
    'field'     => 'تغطيات ميدانية',
    'statement' => 'بيانات رسمية',
    'factcheck' => 'تفنيد شائعات',
  ],
];
