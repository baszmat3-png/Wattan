الموقع + لوحة التحكم (PHP 7.4 أو أحدث)
=======================================
1) ارفع كل المحتويات إلى public_html مع الملفات المخفية (.htaccess).
2) اجعل data/ و uploads/ قابلين للكتابة (755 أو 775).
3) عدّل site_url في inc/config.php إلى نطاقك.
4) افتح https://نطاقك/admin/ — أول مرة أدخل "مفتاح الإعداد" (setup_key في inc/config.php) ثم اختر كلمة مرور (10 أحرف فأكثر). المستخدم: admin.
   يمكنك تغيير اسم مجلد admin إلى اسم آخر للإخفاء (حدّث Disallow في robots.txt).
5) أرسل https://نطاقك/sitemap.xml إلى Google Search Console وBing.
النسخ الاحتياطي: data/news.sqlite ومجلد uploads/.
