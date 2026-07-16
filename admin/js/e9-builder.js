jQuery(document).ready(function($){
    var questionIndex = parseInt(e9BuilderConfig.questionIndex);
    
    function updateIndustryFilter() {
        var industry = $('#e9_industry_type').val();
        if (!industry) return;

        $('.e9-question-row').each(function() {
            var $row = $(this);
            var $domainSelect = $row.find('select[name$="[domain]"]');
            var currentVal = $domainSelect.val();

            $domainSelect.find('optgroup').each(function() {
                var label = $(this).attr('label');
                if (label === 'Parts') {
                    $(this).show();
                } else if (label.indexOf(industry) === 0) {
                    $(this).show();
                } else {
                    $(this).hide();
                    // if selected value is in hidden group, reset it
                    if ($(this).find('option[value="' + currentVal + '"]').length > 0) {
                        $domainSelect.val('');
                    }
                }
            });
        });
    }

    function initWpEditor(id) {
        if ($('#' + id).is(':visible')) {
            if (typeof wp !== 'undefined' && wp.editor && wp.editor.initialize) {
                wp.editor.initialize(id, {
                    tinymce: {
                        wpautop: true,
                        plugins: 'charmap colorpicker compat3x directionality fullscreen hr image lists media paste tabfocus textcolor wordpress wpautoresize wpdialogs wpeditimage wpemoji wpgallery wplink wptextpattern wpview',
                        toolbar1: 'formatselect bold italic | bullist numlist | blockquote | alignleft aligncenter alignright | link unlink | wp_more | spellchecker | fullscreen wp_adv',
                        min_height: 400,
                        height: 400
                    },
                    quicktags: true
                });
            }
        }
    }

    function removeWpEditor(id) {
        if (typeof wp !== 'undefined' && wp.editor && wp.editor.remove) {
            wp.editor.remove(id);
        }
    }

    function updateQuestionTypeFields() {
        $('.e9-question-row').each(function() {
            var $row = $(this);
            var type = $row.find('.e9-q-type-select').val();
            var $textarea = $row.find('.e9-question-text');
            var textareaId = $textarea.attr('id');
            
            var $partGroup = $row.find('.e9-part-group');
            var $domainGroup = $row.find('.e9-domain-group');
            var $wysiwygDisplayGroup = $row.find('.e9-wysiwyg-display-group');
            var $textLabel = $row.find('.e9-text-label');
            var $scoringDesc = $row.find('.e9-scoring-desc');
            
            if (type === 'wysiwyg') {
                $scoringDesc.hide();
                $wysiwygDisplayGroup.show();
                $textLabel.text('Element Text (Rich Text)');
                
                var displayMode = $row.find('select[name$="[display_mode]"]').val();
                if (displayMode === 'inline') {
                    $partGroup.show();
                    $domainGroup.show();
                } else {
                    $partGroup.hide();
                    $domainGroup.hide();
                }
                
                if (textareaId && !$textarea.hasClass('e9-editor-active')) {
                    $textarea.addClass('e9-editor-active');
                    if ($row.find('.e9-question-body').is(':visible')) {
                        initWpEditor(textareaId);
                    }
                }
            } else {
                $partGroup.show();
                $domainGroup.show();
                $wysiwygDisplayGroup.hide();
                $textLabel.text('Question');
                if (textareaId && $textarea.hasClass('e9-editor-active')) {
                    $textarea.removeClass('e9-editor-active');
                    removeWpEditor(textareaId);
                }
                
                if (type === 'likert') {
                    $scoringDesc.show();
                } else {
                    $scoringDesc.hide();
                }
            }
        });
    }

    $('#e9_industry_type').on('change', updateIndustryFilter);
    $(document).on('change', '.e9-q-type-select, select[name$="[display_mode]"]', updateQuestionTypeFields);
    
    // Initial load
    updateIndustryFilter();
    updateQuestionTypeFields();

    $('#e9-add-question').on('click', function(e){
        e.preventDefault();
        var template = $('#e9-question-template').html();
        template = template.replace(/{{INDEX}}/g, questionIndex);
        var $newRow = $(template);
        // By default new row should be open
        $newRow.find('.e9-question-body').show();
        $newRow.find('.e9-toggle-accordion').html('&#9650;');
        $newRow.addClass('e9-expanded');
        
        $('#e9-questions-container').append($newRow);
        questionIndex++;
        updateIndustryFilter();
        updateQuestionTypeFields();
        updateQuestionNumbers();
    });

    $(document).on('click', '.e9-remove-question', function(e){
        e.preventDefault();
        if(confirm('Are you sure you want to remove this element?')) {
            var $row = $(this).closest('.e9-question-row');
            var id = $row.find('.e9-question-text').attr('id');
            removeWpEditor(id);
            $row.remove();
            updateQuestionNumbers();
        }
    });

    function updateQuestionNumbers() {
        $('#e9-questions-container .e9-question-row').each(function(index) {
            $(this).find('.q-num').text(index + 1);

            // Add preview snippet to header
            var type = $(this).find('.e9-q-type-select').val();
            var text = $(this).find('.e9-question-text').val();
            var typeLabel = (type === 'wysiwyg') ? 'Text Block' : (type === 'text' ? 'Open-Ended' : 'Rate 1-5');
            
            // Strip HTML tags for preview if it's wysiwyg
            if (type === 'wysiwyg' && text) {
                text = text.replace(/<[^>]*>?/gm, '');
            }
            var snippet = text ? text.substring(0, 40) + (text.length > 40 ? '...' : '') : 'Empty Element';
            
            var $preview = $(this).find('.e9-q-preview');
            if ($preview.length === 0) {
                $(this).find('h4').append(' <span class="e9-q-preview" style="font-weight:normal; color:#646970; margin-left: 10px;"></span>');
                $preview = $(this).find('.e9-q-preview');
            }
            $preview.text('— [' + typeLabel + '] ' + snippet);
            
            // Also update input names so they stay in order
            $(this).find('input, select, textarea').each(function() {
                var name = $(this).attr('name');
                if (name) {
                    name = name.replace(/e9_questions\[\d+\]/, 'e9_questions[' + index + ']');
                    $(this).attr('name', name);
                }
            });
        });
    }

    // Update snippets when text changes
    $(document).on('input change', '.e9-question-text, .e9-q-type-select', function() {
        updateQuestionNumbers();
    });

    // Initialize Sortable
    if ($.fn.sortable) {
        $('#e9-questions-container').sortable({
            handle: '.e9-drag-handle',
            axis: 'y',
            start: function(event, ui) {
                // Temporarily disable wysiwyg so iframe doesn't break
                var $textarea = ui.item.find('.e9-question-text');
                var type = ui.item.find('.e9-q-type-select').val();
                var id = $textarea.attr('id');
                if (type === 'wysiwyg' && id) {
                    removeWpEditor(id);
                }
            },
            stop: function(event, ui) {
                // Re-enable wysiwyg
                var $textarea = ui.item.find('.e9-question-text');
                var type = ui.item.find('.e9-q-type-select').val();
                var id = $textarea.attr('id');
                if (type === 'wysiwyg' && id) {
                    initWpEditor(id);
                }
            },
            update: function(event, ui) {
                updateQuestionNumbers();
            }
        });
    }

    // Accordion Toggle
    $(document).on('click', '.e9-toggle-accordion, .e9-question-header h4', function(e) {
        e.preventDefault();
        var $row = $(this).closest('.e9-question-row');
        var $body = $row.find('.e9-question-body');
        var $toggle = $row.find('.e9-toggle-accordion');
        var type = $row.find('.e9-q-type-select').val();
        var textareaId = $row.find('.e9-question-text').attr('id');
        
        $body.slideToggle(200, function() {
            if ($body.is(':visible')) {
                $toggle.html('&#9650;'); // Up arrow
                $row.addClass('e9-expanded');
                if (type === 'wysiwyg' && textareaId) {
                    initWpEditor(textareaId);
                }
            } else {
                $toggle.html('&#9660;'); // Down arrow
                $row.removeClass('e9-expanded');
            }
        });
    });

    // Make sure numbers are right initially
    updateQuestionNumbers();

    // Trigger save on TinyMCE instances before form submit
    $('form#post').on('submit', function() {
        if (typeof tinyMCE !== 'undefined') {
            tinyMCE.triggerSave();
        }
    });
});
