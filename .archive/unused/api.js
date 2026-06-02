// assets/js/core/api.js

export const ApiService = {
    /**
     * جلب بيانات لوحة التحكم بالكامل
     */
    async fetchDashboardData() {
        try {
            const response = await fetch('/api/dashboard.php');
            
            if (!response.ok) {
                if (response.status === 401) {
                    // إذا انتهت الجلسة أو غير مسجل، يتم توجيهه تلقائياً لصفحة الدخول الآمنة
                    window.location.href = '/login.html';
                }
                throw new Error(`خطأ في الاستجابة: ${response.status}`);
            }

            const payload = await response.json();
            return payload; // يعيد { status, message, data }
            
        } catch (error) {
            console.error("[Golden Gate Frontend API Error]:", error);
            return { status: 'error', message: 'تعذر الاتصال بالخادم الرئيسي.' };
        }
    }
};