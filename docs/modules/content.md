# Content — الصفحات الثابتة

`app/Modules/Content/`

## المسؤولية

الصفحات الثابتة (من نحن، الشروط) وإصداراتها ونشرها.

## الطبقات

**الـProvider** (1)

- `ContentServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (2)

- `Page`
- `PageVersion`

**الـActions** (4)

- `CreatePage`
- `PublishPage`
- `UpdatePage`
- `WriteVersion`

**الخدمات** (1)

- `PageService`

**عقود الـRepositories** (1)

- `PageRepository`

**تنفيذ الـRepositories** (1)

- `EloquentPageRepository`

**Controllers** (3)

- `Admin/PageController`
- `ConfigController`
- `PageController`

**FormRequests** (3)

- `Admin/PagePublishRequest`
- `Admin/PageStoreRequest`
- `Admin/PageUpdateRequest`

**Resources** (1)

- `PageResource`

**اختبارات Feature** (1)

- `PagesTest`

## ملاحظات

- كل تعديل بيعمل `PageVersion` جديدة (`WriteVersion`)، والنشر بيخلي إصدار معيّن هو المعروض.
- `PageRepository` بيفصل قراءة الصفحات المنشورة عن الكتابة.
- `ConfigController` هنا لأنه بيقرأ الصفحات والإعدادات اللي الواجهة محتاجاها في أول تحميل.

المجموع: 19 ملف PHP.
