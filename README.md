# نسق الهوية — النسخة الجاهزة لـ Render

هذه النسخة هي نفس مشروع `modern-era-main-2` في الواجهة والحركات والـ animations، مع هوية نسق الهوية (الموف + البرتقالي + شعار نسق الهوية)، ومجهزة للعمل على خدمة Render الحالية والدومين `nasaqid.com`.

## النشر
ارفع محتويات هذا المجلد إلى جذر Repository الحالي `identity-showcase-v3` ثم اعمل Commit. ملف `render.yaml` يحوّل خدمة `nasaq-al-huwiyah` إلى Docker تلقائيًا، وRender يبني المشروع ويعيد نشره.

- الدومين: `https://nasaqid.com`
- لوحة الإدارة: `/admin/login`
- اسم المستخدم الافتراضي في Render: `admin`
- كلمة المرور: قيمة `ADMIN_PASSWORD` الموجودة بالفعل في Render.
- الصور والبيانات الجديدة تحفظ في القرص الدائم `/var/data/modern-era`.

لا تضع كلمة مرور الإدارة داخل GitHub.
