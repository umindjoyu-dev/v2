// public/assets/js/components/modal.js

export class ModalComponent {
    static init() {
        const form = document.querySelector('#addProjectForm');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const feedbackEl = document.querySelector('#projectFormFeedback');
            if (feedbackEl) {
                feedbackEl.textContent = 'جاري الحفظ والتحقق الإستراتيجي...';
                feedbackEl.className = 'form-feedback info';
            }

            const formData = new FormData(form);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const response = await fetch('/api/add_project.php', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });

                const result = await response.json();

                if (feedbackEl) {
                    if (result.status === 'success') {
                        feedbackEl.textContent = result.message;
                        feedbackEl.className = 'form-feedback success';
                        form.reset();
                        if (typeof window.refreshDashboard === 'function') {
                            window.refreshDashboard();
                        }
                    } else {
                        feedbackEl.textContent = result.message;
                        feedbackEl.className = 'form-feedback error';
                    }
                }
            } catch (error) {
                console.error("[Golden Gate Frontend Submit Error]:", error);
                if (feedbackEl) {
                    feedbackEl.textContent = 'تعذر الاتصال بالخادم الآمن، يرجى المحاولة لاحقاً.';
                    feedbackEl.className = 'form-feedback error';
                }
            }
        });
    }
}
