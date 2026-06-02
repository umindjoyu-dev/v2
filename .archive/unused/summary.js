// public/assets/js/components/summary.js

export const SummaryComponent = {
    render(summaryData) {
        // نحدد عناصر الـ DOM المخصصة للعدادات في واجهتك (سنفترض المعرفات المعيارية أو الكلاسات)
        const totalEl = document.querySelector('.metric-card.total .number') || document.querySelector('#total-projects-count');
        const activeEl = document.querySelector('.metric-card.active .number') || document.querySelector('#active-projects-count');
        const completedEl = document.querySelector('.metric-card.completed .number') || document.querySelector('#completed-projects-count');
        const rateEl = document.querySelector('.metric-card.rate .number') || document.querySelector('#completion-rate-percentage');

        if (totalEl) totalEl.textContent = summaryData.total_projects;
        if (activeEl) activeEl.textContent = summaryData.active_projects;
        if (completedEl) completedEl.textContent = summaryData.completed_projects;
        if (rateEl) rateEl.textContent = `${summaryData.completion_rate}%`;
    }
};