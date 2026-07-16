jQuery(document).ready(function($){
    var currentStep = 1;
    var totalSteps = parseInt(e9FormConfig.totalSteps);

    // --- Autosave Draft Session ---
    var formId = $('input[name="form_id"]').val();
    var storageKey = 'e9_draft_form_' + formId;
    
    if (formId) {
        // Restore draft
        var draftData = sessionStorage.getItem(storageKey);
        if (draftData) {
            try {
                var dataArr = JSON.parse(draftData);
                
                // First pass (everything except target_role)
                $.each(dataArr, function(i, field) {
                    if (field.name === 'target_role' || field.name === 'action' || field.name === 'e9_nonce' || field.name === 'form_id') return;
                    var $el = $('[name="' + field.name + '"]');
                    if ($el.length) {
                        if ($el.is(':radio') || $el.is(':checkbox')) {
                            $el.filter('[value="' + field.value + '"]').prop('checked', true);
                        } else {
                            $el.val(field.value);
                        }
                    }
                });
                
                // Trigger department change if it exists to populate roles
                if ($('#e9_target_department').length && $('#e9_target_department').val()) {
                    $('#e9_target_department')[0].dispatchEvent(new Event('change'));
                }
                
                // Second pass (target_role)
                $.each(dataArr, function(i, field) {
                    if (field.name === 'target_role') {
                        $('[name="' + field.name + '"]').val(field.value);
                    }
                });
                
            } catch(e){}
        }

        // Save draft on input change
        $('#e9-assessment-form').on('change input', 'input, select, textarea', function() {
            var dataArr = $('#e9-assessment-form').serializeArray();
            sessionStorage.setItem(storageKey, JSON.stringify(dataArr));
        });
        
        // Sync TinyMCE if present
        if (typeof tinymce !== 'undefined') {
            tinymce.on('AddEditor', function(e) {
                e.editor.on('change keyup', function() {
                    e.editor.save();
                    var dataArr = $('#e9-assessment-form').serializeArray();
                    sessionStorage.setItem(storageKey, JSON.stringify(dataArr));
                });
            });
        }
    }

    function updateUI() {
        $('.e9-step-pane').removeClass('active');
        $('.e9-step-pane[data-step="'+currentStep+'"]').addClass('active');
        $('#e9-current-step').text(currentStep);
        $('#e9-prev-step').prop('disabled', currentStep === 1);
        
        var progress = (currentStep / totalSteps) * 100;
        $('#e9-progress-fill').css('width', progress + '%');

        if (currentStep === totalSteps) {
            $('#e9-next-step').hide();
            $('#e9-submit-btn').show();
        } else {
            $('#e9-next-step').show();
            $('#e9-submit-btn').hide();
        }
        $(window).trigger('resize'); 
    }

    $('#e9-next-step').on('click', function(){
        var $curr = $('.e9-step-pane.active');
        var valid = true;
        $curr.find('input[required], select[required], textarea[required]').each(function(){
            if ( $(this).is(':radio') ) {
                var name = $(this).attr('name');
                if ( !$curr.find('input[name="'+name+'"]:checked').length ) valid = false;
            } else if ( !$(this).val() ) {
                valid = false;
            }
        });

        if (!valid) {
            alert('Please answer all required elements in this section.');
            return;
        }
        if (currentStep < totalSteps) { currentStep++; updateUI(); }
    });

    $('#e9-prev-step').on('click', function(){
        if (currentStep > 1) { currentStep--; updateUI(); }
    });

    $('#e9-assessment-form').on('submit', function(e){
        e.preventDefault();
        var $form = $(this);
        var $btn = $('#e9-submit-btn');
        var $msg = $('#e9-response-msg');
        
        $btn.prop('disabled', true).text('Saving...');
        $.ajax({
            url: e9FormConfig.ajaxUrl,
            type: 'POST',
            data: $form.serialize(),
            success: function(response){
                if ( response.success ) {
                    var subId = response.data.sub_id;
                    var token = response.data.token;
                    var actionText = $('input[name="editing_sub_id"]').val() && $('input[name="editing_sub_id"]').val() != '0' ? 'Update' : 'Submission';
                    
                    var successHtml = `
                        <div class="e9-success-box">
                            <h3>✅ Sent ${actionText}</h3>
                            <p>Your assessment has been successfully recorded.</p>
                            <a href="?submit_another=1" class="e9-results-btn e9-btn-blue">Submit Another Survey</a>
                            <a href="?e9_logout=1" class="e9-results-btn e9-btn-dark" style="background:#475569; margin-left: 10px;">Switch Company</a>
                        </div>
                    `;
                    
                    // Completely replace the form to prevent any resubmission
                    $form.html(successHtml).hide().fadeIn();
                    
                    // Clear the draft
                    if (formId) {
                        sessionStorage.removeItem(storageKey);
                    }
                    
                } else {
                    $msg.removeClass('success').addClass('error').html('<div style="color:#dc2626; padding:15px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:15px; font-family:inherit;">Error: ' + response.data + '</div>').fadeIn();
                    $btn.prop('disabled', false).text('Save Assessment');
                }
            },
            error: function() {
                $msg.removeClass('success').addClass('error').html('<div style="color:#dc2626; padding:15px; background:#fef2f2; border:1px solid #fecaca; border-radius:6px; margin-top:15px; font-family:inherit;">Network error. Please try again.</div>').fadeIn();
                $btn.prop('disabled', false).text('Save Assessment');
            }
        });
    });
});
