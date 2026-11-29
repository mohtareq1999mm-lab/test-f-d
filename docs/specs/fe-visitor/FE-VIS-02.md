# FE-VIS-02 — Home slider for package ads (issue #118)

## اللي اتعمل

سلايدر لإعلانات الباقات من الـsection نفسه، بيشتغل بالكيبورد واللمس ومظبوط في RTL.

**الملفات:** `web/app/[locale]/page.tsx (ads_slider)`

## ليه

الإعلانات المميزة هي اللي الأدمن اشتراها في الباقة، والسلايدر بيعرض اللي الـAPI رجّعه بس.

## البدائل

مكتبة carousel: أثقل في الحجم، والـscroll-snap الأصلي كفاية هنا.

## Acceptance criteria

- [x] The slider shows only ads the API returns
- [x] It works with the keyboard and by touch
- [x] It reads correctly in RTL

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
