jQuery(document).ready(function ($) {
    const LeadFlowTracker = {
        init() {
            this.captureTrackingData();
            this.populateForms();
            this.handleSubmit();
        },

        getParam(name) {
            const params = new URLSearchParams(window.location.search);
            return params.get(name) || '';
        },

        getOrCreateSessionId() {
            let sessionId = localStorage.getItem('lf_session_id');

            if (!sessionId) {
                sessionId = 'lf_' + Date.now() + '_' + Math.random().toString(36).substring(2);
                localStorage.setItem('lf_session_id', sessionId);
            }

            return sessionId;
        },

        detectDevice() {
            const width = window.innerWidth;

            if (width <= 767) return 'Mobile';
            if (width <= 1024) return 'Tablet';

            return 'Desktop';
        },

        detectBrowser() {
            const ua = navigator.userAgent;

            if (ua.includes('Chrome') && !ua.includes('Edg')) return 'Chrome';
            if (ua.includes('Safari') && !ua.includes('Chrome')) return 'Safari';
            if (ua.includes('Firefox')) return 'Firefox';
            if (ua.includes('Edg')) return 'Edge';
            if (ua.includes('Opera') || ua.includes('OPR')) return 'Opera';

            return 'Unknown';
        },

        detectOS() {
            const ua = navigator.userAgent;

            if (ua.includes('Windows')) return 'Windows';
            if (ua.includes('Mac OS')) return 'macOS';
            if (ua.includes('Android')) return 'Android';
            if (ua.includes('iPhone') || ua.includes('iPad')) return 'iOS';
            if (ua.includes('Linux')) return 'Linux';

            return 'Unknown';
        },

        detectSource() {
            const utmSource = this.getParam('utm_source');

            if (utmSource) {
                return utmSource;
            }

            const referrer = document.referrer.toLowerCase();

            if (!referrer) return 'direct';
            if (referrer.includes('facebook.com')) return 'facebook';
            if (referrer.includes('instagram.com')) return 'instagram';
            if (referrer.includes('youtube.com')) return 'youtube';
            if (referrer.includes('tiktok.com')) return 'tiktok';
            if (referrer.includes('google.com')) return 'google';
            if (referrer.includes('linkedin.com')) return 'linkedin';

            return 'referral';
        },

        captureTrackingData() {
            const existingData = JSON.parse(localStorage.getItem('lf_tracking_data') || '{}');

            const newData = {
                utm_source: this.getParam('utm_source') || existingData.utm_source || this.detectSource(),
                utm_medium: this.getParam('utm_medium') || existingData.utm_medium || '',
                utm_campaign: this.getParam('utm_campaign') || existingData.utm_campaign || '',
                utm_term: this.getParam('utm_term') || existingData.utm_term || '',
                utm_content: this.getParam('utm_content') || existingData.utm_content || '',

                landing_page: existingData.landing_page || window.location.href,
                referrer_url: existingData.referrer_url || document.referrer,

                device_type: this.detectDevice(),
                browser: this.detectBrowser(),
                operating_system: this.detectOS(),
                session_id: this.getOrCreateSessionId()
            };

            localStorage.setItem('lf_tracking_data', JSON.stringify(newData));
        },

        populateForms() {
            const data = JSON.parse(localStorage.getItem('lf_tracking_data') || '{}');

            $('.lf-lead-form').each(function () {
                const $form = $(this);

                $form.find('.lf-utm-source').val(data.utm_source || '');
                $form.find('.lf-utm-medium').val(data.utm_medium || '');
                $form.find('.lf-utm-campaign').val(data.utm_campaign || '');
                $form.find('.lf-utm-term').val(data.utm_term || '');
                $form.find('.lf-utm-content').val(data.utm_content || '');

                $form.find('.lf-landing-page').val(data.landing_page || '');
                $form.find('.lf-referrer-url').val(data.referrer_url || '');
                $form.find('.lf-device-type').val(data.device_type || '');
                $form.find('.lf-browser').val(data.browser || '');
                $form.find('.lf-operating-system').val(data.operating_system || '');
                $form.find('.lf-session-id').val(data.session_id || '');
            });
        },

        handleSubmit() {
            $('.lf-lead-form').on('submit', function (e) {
                e.preventDefault();

                const $form = $(this);
                const $message = $form.find('.lf-form-message');

                const formData = $form.serializeArray();

                formData.push({
                    name: 'action',
                    value: 'lf_submit_lead'
                });

                formData.push({
                    name: 'nonce',
                    value: lf_ajax.nonce
                });

                $message.html('Submitting...');

                $.ajax({
                    url: lf_ajax.ajax_url,
                    method: 'POST',
                    data: formData,
                    success: function (response) {
                        if (response.success) {
                            $message.html('<span class="lf-success">' + response.data.message + '</span>');
                            $form[0].reset();
                            LeadFlowTracker.populateForms();
                        } else {
                            $message.html('<span class="lf-error">' + response.data.message + '</span>');
                        }
                    },
                    error: function () {
                        $message.html('<span class="lf-error">Something went wrong. Please try again.</span>');
                    }
                });
            });
        }
    };

    LeadFlowTracker.init();
});