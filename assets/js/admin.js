/**
 * OnPress Admin JS — handles Figma extraction and generation UI
 * This file is loaded on OnPress admin pages only.
 */
(function($) {
  'use strict';

  // Auto-generate slug from project name
  $(document).on('input', '#project-name', function() {
    var slug = $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    $('#project-slug').val(slug);
  });

  // File upload styling
  $(document).on('change', '#token-upload', function() {
    var name = this.files[0] ? this.files[0].name : 'No file selected';
    $(this).next('.file-label').text(name);
  });

})(jQuery);
