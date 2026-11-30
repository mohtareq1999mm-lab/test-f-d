# 01 — الواجهة (Next.js) اتشالت، والمخزن backend بس

**التاريخ:** 30 نوفمبر 2026
**الحالة:** مطبّق
**المرجع:** PR #227

## القرار

`web/` (واجهة Next.js) اتشالت بالكامل من المخزن، ومعاها الـjob بتاعها في CI
والـdesign doc والأقسام اللي في `README.md` اللي بتتكلم عنها.

## ليه

صاحب المنتج طلب إن الشغل يكون على الـbackend بس. سيبان مجلد واجهة مش متابَع
بيضر: كل تعديل في الـAPI بيخلّي حد يسأل «هو ده هيكسر الواجهة؟»، والـCI بيصرف
وقت على build مش مطلوب. والواجهة نفسها مش جزء من تسليم الـbackend.

## اللي اتشال

- `web/` كلها: `app/`, `components/`, `lib/`, `messages/`, `package.json`, `Dockerfile`.
- الـjob بتاع الواجهة في `.github/workflows`.
- قسم تشغيل الواجهة في `README.md`، و`docs/specs` اللي بتتكلم عن شاشات.
- إعدادات Next في `docker-compose.yml`.

## اللي فضل زي ما هو

- **`FRONTEND_URL`** في `.env.example` و`config/cors.php`: الـAPI لسه بيتنادى من
  متصفح على أصل تاني، فالـCORS لازم يعرف الأصل ده. القيمة الافتراضية
  `http://localhost:3000`، وممكن أكتر من أصل مفصولين بفاصلة. مش wildcard،
  وده مقصود.
- **`resources/`** (ترجمات الـbackend وقوالب الـPDF) و`lang/`: دي بتاعة الـAPI
  مش الواجهة.
- **`vite.config.js` و`package.json`** بتوع Laravel نفسه (أصول الـbackend).
- **`docs/PHOTO-CREDITS.md`**: مصادر صور البيانات التجريبية.

## العواقب

- الـCI بيشغّل PHP بس: الـtests والـpint. مفيش node في المسار.
- `README.md` بقى بيشرح تشغيل الـAPI بس: `composer install`، `php artisan migrate`،
  `db:seed --class=DemoSeeder`، وبعدين الـAPI على `http://localhost:8000/api/v1`.
- توثيق الـAPI التفاعلي على `/docs/api` (Scramble) ومواصفته على `/docs/api.json`.
- أي شغل واجهة جديد بيبقى في مخزن تاني، والـAPI هو العقد بينهم.
