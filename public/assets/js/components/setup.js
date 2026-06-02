// public/assets/js/components/setup.js

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#setupForm');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const feedbackEl = document.querySelector('#setupFeedback');
        if (feedbackEl) {
            feedbackEl.textContent = 'جاري التحقق من السيرفر وبناء حساب الإدارة الأعلى...';
            feedbackEl.className = 'form-feedback info';
        }

        const formData = new FormData(form);

        try {
            const response = await fetch('/api/setup_api.php', {
                method: 'POST',
                body: formData // إرسال مباشر وآمن بدون الحاجة لتوكن CSRF في الخطوة صفر لأنه لا توجد جلسة بعد
            });

            const result = await response.json();

            if (feedbackEl) {
                if (result.status === 'success') {
                    feedbackEl.textContent = result.message + " جاري توجيهك لصفحة الدخول الآمنة...";
                    feedbackEl.className = 'form-feedback success';
                    form.reset();
                    
                    // توجيه تلقائي بعد 3 ثوانٍ لصفحة الدخول
                    setTimeout(() => {
                        window.location.href = '/login.php';
                    }, 3000);
                } else {
                    feedbackEl.textContent = result.message;
                    feedbackEl.className = 'form-feedback error';
                }
            }

        } catch (error) {
            console.error("[Golden Gate Setup JS Error]:", error);
            if (feedbackEl) {
                feedbackEl.textContent = 'فشل الاتصال بمحرك التثبيت، تأكد من إعدادات قاعدة البيانات في السيرفر.';
                feedbackEl.className = 'form-feedback error';
            }
        }
    });
});