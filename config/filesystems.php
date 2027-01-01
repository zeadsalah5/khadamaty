<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // قرص صور المدونة — بيتخزّن في public/images/blog مباشرةً عشان يتوافق
        // مع نمط الصور في الموقع (asset('images/blog/...')) من غير storage:link.
        'blog' => [
            'driver' => 'local',
            'root' => public_path('images/blog'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/images/blog',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // قرص لوجوهات الماركات — public/images/brands (نفس نمط قرص المدونة).
        'brands' => [
            'driver' => 'local',
            'root' => public_path('images/brands'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/images/brands',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور المتجر (منتجات + أقسام) — public/images/products (نفس نمط قرص الماركات).
        // الرابط نسبي (/images/products) عشان العرض يشتغل على أي host/port من غير ما يعتمد
        // على APP_URL؛ روابط الـ schema/og بتتعمل absolute عند الاستخدام (imageUrls + Seo).
        'products' => [
            'driver' => 'local',
            'root' => public_path('images/products'),
            'url' => '/images/products',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // مكتبة الميديا العامة — public/images/media.
        'media' => [
            'driver' => 'local',
            'root' => public_path('images/media'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/images/media',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور فنيي سلايدر الهيرو — public/images/technicians.
        'technicians' => [
            'driver' => 'local',
            'root' => public_path('images/technicians'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/images/technicians',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور خلفية الهيرو (full-bleed) — public/images/hero. الرابط نسبي (/images/hero)
        // عشان صورة الـ LCP تشتغل على أي host/port من غير ما تعتمد على APP_URL.
        'hero' => [
            'driver' => 'local',
            'root' => public_path('images/hero'),
            'url' => '/images/hero',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور أقسام الصفحة الرئيسية (مين إحنا / خدماتنا بالصور) — public/images/sections.
        'sections' => [
            'driver' => 'local',
            'root' => public_path('images/sections'),
            'url' => '/images/sections',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور الخدمات — public/images/services (نفس نمط الأقسام). الرابط نسبي
        // (/images/services) عشان العرض يشتغل على أي host/port من غير اعتماد على APP_URL.
        'services' => [
            'driver' => 'local',
            'root' => public_path('images/services'),
            'url' => '/images/services',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور صفحات (منطقة × خدمة) — public/images/area-services (بتترفع من الداشبورد).
        'area-services' => [
            'driver' => 'local',
            'root' => public_path('images/area-services'),
            'url' => '/images/area-services',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور صفحات المناطق (/areas/{slug}) — public/images/areas (بتترفع من الداشبورد).
        'areas' => [
            'driver' => 'local',
            'root' => public_path('images/areas'),
            'url' => '/images/areas',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور غلاف الماركات (أعلى صفحة الماركة + كارتها + og:image) — public/images/brand-covers.
        'brand-covers' => [
            'driver' => 'local',
            'root' => public_path('images/brand-covers'),
            'url' => '/images/brand-covers',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صورة غلاف صفحة عقود الشركات — public/images/corporate (corp_cover من الداشبورد).
        'corporate' => [
            'driver' => 'local',
            'root' => public_path('images/corporate'),
            'url' => '/images/corporate',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور صفحات (ماركة × خدمة) — public/images/brand-services (بتترفع من الداشبورد).
        'brand-services' => [
            'driver' => 'local',
            'root' => public_path('images/brand-services'),
            'url' => '/images/brand-services',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور الصفحات الثابتة (مين إحنا، الأسعار، الأسئلة…) — public/images/pages، من «صور الصفحات» في الداشبورد.
        'pages' => [
            'driver' => 'local',
            'root' => public_path('images/pages'),
            'url' => '/images/pages',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // صور معرض الأعمال (Portfolio) — public/images/portfolio.
        'portfolio' => [
            'driver' => 'local',
            'root' => public_path('images/portfolio'),
            'url' => '/images/portfolio',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
