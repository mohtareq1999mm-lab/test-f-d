# FE-VIS-01 — Home page built from the admin sections (issue #117)

## اللي اتعمل

الصفحة الرئيسية بتعرض الـsections بالترتيب اللي الـAPI بيرجّعه (banner, ads_grid, ads_slider, text) ومبتحسبش ولا بترتب بنفسها.

**الملفات:** `web/app/[locale]/page.tsx`

## ليه

الأدمن هو اللي بيتحكم في الهوم من شاشة الـplacement، فلو الواجهة رتّبت من عندها هيبقى فيه مصدرين للحقيقة.

## البدائل

ترتيب ثابت في الكود: أسرع في البداية بس أي تغيير يحتاج release.

## Acceptance criteria

- [x] Sections render in the API order
- [x] A hidden or out-of-window section is not shown
- [x] An empty section does not leave a hole

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
