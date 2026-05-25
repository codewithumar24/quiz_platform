

$(function () {

    const $textarea    = $('#answer-textarea');
    const $wordCounter = $('#word-count-display');
    const minWords     = parseInt($('#answer-textarea').data('min-words') || 0, 10);

    function countWords(text) {
        text = $.trim(text);
        if (!text) return 0;
        return text.split(/\s+/).length;
    }

    function updateWordCount() {
        const count = countWords($textarea.val());
        $wordCounter.text(count + ' words');
        $wordCounter.removeClass('goal-met goal-close');
        if (count >= minWords) {
            $wordCounter.addClass('goal-met');
        } else if (count >= minWords * 0.8) {
            $wordCounter.addClass('goal-close');
        }
    }

    $textarea.on('input', updateWordCount);
    updateWordCount();
    const $timer     = $('#countdown-timer');
    const $timerBox  = $('.timer-box');
    const $submitBtn = $('#submit-test-btn');

    if ($timer.length) {
        let totalSeconds = parseInt($timer.data('seconds'), 10);

        const interval = setInterval(function () {
            totalSeconds--;
            const mins = String(Math.floor(totalSeconds / 60)).padStart(2, '0');
            const secs = String(totalSeconds % 60).padStart(2, '0');
            $timer.text(mins + ':' + secs);

            if (totalSeconds <= 300) {
                $timerBox.addClass('timer-warning');
            }

            if (totalSeconds <= 0) {
                clearInterval(interval);
                $timer.text('00:00');
                $('#test-form').append('<input type="hidden" name="auto_submit" value="1">');
                $('#test-form').submit();
            }
        }, 1000);
    }

    $submitBtn && $submitBtn.on('click', function (e) {
        e.preventDefault();
        const words = countWords($textarea.val());
        const min   = minWords;

        if (words < min) {
            $('#confirm-word-count').text(words);
            $('#confirm-min-words').text(min);
            const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
            modal.show();
        } else {
            $('#test-form').submit();
        }
    });

    $('#force-submit-btn').on('click', function () {
        $('#test-form').submit();
    });

    setTimeout(function () {
        $('.alert-dismissible').alert('close');
    }, 5000);

    $('#password').on('input', function () {
        const val      = $(this).val();
        const $bar     = $('#strength-bar');
        const $label   = $('#strength-label');
        let score      = 0;

        if (val.length >= 8)               score++;
        if (/[A-Z]/.test(val))             score++;
        if (/[a-z]/.test(val))             score++;
        if (/[0-9]/.test(val))             score++;
        if (/[^A-Za-z0-9]/.test(val))      score++;

        const labels = ['', 'Very Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'];
        const colors = ['', 'danger',    'warning', 'info', 'primary', 'success'];

        $bar.css('width', (score * 20) + '%')
            .removeClass('bg-danger bg-warning bg-info bg-primary bg-success')
            .addClass('bg-' + (colors[score] || 'danger'));
        $label.text(labels[score] || '');
    });

    $('#confirm_password').on('input', function () {
        const pass    = $('#password').val();
        const confirm = $(this).val();
        if (confirm && pass !== confirm) {
            $(this).addClass('is-invalid').removeClass('is-valid');
        } else if (confirm) {
            $(this).addClass('is-valid').removeClass('is-invalid');
        }
    });
    $('#student-search').on('keyup', function () {
        const term = $(this).val().toLowerCase();
        $('#student-table tbody tr').each(function () {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.includes(term));
        });
    });

    $('#test-search').on('keyup', function () {
        const term = $(this).val().toLowerCase();
        $('#tests-table tbody tr').each(function () {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.includes(term));
        });
    });

    $('.score-input').on('input', function () {
        const val = parseFloat($(this).val());
        if (val < 0 || val > 9) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });

});
