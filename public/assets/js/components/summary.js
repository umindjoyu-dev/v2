// public/assets/js/components/summary.js

export class SummaryComponent {
    static update(metrics = {}) {
        const totalEl = document.getElementById('total-projects-count') || document.querySelector('.metric-card.total .number');
        const activeEl = document.getElementById('active-projects-count') || document.querySelector('.metric-card.active .number');
        const completedEl = document.getElementById('completed-projects-count') || document.querySelector('.metric-card.completed .number');
        const rateEl = document.getElementById('completion-rate-percentage') || document.querySelector('.metric-card.rate .number');

        if (totalEl) totalEl.textContent = metrics.total_projects ?? metrics.total ?? 0;
        if (activeEl) activeEl.textContent = metrics.active_projects ?? 0;
        if (completedEl) completedEl.textContent = metrics.completed_projects ?? 0;
        if (rateEl) rateEl.textContent = (metrics.completion_rate ?? 0) + '%';
    }
}
