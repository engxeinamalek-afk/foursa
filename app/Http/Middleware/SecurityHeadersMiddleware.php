<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // تحمي من Clickjacking
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // تمنع المتصفح من تحليل محتوى الملف وتنفيذه كصفحة ويب، مما يُفشل محاولة حقن الأكواد (XSS).
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // اخفاء الماسر الدقيق اذا انتقل المستخدم الى موقع اخر
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // تعطيل الفلتر القديم لتجنب ثغرات محتملة 
        $response->headers->set('X-XSS-Protection', '0');

        // تفعيل HSTS في بيئة الإنتاج فقط
        if (app()->environment('production')) {
            // اجبار المتصفح على الاتصال عبر https 
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data: https:; script-src 'self'; style-src 'self' 'unsafe-inline';");
        // default-src 'self': تمنع تحميل اي مورد الا من الموقع نفسه
        // script-src 'self' : تمنع تحميل اي سكريبت js الا من الموقع نفسه
        // style-src 'self' 'unsafe-inline' : يسمح بتحميل css من ضمن نطاق الموقع و يسمح بكتابة css مباشرة داخل html
        // img-src 'self' data: https: : يسمح بعرض الصور المخزنة على نفس نطاق الموقع والصور المدمجة بالكود ومن اي موثع خارجي بشرط استخدام https

        // إزالة ترويسة لغة PHP
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        return $response;
    }
}
